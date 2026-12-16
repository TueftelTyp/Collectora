<?php
declare(strict_types=1);
function ct_backup_tables(): array {
    return [
        'ct_users'=>['id','email','password_hash','failures','locked_until'],
        'ct_accounts'=>['user_id','name','role','disabled','totp_secret','totp_last','recovery_codes'],
        'ct_collections'=>['id','user_id','parent_id','name'],
        'ct_items'=>['id','user_id','collection_id','title','cover','backdrop','description'],
        'ct_workspaces'=>['user_id','revision','payload','updated_at'],
        'ct_options'=>['name','payload'],
        'ct_schema_versions'=>['version','applied_at'],
        'ct_events'=>['id','user_id','action','details','created_at'],
    ];
}
function ct_system_export(PDO $db): array {
    $snapshot=['format'=>'collectora-system','version'=>'0.2.0','createdAt'=>gmdate('c'),'tables'=>[]];
    $db->beginTransaction();try{foreach(ct_backup_tables() as $name=>$cols)$snapshot['tables'][$name]=$db->query('SELECT '.implode(',',$cols).' FROM '.$name)->fetchAll(PDO::FETCH_ASSOC);$db->commit();}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    return $snapshot;
}
function ct_validate_system(array $snapshot): array {
    ct_fail(($snapshot['format']??'')!=='collectora-system'||($snapshot['version']??'')!=='0.2.0','Systembackup-Format oder Version nicht unterstützt.');
    ct_fail(!is_array($snapshot['tables']??null),'Backuptabellen fehlen.');$tables=$snapshot['tables'];
    ct_fail(array_diff(array_keys($tables),array_keys(ct_backup_tables()))!==[],'Unbekannte Backuptabellen.');
    foreach(ct_backup_tables() as $table=>$columns){
        ct_fail(!isset($tables[$table])||!is_array($tables[$table])||!array_is_list($tables[$table])||count($tables[$table])>100000,'Backuptabelle ungültig: '.$table);
        foreach($tables[$table] as $row){ct_fail(!is_array($row)||array_diff(array_keys($row),$columns)||array_diff($columns,array_keys($row)),'Backupspalten ungültig: '.$table);foreach($row as $v)ct_fail(!is_scalar($v)&&$v!==null,'Backups enthalten nur skalare Tabellenwerte.');}
    }
    $users=[];$emails=[];foreach($tables['ct_users'] as $u){ct_fail(!is_int($u['id'])||$u['id']<1||isset($users[$u['id']])||!filter_var($u['email'],FILTER_VALIDATE_EMAIL)||strlen($u['email'])>190||isset($emails[strtolower($u['email'])])||!password_get_info($u['password_hash'])['algo'],'Ungültiges Benutzerkonto im Backup.');$users[$u['id']]=$u;$emails[strtolower($u['email'])]=true;}
    ct_fail(!$users,'Systembackup enthält keine Benutzer.');$options=[];
    foreach($tables['ct_options'] as $o){ct_fail(!ct_string($o['name'],64,true)||isset($options[$o['name']]),'Option doppelt/ungültig.');$options[$o['name']]=$o['payload'];}
    if(isset($options['guard'])){require_once __DIR__.'/guard.php';guard_limits(json_decode($options['guard'],true,8,JSON_THROW_ON_ERROR));}
    if(isset($options['providers'])){require_once __DIR__.'/scraper.php';$providers=json_decode($options['providers'],true,64,JSON_THROW_ON_ERROR);ct_fail(!is_array($providers),'Provider-Einstellungen ungültig.');ct_validate_providers($providers,['custom'=>[]]);}
    if(isset($options['presentation'])){require_once __DIR__.'/presentation.php';$presentation=json_decode($options['presentation'],true,16,JSON_THROW_ON_ERROR);ct_fail(!is_array($presentation),'Anzeigeeinstellungen ungültig.');ct_notices($presentation['notices']??[]);ct_focus_limit($presentation['focusDescriptionLimit']??null);}
    if(isset($options['security_policy'])){$policy=json_decode($options['security_policy'],true,16,JSON_THROW_ON_ERROR);ct_fail(!is_array($policy)||!is_bool($policy['admin2fa']??null)||!is_bool($policy['all2fa']??null),'TOTP-Richtlinie ungültig.');}
    $roles=json_decode($options['roles']??'null',true,64,JSON_THROW_ON_ERROR);ct_fail(!is_array($roles),'Rollen fehlen.');$roleNames=['Superadmin'];foreach($roles as $r){ct_fail(!is_array($r)||!ct_string($r['name']??null,190,true)||in_array($r['name'],$roleNames,true)||!is_array($r['rights']??null)||array_diff($r['rights'],['read','create','edit','delete','loan','scrape','moderate','users','settings']),'Rolle im Backup ungültig.');$roleNames[]=$r['name'];}
    $accounts=[];$admins=[];foreach($tables['ct_accounts'] as $a){$uid=$a['user_id'];ct_fail(!isset($users[$uid])||isset($accounts[$uid])||!ct_string($a['name'],190,true)||!in_array($a['role'],$roleNames,true)||!in_array($a['disabled'],[0,1],true),'Accountreferenz ungültig.');ct_fail($a['totp_secret']!==null&&!preg_match('/^[A-Z2-7]{32}$/D',$a['totp_secret']),'TOTP-Geheimnis ungültig.');$codes=json_decode($a['recovery_codes']??'[]',true,16,JSON_THROW_ON_ERROR);ct_fail(!is_array($codes)||count($codes)>8,'Recovery-Codes ungültig.');foreach($codes as $code)ct_fail(!is_string($code)||!preg_match('/^[a-f0-9]{64}$/D',$code),'Recovery-Code ungültig.');$accounts[$uid]=$a;if($a['role']==='Superadmin'&&!$a['disabled'])$admins[]=$users[$uid]['email'];}
    ct_fail(count($accounts)!==count($users)||!$admins,'Jedes Konto braucht ein Profil und mindestens einen aktiven Superadmin.');
    $cols=ct_index($tables['ct_collections'],'Legacy-Sammlungen');foreach($cols as $id=>$c){ct_fail(!isset($users[$c['user_id']])||!ct_string($c['name'],190,true),'Legacy-Sammlung ungültig.');$seen=[$id=>true];$parent=$c['parent_id'];while($parent!==null){ct_fail(!isset($cols[$parent])||isset($seen[$parent])||$cols[$parent]['user_id']!==$c['user_id'],'Legacy-Hierarchie ungültig.');$seen[$parent]=true;$parent=$cols[$parent]['parent_id'];}}
    foreach(ct_index($tables['ct_items'],'Legacy-Objekte') as $i)ct_fail(!isset($users[$i['user_id']])||!isset($cols[$i['collection_id']])||$cols[$i['collection_id']]['user_id']!==$i['user_id']||!ct_string($i['title'],255,true),'Legacy-Objekt ungültig.');
    $workspaces=[];$count=0;foreach($tables['ct_workspaces'] as $w){$uid=$w['user_id'];ct_fail(!isset($users[$uid])||isset($workspaces[$uid])||strlen($w['payload'])>8*1024*1024,'Workspace ungültig.');$s=json_decode($w['payload'],true,64,JSON_THROW_ON_ERROR);ct_fail(!is_array($s),'Workspace-JSON ungültig.');ct_validate($s,$s,['role'=>'Superadmin'],$roles,true);$workspaces[$uid]=true;$count+=count($s['items']);}
    ct_fail(count($workspaces)!==count($users),'Workspace fehlt.');
    $events=[];foreach($tables['ct_events'] as $e){ct_fail(!is_int($e['id'])||isset($events[$e['id']])||(!isset($users[$e['user_id']])&&!($e['user_id']===0&&in_array($e['action'],['system_restored','rate_limited'],true)))||!ct_string($e['action'],60,true),'Ereignisreferenz ungültig.');$events[$e['id']]=true;}
    ct_fail(!in_array('0.2.0',array_column($tables['ct_schema_versions'],'version'),true),'Schemaversion fehlt.');
    ct_fail(count(array_unique(array_column($tables['ct_schema_versions'],'version')))!==count($tables['ct_schema_versions']),'Doppelte Schemaversion.');
    return ['users'=>count($users),'items'=>$count,'workspaces'=>count($workspaces),'administrators'=>$admins];
}
function ct_system_restore(PDO $db,array $snapshot): void {
    ct_validate_system($snapshot);$tables=$snapshot['tables'];
    $lock='ct_system_restore';ct_fail((int)ct_query($db,'SELECT GET_LOCK(?,10)',[$lock])->fetchColumn()!==1,'Restore bereits aktiv.');
    try{
        $db->beginTransaction();
        // Lock all existing accounts/workspaces, then remove dependencies without disabling FK checks.
        $db->query('SELECT id FROM ct_users FOR UPDATE')->fetchAll();$db->query('SELECT user_id FROM ct_workspaces FOR UPDATE')->fetchAll();
        $db->exec('DELETE FROM ct_sessions');foreach(['ct_events','ct_items'] as $table)$db->exec('DELETE FROM '.$table);
        $db->exec('UPDATE ct_collections SET parent_id=NULL');$db->exec('DELETE FROM ct_collections');
        foreach(['ct_workspaces','ct_accounts','ct_users','ct_options','ct_schema_versions'] as $table)$db->exec('DELETE FROM '.$table);
        foreach(ct_backup_tables() as $table=>$columns){$q=$db->prepare('INSERT INTO '.$table.' ('.implode(',',$columns).') VALUES ('.implode(',',array_fill(0,count($columns),'?')).')');foreach($tables[$table] as $row){if($table==='ct_collections')$row['parent_id']=null;$q->execute(array_map(fn($k)=>$row[$k],$columns));}}
        foreach($tables['ct_collections'] as $c)if($c['parent_id']!==null)ct_query($db,'UPDATE ct_collections SET parent_id=? WHERE id=?',[$c['parent_id'],$c['id']]);
        ct_query($db,"INSERT INTO ct_options(name,payload) VALUES ('auth_epoch',?) ON DUPLICATE KEY UPDATE payload=VALUES(payload)",[bin2hex(random_bytes(24))]);
        $db->commit();
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}finally{ct_query($db,'SELECT RELEASE_LOCK(?)',[$lock]);}
}
function ct_backup_encode(array $snapshot,string $format,string $stem): array {
    $json=ct_json($snapshot);ct_fail(strlen($json)>24*1024*1024,'Systembackup größer als Alpha-Grenze 24 MiB. Datenbankexport im Hosting verwenden.');
    if($format!=='zip')return ['text'=>$json,'filename'=>$stem.'.json','mime'=>'application/json'];
    if(!class_exists('ZipArchive'))throw new RuntimeException('ZIP-Erweiterung fehlt.');$tmp=tempnam(dirname(__DIR__).'/storage','ct-tmp-');
    try{$z=new ZipArchive();if($z->open($tmp,ZipArchive::OVERWRITE)!==true)throw new RuntimeException('ZIP nicht möglich.');$z->addFromString('collectora.json',$json);$z->addFromString('SHA256SUMS.txt',hash('sha256',$json).'  collectora.json');$z->close();return ['base64'=>base64_encode(file_get_contents($tmp)),'filename'=>$stem.'.zip','mime'=>'application/zip'];}finally{@unlink($tmp);}
}
function ct_backup_decode(array $input): array {
    $json=$input['text']??'';ct_fail(!is_string($json)||strlen($json)>24*1024*1024,'Backup zu groß.');
    if(isset($input['base64'])){if(!class_exists('ZipArchive'))throw new RuntimeException('ZIP-Erweiterung fehlt.');$bytes=base64_decode($input['base64'],true);ct_fail($bytes===false||strlen($bytes)>24*1024*1024,'ZIP ungültig/zu groß.');$tmp=tempnam(dirname(__DIR__).'/storage','ct-tmp-');
        try{file_put_contents($tmp,$bytes);$z=new ZipArchive();ct_fail($z->open($tmp)!==true,'ZIP ungültig.');$stat=$z->statName('collectora.json');ct_fail(!$stat||$stat['size']>24*1024*1024||$z->numFiles>20,'ZIP-Inhalt ungültig.');$json=$z->getFromName('collectora.json',24*1024*1024+1);$sum=$z->getFromName('SHA256SUMS.txt',100);$z->close();ct_fail(!is_string($json)||strlen($json)>24*1024*1024||!is_string($sum)||!hash_equals(hash('sha256',$json).'  collectora.json',$sum),'ZIP-Prüfsumme ungültig.');}finally{@unlink($tmp);}}
    return json_decode($json,true,64,JSON_THROW_ON_ERROR);
}
