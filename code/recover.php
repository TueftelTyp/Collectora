<?php
declare(strict_types=1);
require_once __DIR__.'/app/domain/security.php';
// Private implementation; invoked only by public/recover.php.
if(!defined('CT_RECOVERY_ENTRY')){http_response_code(404);exit;}
header("Content-Security-Policy: default-src 'none'; style-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
ini_set('display_errors','0');
header('Cache-Control: no-store');header('Referrer-Policy: no-referrer');header('X-Frame-Options: DENY');header('X-Content-Type-Options: nosniff');
if(realpath($_SERVER['DOCUMENT_ROOT']??'')!==realpath(__DIR__.'/public')||empty($_SERVER['HTTPS'])||$_SERVER['HTTPS']==='off'){http_response_code(404);exit;}
$keyfile=__DIR__.'/app/config/recovery-key.php';$config=__DIR__.'/app/config/config.php';
if(!is_file($keyfile)||!is_file($config)){http_response_code(404);exit;}
session_set_cookie_params(['secure'=>true,'httponly'=>true,'samesite'=>'Strict']);ini_set('session.use_strict_mode','1');session_start();
$_SESSION['recovery_csrf']??=bin2hex(random_bytes(32));
function ct_rpost(string $key): string {return is_string($_POST[$key]??null)?$_POST[$key]:'';}
$message='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    $lock=null;
    try{
        if(!hash_equals($_SESSION['recovery_csrf'],ct_rpost('csrf')))throw new RuntimeException();
        $lock=@fopen(__DIR__.'/app/config/recovery.lock','c');if(!$lock||!flock($lock,LOCK_EX|LOCK_NB))throw new RuntimeException();
        clearstatcache(true,$keyfile);$key=ct_secret($keyfile);
        if(time()-(filemtime($keyfile)?:0)>1800||!is_string($key)||strlen($key)<32||!hash_equals($key,ct_rpost('key')))throw new RuntimeException();
        $email=trim(ct_rpost('email'));$password=ct_rpost('password');
        if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($password)<12||strlen($password)>72)throw new RuntimeException();
        $c=require $config;$pdo=new PDO('mysql:host='.$c['host'].';port='.$c['port'].';dbname='.$c['database'].';charset=utf8mb4',$c['user'],$c['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
        $pdo->beginTransaction();try{
            $account=$pdo->prepare("SELECT a.role FROM ct_accounts a JOIN ct_users u ON u.id=a.user_id WHERE u.email=? FOR UPDATE");
            $account->execute([$email]);
            if($account->fetchColumn()!=='Superadmin')throw new RuntimeException();
            $s=$pdo->prepare('UPDATE ct_users SET password_hash=?, failures=0, locked_until=NULL WHERE email=?');$s->execute([password_hash($password,PASSWORD_DEFAULT),$email]);if($s->rowCount()!==1)throw new RuntimeException();
            $pdo->prepare('UPDATE ct_accounts SET totp_secret=NULL,totp_last=-1,recovery_codes=NULL,disabled=0 WHERE user_id=(SELECT id FROM ct_users WHERE email=?)')->execute([$email]);
            $pdo->prepare("DELETE FROM ct_sessions WHERE uid=(SELECT id FROM ct_users WHERE email=?)")->execute([$email]);
            $pdo->prepare("INSERT INTO ct_events(user_id,action,details) SELECT id,'recovery','' FROM ct_users WHERE email=?")->execute([$email]);
            if(!@unlink($keyfile))throw new RuntimeException();$pdo->commit();
        }finally{if($pdo->inTransaction())$pdo->rollBack();}
        $_SESSION=[];session_destroy();header('Location: index.php',true,303);exit;
    }catch(Throwable){$message='Wiederherstellung fehlgeschlagen. Angaben und Freischaltung per FTP prüfen.';usleep(300000);}finally{if(is_resource($lock)){flock($lock,LOCK_UN);fclose($lock);}}
}
?><!doctype html><html lang="de"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Collectora Wiederherstellung</title><link rel="stylesheet" href="assets/css/style.css"><main><section><h1>Administratorzugang wiederherstellen</h1><p><?=htmlspecialchars($message,ENT_QUOTES,'UTF-8')?></p><form method="post"><input type="hidden" name="csrf" value="<?=htmlspecialchars($_SESSION['recovery_csrf'],ENT_QUOTES,'UTF-8')?>"><label>FTP-Wiederherstellungsschlüssel<input name="key" type="password" required></label><label>E-Mail<input name="email" type="email" required></label><label>Neues Passwort<input name="password" type="password" minlength="12" required></label><button>Passwort zurücksetzen</button></form></section></main></html>
