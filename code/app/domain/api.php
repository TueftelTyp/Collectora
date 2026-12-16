<?php
declare(strict_types=1);
function ct_roles(PDO $db): array {return json_decode(ct_query($db,"SELECT payload FROM ct_options WHERE name='roles'")->fetchColumn(),true,512,JSON_THROW_ON_ERROR);}
function ct_users_public(PDO $db): array {return $db->query('SELECT u.id,u.email,a.name,a.role,a.disabled AS locked,(a.totp_secret IS NOT NULL) AS totp FROM ct_users u JOIN ct_accounts a ON a.user_id=u.id ORDER BY u.id')->fetchAll();}
function ct_read_state(PDO $db,array $me): array {
    $r=ct_query($db,'SELECT revision,payload FROM ct_workspaces WHERE user_id=?',[$me['id']])->fetch();
    $s=json_decode($r['payload'],true,512,JSON_THROW_ON_ERROR);$s['roles']=ct_roles($db);require_once __DIR__.'/scraper.php';$s['scrapers']=ct_provider_catalog(ct_provider_settings($db));
    $can=$me['role']==='Superadmin';foreach($s['roles'] as $role)if($role['name']===$me['role']&&in_array('users',$role['rights'],true))$can=true;
    $s['users']=$can?ct_users_public($db):[['id'=>(int)$me['id'],'email'=>$me['email'],'name'=>$me['name'],'role'=>$me['role'],'totp'=>!empty($me['totp_secret']),'locked'=>false]];
    return ['state'=>$s,'revision'=>(int)$r['revision']];
}
function ct_event(PDO $db,int $uid,string $action,string $detail=''): void {ct_query($db,'INSERT INTO ct_events(user_id,action,details) VALUES (?,?,?)',[$uid,$action,$detail]);}
function ct_api(PDO $db,?array $me): never {
    if(!$me)ct_reply(['error'=>'Bitte anmelden / Sign in'],401);
    if($_SERVER['REQUEST_METHOD']!=='POST')ct_reply(['error'=>'POST required'],405);
    if(!hash_equals($_SESSION['csrf'],$_SERVER['HTTP_X_CSRF_TOKEN']??''))ct_reply(['error'=>'CSRF'],403);
    if((int)($_SERVER['CONTENT_LENGTH']??0)>36000000)ct_reply(['error'=>'Maximal 36 MB pro Anfrage.'],413);
    $action=$_GET['api'];
    try{
        // All API mutations share one lock with system restore; revalidate the session after waiting.
        $apiLock='ct_api_'.substr(hash('sha256',(string)$db->query('SELECT DATABASE()')->fetchColumn()),0,24);
        if((int)ct_query($db,'SELECT GET_LOCK(?,10)',[$apiLock])->fetchColumn()!==1)throw new RuntimeException('Server beschäftigt. Bitte erneut versuchen.',409);
        $fresh=ct_query($db,'SELECT u.id,u.email,u.password_hash,a.* FROM ct_users u JOIN ct_accounts a ON a.user_id=u.id WHERE u.id=?',[$me['id']])->fetch();
        if(!$fresh||!guard_valid($db,(int)$fresh['id'])||$fresh['disabled']||!hash_equals(hash('sha256',$fresh['password_hash']),$_SESSION['auth_stamp']??'')||!hash_equals(ct_epoch($db),$_SESSION['auth_epoch']??''))ct_reply(['error'=>'Sitzung abgelaufen. Bitte neu anmelden.'],401);$me=$fresh;
        if($action!=='logout' && $me['role']!=='Superadmin' && ct_paused())ct_reply(['error'=>'Wartung aktiv. Bitte später erneut versuchen.'],503);
        $in=json_decode(file_get_contents('php://input'),true,64,JSON_THROW_ON_ERROR);if(!is_array($in))throw new RuntimeException('JSON object required',422);
        $roles=ct_roles($db);ct_right($me,'read',$roles);
        $policy=ct_policy($db);if(ct_needs_totp($me,$policy,$roles)&&!in_array($action,['totp_begin','totp_enable','logout','password'],true))throw new RuntimeException('TOTP-Einrichtung ist für dieses Konto verpflichtend.',403);
        if($action==='user')ct_right($me,'users',$roles);
        if($action==='roles'&&$me['role']!=='Superadmin')throw new RuntimeException('Nur Superadmin.',403);
        if(in_array($action,['restore','provider_settings'],true))ct_right($me,'settings',$roles);
        guard_api($db,$me,$action,$in);
        if($action==='security_policy'){
            if($me['role']!=='Superadmin')throw new RuntimeException('Nur Superadmin.',403);
            if(!empty($in['save'])){ct_fail(!password_verify($in['password']??'',$me['password_hash']),'Aktuelles Passwort erforderlich.');$new=['admin2fa'=>!empty($in['admin2fa']),'all2fa'=>!empty($in['all2fa'])];ct_fail(($new['admin2fa']||$new['all2fa'])&&empty($me['totp_secret']),'Zuerst TOTP im eigenen Konto aktivieren.');ct_query($db,"INSERT INTO ct_options(name,payload) VALUES ('security_policy',?) ON DUPLICATE KEY UPDATE payload=VALUES(payload)",[ct_json($new)]);$policy=$new;ct_event($db,(int)$me['id'],'security_policy');}
            ct_reply(['policy'=>$policy]);
        }
        if(in_array($action,['system_backup','system_inspect','system_restore'],true)){
            if($me['role']!=='Superadmin')throw new RuntimeException('Nur Superadmin.',403);
            ct_fail(!password_verify($in['password']??'',$me['password_hash']),'Aktuelles Passwort erforderlich.');require_once __DIR__.'/system-backup.php';
            if($action==='system_backup')ct_event($db,(int)$me['id'],'backup_requested');
            if($action==='system_backup')ct_reply(ct_backup_encode(guard_seal(ct_system_export($db),$in['passphrase']??''),$in['format']??'json','collectora-system-backup'));
            if($action==='system_inspect'){unset($_SESSION['system_restore_hash'],$_SESSION['system_restore_time']);$snapshot=guard_open(ct_backup_decode($in),$in['passphrase']??'');$counts=ct_validate_system($snapshot);$_SESSION['system_restore_hash']=hash('sha256',ct_json($snapshot));$_SESSION['system_restore_time']=time();ct_reply(['counts'=>$counts,'hash'=>$_SESSION['system_restore_hash']]);}
            $snapshot=guard_open(ct_backup_decode($in),$in['passphrase']??'');ct_fail(!hash_equals($_SESSION['system_restore_hash']??'',hash('sha256',ct_json($snapshot)))||time()-($_SESSION['system_restore_time']??0)>600||($in['confirm']??'')!=='RESTORE','Zuerst Backup prüfen und RESTORE bestätigen.');
            // Write the current complete state privately before replacing it.
            $prior=ct_json(guard_seal(ct_system_export($db),$in['passphrase']??''));ct_fail(strlen($prior)>24*1024*1024,'Sicherheitskopie über 24 MiB.');$dir=dirname(__DIR__).'/storage';$path=$dir.'/system-before-restore-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(6)).'.json';$oldMask=umask(0077);try{ct_fail(file_put_contents($path,$prior,LOCK_EX)!==strlen($prior),'Sicherheitskopie nicht schreibbar.');}finally{umask($oldMask);}
            ct_system_restore($db,$snapshot);ct_event($db,0,'system_restored');$_SESSION=[];session_destroy();ct_reply(['ok'=>true,'loginRequired'=>true]);
        }
        if($action==='state')ct_reply(ct_read_state($db,$me));
        if($action==='logout'){guard_logout($db,$me);$_SESSION=[];session_destroy();ct_reply(['ok'=>true]);}
        if($action==='backup'){
            ct_right($me,'settings',$roles);$data=ct_read_state($db,$me)['state'];$data['users']=[];
            $json=ct_json(['format'=>'collectora-workspace','version'=>'0.2.0','createdAt'=>gmdate('c'),'state'=>$data]);
            if(($in['format']??'json')==='zip'){
                if(!class_exists('ZipArchive'))throw new RuntimeException('ZIP-Erweiterung fehlt. JSON verwenden.');
                $tmp=tempnam(dirname(__DIR__).'/storage','ct-tmp-');try{$zip=new ZipArchive();if($zip->open($tmp,ZipArchive::OVERWRITE)!==true)throw new RuntimeException('ZIP nicht möglich.');$zip->addFromString('collectora.json',$json);$zip->addFromString('SHA256SUMS.txt',hash('sha256',$json).'  collectora.json');$zip->close();$result=['base64'=>base64_encode(file_get_contents($tmp)),'filename'=>'collectora-backup.zip','mime'=>'application/zip'];}finally{@unlink($tmp);}ct_reply($result);
            }ct_reply(['text'=>$json,'filename'=>'collectora-backup.json','mime'=>'application/json']);
        }
        if($action==='inspect_backup'){
            ct_right($me,'settings',$roles);$json=$in['text']??'';
            if(isset($in['base64'])){
                if(!class_exists('ZipArchive'))throw new RuntimeException('ZIP-Erweiterung fehlt.');$bytes=base64_decode($in['base64'],true);ct_fail($bytes===false||strlen($bytes)>10000000,'ZIP zu groß/ungültig.');$tmp=tempnam(dirname(__DIR__).'/storage','ct-tmp-');
                try{file_put_contents($tmp,$bytes);$zip=new ZipArchive();ct_fail($zip->open($tmp)!==true,'ZIP ungültig.');$entry=$zip->statName('collectora.json');ct_fail(!$entry||$entry['size']>12000000||$zip->numFiles>20,'Backup-Inhalt ungültig.');$json=$zip->getFromName('collectora.json');$manifest=$zip->getFromName('SHA256SUMS.txt');$zip->close();ct_fail(!is_string($manifest)||!hash_equals(hash('sha256',$json).'  collectora.json',$manifest),'Backup-Prüfsumme ungültig.');}finally{@unlink($tmp);}
            }
            $parsed=json_decode($json,true,64,JSON_THROW_ON_ERROR);$s=$parsed['state']??$parsed;$current=ct_read_state($db,$me);$s=ct_validate($s,$current['state'],$me,$roles,true);ct_reply(['state'=>$s,'counts'=>['items'=>count($s['items']),'collections'=>count($s['cats'])]]);
        }
        if($action==='save'||$action==='restore'){
            if($action==='restore')ct_right($me,'settings',$roles);
            $db->beginTransaction();$r=ct_query($db,'SELECT revision,payload FROM ct_workspaces WHERE user_id=? FOR UPDATE',[$me['id']])->fetch();
            if(($in['revision']??-1)!==(int)$r['revision'])throw new RuntimeException('Andere Sitzung hat gespeichert. Seite neu laden; lokale Änderungen vorher als JSON sichern.',409);
            $old=json_decode($r['payload'],true,512,JSON_THROW_ON_ERROR);
            $incoming=$in['state']??[];$incoming['scrapers']=$old['scrapers'];$s=ct_validate($incoming, $old,$me,$roles,$action==='restore');
            if($action==='restore')ct_event($db,(int)$me['id'],'before_restore',$r['payload']);
            ct_query($db,'UPDATE ct_workspaces SET payload=?,revision=revision+1 WHERE user_id=?',[ct_json($s),$me['id']]);ct_event($db,(int)$me['id'],$action,'items='.count($s['items']).'; collections='.count($s['cats']));$db->commit();
            ct_reply(ct_read_state($db,$me));
        }
        if($action==='roles'){
            if($me['role']!=='Superadmin')throw new RuntimeException('Nur Superadmin.',403);
            $new=$in['roles']??[];ct_fail(!is_array($new)||!array_is_list($new)||count($new)>100,'Rollen ungültig.');$names=[];
            foreach($new as $r){ct_fail(!ct_string($r['name']??null,190,true)||$r['name']==='Superadmin'||isset($names[$r['name']])||!is_array($r['rights']??null)||array_diff($r['rights'],['read','create','edit','delete','loan','scrape','moderate','users','settings']),'Rolle/Rechte ungültig.');$names[$r['name']]=true;}
            foreach($db->query('SELECT DISTINCT role FROM ct_accounts')->fetchAll(PDO::FETCH_COLUMN) as $r)ct_fail($r!=='Superadmin'&&!isset($names[$r]),'Verwendete Rolle kann nicht entfernt/umbenannt werden.');
            ct_query($db,"UPDATE ct_options SET payload=? WHERE name='roles'",[ct_json($new)]);ct_event($db,(int)$me['id'],'roles');ct_reply(['ok'=>true]);
        }
        if($action==='user'){
            ct_right($me,'users',$roles);$id=(int)($in['id']??0);$target=$id?ct_query($db,'SELECT * FROM ct_accounts WHERE user_id=?',[$id])->fetch():null;
            if($id&&!$target)throw new RuntimeException('Konto nicht gefunden.',404);
            if(($target['role']??'')==='Superadmin'&&$me['role']!=='Superadmin')throw new RuntimeException('Nur Superadmin.',403);
            $role=$in['role']??'Sammler';ct_fail($role!=='Superadmin'&&!in_array($role,array_column($roles,'name'),true),'Rolle ungültig.');
            if($role==='Superadmin'&&($target['role']??'')!=='Superadmin')throw new RuntimeException('Superadmin kann nicht zugewiesen werden.',403);
            if($target&&$target['role']==='Superadmin'&&($role!=='Superadmin'||!empty($in['locked'])))throw new RuntimeException('Superadmin bleibt aktiv.',422);
            ct_fail(!ct_string($in['name']??null,190,true)||!filter_var($in['email']??'',FILTER_VALIDATE_EMAIL)||strlen($in['email'])>190,'Name/E-Mail ungültig.');
            $pw=$in['password']??'';ct_fail(!is_string($pw)||(($pw!==''||!$id)&&(strlen($pw)<12||strlen($pw)>72)),'Passwort: 12–72 Bytes.');
            // Only Superadmin may assign roles with user/system administration capabilities.
            if($me['role']!=='Superadmin'&&$role!==($target['role']??'Sammler')){foreach($roles as $r)if($r['name']===$role&&array_intersect($r['rights'],['users','settings']))throw new RuntimeException('Administrative Rolle nur durch Superadmin.',403);}
            $db->beginTransaction();
            if($target&&$me['role']!=='Superadmin')foreach($roles as $r)if($r['name']===$target['role']&&array_intersect($r['rights'],['users','settings']))throw new RuntimeException('Administratives Konto nur durch Superadmin.',403);
            if(!$id){ct_query($db,'INSERT INTO ct_users(email,password_hash) VALUES (?,?)',[$in['email'],password_hash($pw,PASSWORD_DEFAULT)]);$id=(int)$db->lastInsertId();ct_query($db,'INSERT INTO ct_accounts(user_id,name,role) VALUES (?,?,?)',[$id,$in['name'],$role]);$s=json_decode(file_get_contents(__DIR__.'/defaults.json'),true);ct_query($db,'INSERT INTO ct_workspaces(user_id,payload) VALUES (?,?)',[$id,ct_json($s)]);}
            else{ct_query($db,'UPDATE ct_users SET email=? WHERE id=?',[$in['email'],$id]);if($pw!=='')ct_query($db,'UPDATE ct_users SET password_hash=? WHERE id=?',[password_hash($pw,PASSWORD_DEFAULT),$id]);ct_query($db,'UPDATE ct_accounts SET name=?,role=?,disabled=? WHERE user_id=?',[$in['name'],$role,!empty($in['locked'])?1:0,$id]);}
            if($target&&($pw!==''||!empty($in['locked'])||$role!==$target['role']))ct_query($db,'DELETE FROM ct_sessions WHERE uid=?',[$id]);
            ct_event($db,(int)$me['id'],'user',(string)$id);$db->commit();ct_reply(['users'=>ct_users_public($db)]);
        }
        if($action==='user_delete'){
            ct_right($me,'users',$roles);ct_fail(!password_verify($in['password']??'',$me['password_hash']),'Aktuelles Passwort erforderlich.');$id=(int)($in['id']??0);$target=ct_query($db,'SELECT u.email,a.role FROM ct_users u JOIN ct_accounts a ON a.user_id=u.id WHERE u.id=?',[$id])->fetch();ct_fail(!$target||$id===(int)$me['id']||$target['role']==='Superadmin'||($in['confirm']??'')!==$target['email'],'Konto darf nicht gelöscht werden oder Bestätigung fehlt.');
            if($me['role']!=='Superadmin')foreach($roles as $r)if($r['name']===$target['role']&&array_intersect($r['rights'],['users','settings']))throw new RuntimeException('Administratives Konto nur durch Superadmin löschbar.',403);
            $db->beginTransaction();foreach(['ct_events','ct_items'] as $table)ct_query($db,'DELETE FROM '.$table.' WHERE user_id=?',[$id]);ct_query($db,'UPDATE ct_collections SET parent_id=NULL WHERE user_id=?',[$id]);foreach(['ct_collections','ct_workspaces','ct_accounts'] as $table)ct_query($db,'DELETE FROM '.$table.' WHERE user_id=?',[$id]);ct_query($db,'DELETE FROM ct_users WHERE id=?',[$id]);ct_event($db,(int)$me['id'],'user_deleted',(string)$id);$db->commit();ct_reply(['users'=>ct_users_public($db)]);
        }
        if($action==='password'){
            ct_fail(!password_verify($in['current']??'',$me['password_hash']),'Aktuelles Passwort ungültig.');$pw=$in['password']??'';ct_fail(!is_string($pw)||strlen($pw)<12||strlen($pw)>72,'Passwort: 12–72 Bytes.');$hash=password_hash($pw,PASSWORD_DEFAULT);ct_query($db,'UPDATE ct_users SET password_hash=? WHERE id=?',[$hash,$me['id']]);$_SESSION['auth_stamp']=hash('sha256',$hash);guard_others($db,$me,'password_changed');ct_reply(['ok'=>true]);
        }
        if($action==='totp_begin'){
            ct_fail(!password_verify($in['password']??'',$me['password_hash']),'Passwort ungültig.');ct_fail(!empty($me['totp_secret']),'TOTP bereits aktiv.');$_SESSION['totp_pending']=ct_b32(random_bytes(20));$_SESSION['totp_pending_time']=time();ct_reply(['secret'=>$_SESSION['totp_pending'],'uri'=>'otpauth://totp/Collectora:'.rawurlencode($me['email']).'?secret='.$_SESSION['totp_pending'].'&issuer=Collectora&algorithm=SHA1&digits=6&period=30']);
        }
        if($action==='totp_enable'){ct_fail(!empty($me['totp_secret']),'TOTP bereits aktiv.');
            $secret=$_SESSION['totp_pending']??'';$step=$secret?ct_check_otp($secret,$in['code']??''):-1;ct_fail($step<0||time()-($_SESSION['totp_pending_time']??0)>600,'Code ungültig/abgelaufen.');$codes=[];for($i=0;$i<8;$i++)$codes[]=bin2hex(random_bytes(8));
            ct_query($db,'UPDATE ct_accounts SET totp_secret=?,totp_last=?,recovery_codes=? WHERE user_id=?',[$secret,$step,ct_json(array_map(fn($v)=>hash('sha256',$v),$codes)),$me['id']]);guard_others($db,$me,'totp_enabled');unset($_SESSION['totp_pending'],$_SESSION['totp_pending_time']);ct_reply(['codes'=>$codes]);
        }
        if($action==='totp_disable'){
            $without=$me;$without['totp_secret']=null;ct_fail(ct_needs_totp($without,$policy,$roles),'TOTP ist für dieses Konto verpflichtend. Richtlinie zuerst ändern.');
            ct_fail(!password_verify($in['password']??'',$me['password_hash'])||empty($me['totp_secret'])||ct_check_otp($me['totp_secret'],$in['code']??'',(int)$me['totp_last'])<0,'Passwort/Code ungültig.');ct_query($db,'UPDATE ct_accounts SET totp_secret=NULL,totp_last=-1,recovery_codes=NULL WHERE user_id=?',[$me['id']]);guard_others($db,$me,'totp_disabled');ct_reply(['ok'=>true]);
        }
        if($action==='presentation'){ct_right($me,'settings',$roles);require_once __DIR__.'/presentation.php';if(!empty($in['save'])){$prefs=ct_presentation($db);
            if(array_key_exists('focusDescriptionLimit',$in))$prefs['focusDescriptionLimit']=ct_focus_limit($in['focusDescriptionLimit']);
            if(array_key_exists('notices',$in))$prefs['notices']=ct_notices($in['notices']);
            ct_query($db,"INSERT INTO ct_options(name,payload) VALUES ('presentation',?) ON DUPLICATE KEY UPDATE payload=VALUES(payload)",[ct_json($prefs)]);ct_event($db,(int)$me['id'],'presentation');}ct_reply(ct_presentation($db));}
        if($action==='scraper_import'){ct_right($me,'settings',$roles);require_once __DIR__.'/scraper.php';ct_reply(['definition'=>ct_import_scraper($in['definition']??[])]);}
        if($action==='provider_settings'){
            ct_right($me,'settings',$roles);require_once __DIR__.'/scraper.php';$settings=ct_provider_settings($db);
            if(!empty($in['save'])){$settings=ct_validate_providers($in,$settings);ct_query($db,"INSERT INTO ct_options(name,payload) VALUES ('providers',?) ON DUPLICATE KEY UPDATE payload=VALUES(payload)",[ct_json($settings)]);ct_event($db,(int)$me['id'],'providers');}
            ct_reply(['configured'=>['tmdb'=>!empty($settings['tmdb']),'discogs'=>!empty($settings['discogs']),'rawg'=>!empty($settings['rawg']),'google'=>!empty($settings['google'])],'custom'=>$settings['custom']??[],'catalog'=>ct_provider_catalog($settings)]);
        }
        if($action==='scrape'){guard_rate($db,'scrape-'.(int)$me['id'],120,60);ct_right($me,'scrape',$roles);require_once __DIR__.'/scraper.php';$providers=ct_provider_settings($db);ct_query($db,'SELECT RELEASE_LOCK(?)',[$apiLock]);ct_reply(['results'=>ct_scrape($in,$providers)]);}
        if($action==='maintenance_mode'){ct_set_paused($db,$me,$in);ct_reply(['paused'=>ct_paused()]);}
        if($action==='app_version'){
            ct_right($me,'settings',$roles);
            if(!in_array($me['role'],['Superadmin','Administrator'],true))ct_reply(['error'=>'Zugriff verweigert'],403);
            require_once __DIR__.'/../system/system.php';
            ct_reply(ct_quick($db));
        }
        if(in_array($action,['diagnostics','integrity','maintenance','events'],true)){
            ct_right($me,'settings',$roles);
            $r=match($action){'diagnostics'=>ct_diagnostics($db),'integrity'=>ct_integrity(),'maintenance'=>ct_maintenance(),'events'=>ct_query($db,'SELECT action,details,created_at FROM ct_events WHERE user_id=? AND action<>? ORDER BY id DESC LIMIT 100',[$me['id'],'before_restore'])->fetchAll()};if(!in_array($me['role'],['Superadmin','Administrator'],true))unset($r['version']);ct_reply(['report'=>$r]);
        }
        throw new RuntimeException('Unbekannte Aktion.',404);
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();$status=$e instanceof RuntimeException&&in_array($e->getCode(),[403,404,409,422,429],true)?$e->getCode():422;ct_reply(['error'=>$e instanceof PDOException?'Datenbankoperation fehlgeschlagen (z.B. doppelte E-Mail).':($e instanceof RuntimeException?$e->getMessage():'Ungültige Anfrage.')],$status);}
}
