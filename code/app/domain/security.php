<?php
declare(strict_types=1);
function ct_secret(string $file): string {
    // Parse only the documented literal. Never execute a secret file or echo its contents.
    $s=is_file($file)?file_get_contents($file):'';
    return preg_match("~\\A<\\?php\\s*(?:declare\\(strict_types=1\\);\\s*)?return\\s+'([A-Za-z0-9_-]{24,128})';\\s*\\z~D",$s,$m)?$m[1]:'';
}
function ct_b32(string $s): string {
    $bits='';foreach(str_split($s) as $c)$bits.=str_pad(decbin(ord($c)),8,'0',STR_PAD_LEFT);
    $out='';foreach(str_split($bits,5) as $b)$out.='ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'[bindec(str_pad($b,5,'0'))];return $out;
}
function ct_otp(string $secret,int $step): string {
    $bits='';foreach(str_split($secret) as $c){$p=strpos('ABCDEFGHIJKLMNOPQRSTUVWXYZ234567',$c);if($p===false)throw new RuntimeException('Invalid secret');$bits.=str_pad(decbin($p),5,'0',STR_PAD_LEFT);}
    $key='';foreach(str_split($bits,8) as $b)if(strlen($b)===8)$key.=chr(bindec($b));
    $h=hash_hmac('sha1',pack('N2',0,$step),$key,true);$n=ord($h[19])&15;
    return str_pad((string)((unpack('N',substr($h,$n,4))[1]&0x7fffffff)%1000000),6,'0',STR_PAD_LEFT);
}
function ct_check_otp(string $secret,string $code,int $last=-1): int {
    if(!preg_match('/^\d{6}$/D',$code))return -1;
    $now=intdiv(time(),30);for($i=$now-1;$i<=$now+1;$i++)if($i>$last&&hash_equals(ct_otp($secret,$i),$code))return $i;return -1;
}
function ct_json(mixed $v): string {return json_encode($v,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);}
function ct_reply(array $data,int $status=200): never {http_response_code($status);header('Content-Type: application/json; charset=utf-8');echo ct_json($data);exit;}
function ct_query(PDO $db,string $sql,array $args=[]): PDOStatement {$q=$db->prepare($sql);$q->execute($args);return $q;}
function ct_epoch(PDO $db): string {ct_query($db,"INSERT IGNORE INTO ct_options(name,payload) VALUES ('auth_epoch',?)",[bin2hex(random_bytes(24))]);return (string)ct_query($db,"SELECT payload FROM ct_options WHERE name='auth_epoch'")->fetchColumn();}
function ct_policy(PDO $db): array {$v=ct_query($db,"SELECT payload FROM ct_options WHERE name='security_policy'")->fetchColumn();return $v?json_decode($v,true,16,JSON_THROW_ON_ERROR):['admin2fa'=>false,'all2fa'=>false];}
function ct_needs_totp(array $user,array $policy,array $roles): bool {if(!empty($user['totp_secret']))return false;if(!empty($policy['all2fa']))return true;if(empty($policy['admin2fa']))return false;if($user['role']==='Superadmin')return true;foreach($roles as $role)if($role['name']===$user['role']&&array_intersect($role['rights'],['users','settings']))return true;return false;}
function ct_right(array $user,string $right,array $roles): void {
    if($user['role']==='Superadmin')return;
    foreach($roles as $r)if($r['name']===$user['role']&&in_array($right,$r['rights'],true))return;
    throw new RuntimeException('Berechtigung fehlt / Permission denied: '.$right,403);
}
