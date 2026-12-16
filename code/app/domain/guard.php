<?php
declare(strict_types=1);

function guard_policy(PDO $db): array {
    $raw=ct_query($db,"SELECT payload FROM ct_options WHERE name='guard'")->fetchColumn();
    return guard_limits($raw ? json_decode($raw,true,8,JSON_THROW_ON_ERROR) : ['idle'=>30,'absolute'=>720,'attempts'=>5,'minutes'=>15]);
}
function guard_limits(array $values): array {
    $out=[];
    foreach(['idle'=>[5,240],'absolute'=>[15,1440],'attempts'=>[3,20],'minutes'=>[1,60]] as $key=>[$min,$max]){
        $v=$values[$key]??null;
        ct_fail(!is_int($v)||$v<$min||$v>$max,'Ungültiger Grenzwert: '.$key);
        $out[$key]=$v;
    }
    ct_fail($out['idle']>$out['absolute'],'Inaktivitätsgrenze übersteigt Sitzungsdauer.');
    return $out;
}
function guard_init(PDO $db): void {
    if(ct_query($db,"SELECT 1 FROM ct_options WHERE name='guard_schema'")->fetchColumn())return;
    $db->exec("CREATE TABLE IF NOT EXISTS ct_sessions (token CHAR(64) PRIMARY KEY,uid BIGINT UNSIGNED NOT NULL,started BIGINT NOT NULL,seen BIGINT NOT NULL,epoch CHAR(64) NOT NULL,INDEX(uid),INDEX(seen)) ENGINE=InnoDB");
    $db->exec("CREATE TABLE IF NOT EXISTS ct_limits (bucket CHAR(64) PRIMARY KEY,hits INT UNSIGNED NOT NULL,expires BIGINT NOT NULL,INDEX(expires)) ENGINE=InnoDB");
    ct_query($db,"INSERT IGNORE INTO ct_options(name,payload) VALUES ('guard_schema','1')");
}
function guard_id(): string {return hash('sha256',session_id());}
function guard_start(PDO $db,int $uid): void {
    ct_query($db,'DELETE FROM ct_sessions WHERE seen<? OR epoch<>?',[time()-86400,ct_epoch($db)]);
    ct_query($db,'INSERT INTO ct_sessions VALUES(?,?,?,?,?)',[guard_id(),$uid,time(),time(),ct_epoch($db)]);
    ct_event($db,$uid,'login_ok');
}
function guard_valid(PDO $db,int $uid,bool $touch=false): bool {
    $policy=guard_policy($db);
    $valid=ct_query($db,'SELECT 1 FROM ct_sessions WHERE token=? AND uid=? AND epoch=? AND seen>? AND started>?',[guard_id(),$uid,ct_epoch($db),time()-60*$policy['idle'],time()-60*$policy['absolute']])->fetchColumn();
    if($valid&&$touch)ct_query($db,'UPDATE ct_sessions SET seen=? WHERE token=?',[time(),guard_id()]);
    return (bool)$valid;
}
function guard_rate(PDO $db,string $purpose,int $count,int $seconds): void {
    $bucket=hash('sha256',$purpose.'|'.($_SERVER['REMOTE_ADDR']??'local'));
    $now=time();
    ct_query($db,'DELETE FROM ct_limits WHERE expires<=? LIMIT 50',[$now]);
    ct_query($db,'INSERT INTO ct_limits VALUES (?,1,?) ON DUPLICATE KEY UPDATE hits=IF(expires<=?,1,hits+1),expires=IF(expires<=?,VALUES(expires),expires)',[$bucket,$now+$seconds,$now,$now]);
    $hits=(int)ct_query($db,'SELECT hits FROM ct_limits WHERE bucket=?',[$bucket])->fetchColumn();
    if($hits===$count+1)ct_event($db,0,'rate_limited',$purpose);
    if($hits>$count)throw new RuntimeException('Anfragelimit erreicht. Bitte später erneut versuchen.',429);
}
function guard_password(PDO $db,array $me,mixed $pw): void {
    guard_rate($db,'reauth',30,300);
    if(!is_string($pw)||!password_verify($pw,$me['password_hash'])){
        guard_rate($db,'reauth_failed',8,300);
        ct_event($db,(int)$me['id'],'reauth_failed');
        throw new RuntimeException('Aktuelles Passwort erforderlich.',403);
    }
}
function guard_api(PDO $db,array $me,string $action,array $in): void {
    $uid=(int)$me['id'];$admin=$me['role']==='Superadmin';
    if(in_array($action,['user','roles','restore'],true)||($action==='provider_settings'&&!empty($in['save'])))guard_password($db,$me,$in['reauth']??null);
    if($action==='revoke_session'){
        guard_password($db,$me,$in['password']??null);
        $id=$in['token']??'';
        ct_fail(!is_string($id)||!preg_match('/^[a-f0-9]{64}$/D',$id)||$id===guard_id(),'Ungültige Sitzung.');
        $q=ct_query($db,'DELETE FROM ct_sessions WHERE token=? AND (uid=? OR ?=1)',[$id,$uid,(int)$admin]);
        ct_fail(!$q->rowCount(),'Sitzung nicht verfügbar.');
        ct_event($db,$uid,'session_revoked');ct_reply(['ok'=>true]);
    }
    if($action!=='guard')return;
    if(!empty($in['save'])){
        if(!$admin)throw new RuntimeException('Nur Superadmin.',403);
        guard_password($db,$me,$in['password']??null);
        $policy=guard_limits($in);
        ct_query($db,"INSERT INTO ct_options VALUES ('guard',?) ON DUPLICATE KEY UPDATE payload=VALUES(payload)",[ct_json($policy)]);
        ct_event($db,$uid,'guard_updated');
    }
    $p=guard_policy($db);
    $sessions=ct_query($db,'SELECT s.token,s.started,s.seen,a.name FROM ct_sessions s JOIN ct_accounts a ON a.user_id=s.uid WHERE (s.uid=? OR ?=1) AND s.epoch=? AND s.seen>? AND s.started>? ORDER BY s.seen DESC',[$uid,(int)$admin,ct_epoch($db),time()-60*$p['idle'],time()-60*$p['absolute']])->fetchAll();
    $events=$admin?$db->query('SELECT user_id,action,created_at FROM ct_events ORDER BY id DESC LIMIT 100')->fetchAll():[];
    $tips=[];
    if(empty($me['totp_secret']))$tips[]='TOTP im eigenen Konto aktivieren.';
    if($admin&&!ct_policy($db)['admin2fa']&&!ct_policy($db)['all2fa'])$tips[]='TOTP für Administratoren verpflichtend machen.';
    if(!function_exists('sodium_crypto_pwhash'))$tips[]='PHP-Erweiterung sodium aktivieren.';
    if($admin&&ct_integrity()['errors'])$tips[]='Integrität prüfen und Originaldateien wiederherstellen.';
    if($admin&&is_file(dirname(__DIR__).'/config/recovery-key.php'))$tips[]='Recovery-Schlüssel nach Gebrauch entfernen.';
    ct_reply(compact('sessions','events','tips','admin')+['policy'=>$p,'current'=>guard_id()]);
}
function guard_key(string $pass,string $salt): string {
    ct_fail(!function_exists('sodium_crypto_pwhash'),'PHP sodium erforderlich.');
    ct_fail(strlen($pass)<12||strlen($pass)>256,'Backup-Passwort muss 12–256 Bytes haben.');
    return sodium_crypto_pwhash(32,$pass,$salt,2,33554432,SODIUM_CRYPTO_PWHASH_ALG_ARGON2ID13);
}
function guard_seal(array $snapshot,string $pass): array {
    $salt=random_bytes(16);$nonce=random_bytes(24);$key=guard_key($pass,$salt);
    $cipher=sodium_crypto_aead_xchacha20poly1305_ietf_encrypt(ct_json($snapshot),'Collectora-v1',$nonce,$key);
    sodium_memzero($key);
    return ['format'=>'collectora-encrypted-v1','data'=>base64_encode($salt.$nonce.$cipher)];
}
function guard_open(array $input,string $pass): array {
    if(($input['format']??'')!=='collectora-encrypted-v1')return $input;
    $raw=base64_decode($input['data']??'',true);
    ct_fail(!$raw||strlen($raw)<56,'Beschädigtes Backup.');
    $key=guard_key($pass,substr($raw,0,16));
    $plain=sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(substr($raw,40),'Collectora-v1',substr($raw,16,24),$key);
    sodium_memzero($key);
    ct_fail($plain===false,'Backup-Passwort falsch oder Sicherung beschädigt.');
    return json_decode($plain,true,64,JSON_THROW_ON_ERROR);
}
function guard_failure(PDO $db,int $uid,int $max,int $minutes): void {
    ct_query($db,"UPDATE ct_users SET locked_until=IF(failures+1>=?,DATE_ADD(NOW(),INTERVAL $minutes MINUTE),NULL),failures=IF(failures+1>=?,0,failures+1) WHERE id=?",[$max,$max,$uid]);
    ct_event($db,$uid,'login_failed');
}
function guard_others(PDO $db,array $me,string $event): void {
    ct_query($db,'DELETE FROM ct_sessions WHERE uid=? AND token<>?',[$me['id'],guard_id()]);
    ct_event($db,(int)$me['id'],$event);
}
function guard_logout(PDO $db,array $me): void {
    ct_query($db,'DELETE FROM ct_sessions WHERE token=?',[guard_id()]);
    ct_event($db,(int)$me['id'],'logout');
}
