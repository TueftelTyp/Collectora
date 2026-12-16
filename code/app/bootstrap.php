<?php
declare(strict_types=1);
ini_set('display_errors','0');
$publicRoot=realpath(__DIR__.'/../public');
$documentRoot=realpath($_SERVER['DOCUMENT_ROOT']??'');
if ($publicRoot===false || $documentRoot!==$publicRoot) {http_response_code(503); exit('Webroot muss auf den Ordner public zeigen. Bitte Hosting-Konfiguration korrigieren.');}


header("Content-Security-Policy: default-src 'self'; script-src 'self'; script-src-attr 'none'; style-src 'self'; style-src-attr 'none'; img-src 'self' data: https: http:; font-src 'self' data:; connect-src 'self'; media-src 'self' blob:; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff'); header('Referrer-Policy: no-referrer'); header('X-Frame-Options: DENY'); header('Cache-Control: no-store');
$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
if (!$https && PHP_SAPI !== 'cli-server') { http_response_code(400); exit('Bitte HTTPS verwenden.'); }
session_set_cookie_params(['httponly'=>true,'secure'=>$https,'samesite'=>'Strict']); ini_set('session.use_strict_mode','1'); session_start();
function e($s): string {return htmlspecialchars((string)$s, ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function go(): never {header('Location: index.php',true,303);exit;}
function p(string $k): string {return is_string($_POST[$k]??null)?trim($_POST[$k]):'';}
function csrf(): void {if (!hash_equals($_SESSION['csrf'],p('csrf'))) {http_response_code(403);exit('Ungültige Anfrage.');}}
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
function token(): void {echo '<input type="hidden" name="csrf" value="'.e($_SESSION['csrf']).'">';}
function db(array $c): PDO {return new PDO('mysql:host='.$c['host'].';port='.$c['port'].';dbname='.$c['database'].';charset=utf8mb4',$c['user'],$c['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);}
function field(string $name,string $label,string $type='text',string $value=''): void {echo '<label>'.e($label).'<input name="'.e($name).'" type="'.e($type).'" value="'.e($value).'" required></label>';}
require __DIR__.'/diagnostics/diagnostics.php';
require __DIR__.'/system/system.php';
require __DIR__.'/domain/security.php';
require __DIR__.'/domain/migration.php';
require __DIR__.'/domain/validation.php';
require __DIR__.'/domain/api.php';require __DIR__.'/domain/guard.php';
$config=__DIR__.'/config/config.php'; $installed=is_file($config); $error=''; $me=null; $pdo=null;
// Initial setup is deliberately gated by an FTP-created random secret file.
if (!$installed && $_SERVER['REQUEST_METHOD']==='POST') {
 csrf();
 $lock=null; $tmp=null;
 try {
  $secretFile=__DIR__.'/config/setup-key.php';
  $secret=ct_secret($secretFile);
  if (!is_string($secret)||strlen($secret)<24||!hash_equals($secret,p('setup_key'))) throw new RuntimeException('Installationsschlüssel ungültig.');
  if (!preg_match('/\A[a-zA-Z0-9._:-]+\z/',p('host'))||!preg_match('/\A[a-zA-Z0-9_-]+\z/',p('database'))||!ctype_digit(p('port'))||(int)p('port')<1||(int)p('port')>65535) throw new RuntimeException('Datenbankangaben ungültig.');
  if (!is_string($_POST['admin_password']??null)||!filter_var(p('email'),FILTER_VALIDATE_EMAIL)||strlen(p('email'))>190||strlen($_POST['admin_password']??'')<12||strlen($_POST['admin_password']??'')>72) throw new RuntimeException('E-Mail oder Passwort ungültig (12–72 Bytes).');
  $c=['host'=>p('host'),'port'=>(int)p('port'),'database'=>p('database'),'user'=>p('db_user'),'password'=>is_string($_POST['db_password']??null)?$_POST['db_password']:''];
  $lock=@fopen(__DIR__.'/config/install.lock','c'); if (!$lock||!flock($lock,LOCK_EX|LOCK_NB)) throw new RuntimeException('Installation gesperrt.');
  if (is_file($config)) {flock($lock,LOCK_UN);fclose($lock);$lock=null;go();}
  $pdo=db($c);
  foreach (['ct_users','ct_collections','ct_items','ct_schema_versions'] as $table) { $s=$pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?');$s->execute([$table]);if($s->fetchColumn())throw new RuntimeException('Collectora-Tabellen existieren bereits. Bitte leere Datenbank verwenden.'); }
  $created=[];
  try {
   $schema=require __DIR__.'/database/schema.php'; foreach($schema as $table=>$sql){$pdo->exec($sql);$created[]=$table;}
   $pdo->exec("INSERT INTO ct_schema_versions(version) VALUES ('0.1.3')");
   $s=$pdo->prepare('INSERT INTO ct_users(email,password_hash) VALUES (?,?)');$s->execute([p('email'),password_hash($_POST['admin_password'],PASSWORD_DEFAULT)]);
   $contents='<?php return '.var_export($c,true).';';
   $tmp=__DIR__.'/config/cfg-'.bin2hex(random_bytes(16)).'.php'; $oldMask=umask(0077); try { $handle=@fopen($tmp,'xb'); if (!$handle) throw new RuntimeException('Konfiguration nicht schreibbar.'); try { if (fwrite($handle,$contents)!==strlen($contents)||!fflush($handle)) throw new RuntimeException('Konfiguration nicht schreibbar.'); } finally { fclose($handle); } if (!@rename($tmp,$config)) throw new RuntimeException('Konfiguration nicht schreibbar.'); $tmp=null; } finally { umask($oldMask); }
  } catch(Throwable $ex){foreach(array_reverse($created) as $table){try{$pdo->exec('DROP TABLE '.$table);}catch(Throwable){}}throw $ex;}
  @unlink($secretFile); flock($lock,LOCK_UN); fclose($lock); $lock=null; session_regenerate_id(true); go();
 } catch(Throwable $ex){$error=$ex instanceof PDOException?'Datenbankfehler. Zugangsdaten, Rechte und leere Datenbank prüfen.':($ex instanceof RuntimeException?$ex->getMessage():'Installation fehlgeschlagen.');} finally { if ($tmp!==null && is_file($tmp)) @unlink($tmp); if (is_resource($lock)) {flock($lock,LOCK_UN);fclose($lock);} }
}
if ($installed) {
 try {$pdo=db(require $config);if(!ct_query($pdo,"SELECT 1 FROM ct_schema_versions WHERE version='0.2.0'")->fetchColumn())ct_upgrade($pdo);guard_init($pdo);}catch(Throwable){http_response_code(503);exit('Datenbank nicht erreichbar.');}
 if(isset($_SESSION['challenge']) && $_SESSION['challenge']['until']<=time()){
     unset($_SESSION['challenge']);
     $error='Anmeldung abgelaufen. Bitte erneut anmelden.';
 }
 if(isset($_SESSION['uid'])){try{$s=$pdo->prepare('SELECT u.id,u.email,u.password_hash,a.* FROM ct_users u JOIN ct_accounts a ON a.user_id=u.id WHERE u.id=?');$s->execute([$_SESSION['uid']]);$me=$s->fetch()?:null;if($me&&!hash_equals(ct_epoch($pdo),$_SESSION['auth_epoch']??'')){$me=null;unset($_SESSION['uid']);}if($me&&!empty($me['disabled'])){$me=null;unset($_SESSION['uid']);}if($me&&!hash_equals(hash('sha256',$me['password_hash']),(string)($_SESSION['auth_stamp']??''))){unset($_SESSION['uid'],$_SESSION['auth_stamp']);$me=null;}}catch(Throwable){http_response_code(503);exit('Datenbankabfrage fehlgeschlagen.');}}
 if($me&&!guard_valid($pdo,(int)$me['id'],true)){unset($_SESSION['uid']);$me=null;}
 if(isset($_GET['api']))ct_api($pdo,$me);
 if($me && ct_paused() && $me['role']!=='Superadmin'){
     guard_logout($pdo,$me);
     $_SESSION=['csrf'=>bin2hex(random_bytes(32))];
     $me=null;
     go();
 }
 if($_SERVER['REQUEST_METHOD']==='POST'){
  csrf();$action=p('action');
  try {
   if(!$me && $action==='cancel'){
      unset($_SESSION['challenge']);
      go();
   }
   if(!$me && in_array($action,['login','verify'],true)){
      $limits=guard_policy($pdo);
      $max=$limits['attempts'];
      $minutes=$limits['minutes'];
      $verify=$action==='verify';
      if(!$verify)unset($_SESSION['challenge']);
      guard_rate($pdo,$verify?'verify':'login',$max*5,$minutes*60);
      $pending=$_SESSION['challenge']??null;
      if($verify && !$pending)throw new RuntimeException('Anmeldung abgelaufen. Bitte erneut anmelden.');
      $pdo->beginTransaction();
      $where=$verify?'u.id=?':'u.email=?';
      $u=ct_query($pdo,"SELECT u.*,a.*, (locked_until > NOW()) AS is_locked FROM ct_users u JOIN ct_accounts a ON a.user_id=u.id WHERE $where FOR UPDATE",
          [$verify?$pending['id']:p('email')])->fetch();
      if(!$u || $u['is_locked'] || $u['disabled']){
          $pdo->rollBack();
          // Match the work of checking credentials even when the account is unavailable.
          if(!$verify){
              password_verify(is_string($_POST['password']??null)?$_POST['password']:'','$2y$10$MqtuuI58e8UnNBppQ932Qu.Ph5ajL5QgReCG69cdx71/jW6CVL/pG');
              usleep(300000);
          }
          unset($_SESSION['challenge']);
          throw new RuntimeException('Anmeldung fehlgeschlagen.');
      }
      $epoch=ct_epoch($pdo);
      $stamp=hash('sha256',ct_json([$u['password_hash'],$u['totp_secret'],$epoch]));
      if(!$verify){
          if(!password_verify(is_string($_POST['password']??null)?$_POST['password']:'',$u['password_hash'])){
              $pdo->rollBack();
              guard_failure($pdo,$u['id'],$max,$minutes);
              usleep(300000);
              throw new RuntimeException('Anmeldung fehlgeschlagen.');
          }
          if(ct_paused() && $u['role']!=='Superadmin')throw new RuntimeException('Wartung aktiv. Bitte später erneut versuchen.');
          if(!empty($u['totp_secret'])){
              $pdo->commit();
              if(!session_regenerate_id(true))throw new RuntimeException('Sitzung konnte nicht gestartet werden.');
              $_SESSION=['csrf'=>bin2hex(random_bytes(32)),'challenge'=>[
                  'id'=>$u['id'],'stamp'=>$stamp,'until'=>time()+300,'tries'=>0
              ]];
              go();
          }
      }else{
          if(empty($u['totp_secret']) || $pending['until']<=time() || !hash_equals($pending['stamp'],$stamp)){
              unset($_SESSION['challenge']);
              throw new RuntimeException('Anmeldung abgelaufen. Bitte erneut anmelden.');
          }
          $code=p('otp');
          $step=ct_check_otp($u['totp_secret'],$code,(int)$u['totp_last']);
          if($step>=0){
              ct_query($pdo,'UPDATE ct_accounts SET totp_last=? WHERE user_id=?',[$step,$u['id']]);
          }else{
              $codes=json_decode($u['recovery_codes']??'[]',true);
              $ix=array_search(hash('sha256',$code),$codes,true);
              if($ix===false){
                  $pdo->rollBack();
                  guard_failure($pdo,$u['id'],$max,$minutes);
                  if(++$_SESSION['challenge']['tries']>=min(5,$max)){
                      unset($_SESSION['challenge']);
                      throw new RuntimeException('Zu viele Versuche. Bitte später erneut anmelden.');
                  }
                  throw new RuntimeException('Code ungültig oder bereits verwendet.');
              }
              unset($codes[$ix]);
              ct_query($pdo,'UPDATE ct_accounts SET recovery_codes=? WHERE user_id=?',[ct_json(array_values($codes)),$u['id']]);
          }
      }
      if(ct_paused() && $u['role']!=='Superadmin')throw new RuntimeException('Wartung aktiv.');
      ct_query($pdo,'UPDATE ct_users SET failures=0,locked_until=NULL WHERE id=?',[$u['id']]);
      if(!session_regenerate_id(true))throw new RuntimeException('Sitzung konnte nicht gestartet werden.');
      unset($_SESSION['challenge']);
      guard_start($pdo,(int)$u['id']);
      $pdo->commit();
      $_SESSION=['csrf'=>bin2hex(random_bytes(32)),'uid'=>$u['id'],'auth_stamp'=>hash('sha256',$u['password_hash']),'auth_epoch'=>$epoch];
      go();
   }
   if(!$me)throw new RuntimeException('Bitte anmelden.');
   if($action==='logout'){guard_logout($pdo,$me);$_SESSION=[];session_destroy();go();}
   throw new RuntimeException('Unbekannte Aktion.');
  }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();$error=$ex instanceof PDOException?'Datenbankoperation fehlgeschlagen.':($ex instanceof RuntimeException?$ex->getMessage():'Aktion fehlgeschlagen.');}
 }
}

if($me){
  try{ct_right($me,'read',ct_roles($pdo));}catch(Throwable){http_response_code(403);exit('Leseberechtigung fehlt / Read permission denied.');}
  $boot=ct_read_state($pdo,$me);$boot['csrf']=$_SESSION['csrf'];$boot['me']=['id'=>(int)$me['id'],'name'=>$me['name'],'email'=>$me['email'],'role'=>$me['role'],'totp'=>!empty($me['totp_secret'])];
  $boot['mustEnroll']=ct_needs_totp($me,ct_policy($pdo),ct_roles($pdo));if($boot['mustEnroll']){$boot['state']=json_decode(file_get_contents(__DIR__.'/domain/defaults.json'),true);$boot['state']['users']=[array_merge($boot['me'],['locked'=>false])];}
  $heroes=array_values(array_filter($boot['state']['items'],fn($i)=>empty($i['wish'])));$pool=array_values(array_filter($heroes,fn($i)=>$i['id']!==($_SESSION['hero_id']??null)));if(!$pool)$pool=$heroes;$boot['heroId']=$pool?$pool[random_int(0,count($pool)-1)]['id']:null;$_SESSION['hero_id']=$boot['heroId'];
  require_once __DIR__.'/domain/presentation.php';$boot['presentation']=ct_presentation($pdo);
  $html=file_get_contents(__DIR__.'/Views/application.html');
  echo str_replace('/*COLLECTORA_BOOT*/', json_encode($boot,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR),$html);
}elseif($installed)require __DIR__.'/Views/welcome.php';
else require __DIR__.'/Views/page.php';
