<?php
declare(strict_types=1);
ini_set('display_errors','0');
$publicRoot=realpath(__DIR__.'/../public');
$documentRoot=realpath($_SERVER['DOCUMENT_ROOT']??'');
if ($publicRoot===false || $documentRoot!==$publicRoot) {http_response_code(503); exit('Webroot muss auf den Ordner public zeigen. Bitte Hosting-Konfiguration korrigieren.');}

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
$config=__DIR__.'/config/config.php'; $installed=is_file($config); $error=''; $me=null; $pdo=null;
// Initial setup is deliberately gated by an FTP-created random secret file.
if (!$installed && $_SERVER['REQUEST_METHOD']==='POST') {
 csrf();
 $lock=null; $tmp=null;
 try {
  $secretFile=__DIR__.'/config/setup-key.php';
  $secret=is_file($secretFile)?require $secretFile:null;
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
 try {$pdo=db(require $config);}catch(Throwable){http_response_code(503);exit('Datenbank nicht erreichbar.');}
 if(isset($_SESSION['uid'])){try{$s=$pdo->prepare('SELECT id,email,password_hash FROM ct_users WHERE id=?');$s->execute([$_SESSION['uid']]);$me=$s->fetch()?:null;if($me&&!hash_equals(hash('sha256',$me['password_hash']),(string)($_SESSION['auth_stamp']??''))){unset($_SESSION['uid'],$_SESSION['auth_stamp']);$me=null;}}catch(Throwable){http_response_code(503);exit('Datenbankabfrage fehlgeschlagen.');}}
 if($_SERVER['REQUEST_METHOD']==='POST'){
  csrf();$action=p('action');
  try {
   if($action==='login'&&!$me){
    $s=$pdo->prepare('SELECT *, (locked_until > NOW()) AS is_locked FROM ct_users WHERE email=?');$s->execute([p('email')]);$u=$s->fetch();
    if($u && !empty($u['is_locked'])) throw new RuntimeException('Anmeldung vorübergehend gesperrt.');
    if(!$u||!password_verify(is_string($_POST['password']??null)?$_POST['password']:'',$u['password_hash'])){
     if($u){$s=$pdo->prepare('UPDATE ct_users SET locked_until=IF(failures>=4,DATE_ADD(NOW(),INTERVAL 15 MINUTE),NULL),failures=IF(failures>=4,0,failures+1) WHERE id=?');$s->execute([$u['id']]);} usleep(300000);throw new RuntimeException('Anmeldung fehlgeschlagen.');}
    $pdo->prepare('UPDATE ct_users SET failures=0,locked_until=NULL WHERE id=?')->execute([$u['id']]);session_regenerate_id(true);$_SESSION['uid']=$u['id'];$_SESSION['auth_stamp']=hash('sha256',$u['password_hash']);$_SESSION['csrf']=bin2hex(random_bytes(32));go();
   }
   if(!$me)throw new RuntimeException('Bitte anmelden.');
   if($action==='migrate'){ct_migrate($pdo);go();}
   if($action==='integrity'||$action==='maintenance'){ $report=$action==='integrity'?ct_integrity():ct_maintenance();header('Content-Type: application/json; charset=utf-8');header('Content-Disposition: attachment; filename=collectora-'.$action.'.json');echo json_encode($report,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);exit;}
   if($action==='diagnostics'){ $report=ct_diagnostics($pdo); header('Content-Type: application/json; charset=utf-8'); header('Content-Disposition: attachment; filename=collectora-diagnose.json'); echo json_encode($report,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR); exit; }
   if($action==='logout'){$_SESSION=[];session_destroy();go();}
   if($action==='collection'){
    $name=p('name');$parent=p('parent');if($name===''||strlen($name)>190)throw new RuntimeException('Sammlungsname ungültig.');
    if($parent!==''){ $s=$pdo->prepare('SELECT id FROM ct_collections WHERE id=? AND user_id=?');$s->execute([$parent,$me['id']]);if(!$s->fetch())throw new RuntimeException('Übergeordnete Sammlung ungültig.');}
    $pdo->prepare('INSERT INTO ct_collections(user_id,parent_id,name) VALUES (?,?,?)')->execute([$me['id'],$parent===''?null:$parent,$name]);go();
   }
   if($action==='item'){
    $title=p('title');$url=p('cover');$back=p('backdrop');if(strlen(p('description'))>60000)throw new RuntimeException('Beschreibung zu lang.');if($title===''||strlen($title)>255)throw new RuntimeException('Titel ungültig.');
    foreach([$url,$back] as $v)if($v!==''&&(!filter_var($v,FILTER_VALIDATE_URL)||parse_url($v,PHP_URL_SCHEME)!=='https'||strlen($v)>2000))throw new RuntimeException('Bildlinks müssen gültige HTTPS-URLs sein.');
    $s=$pdo->prepare('SELECT id FROM ct_collections WHERE id=? AND user_id=?');$s->execute([p('collection'),$me['id']]);if(!$s->fetch())throw new RuntimeException('Sammlung ungültig.');
    $pdo->prepare('INSERT INTO ct_items(user_id,collection_id,title,cover,backdrop,description) VALUES (?,?,?,?,?,?)')->execute([$me['id'],p('collection'),$title,$url,$back,p('description')]);go();
   }
   if($action==='delete_item'){$pdo->prepare('DELETE FROM ct_items WHERE id=? AND user_id=?')->execute([p('id'),$me['id']]);go();}
   throw new RuntimeException('Unbekannte Aktion.');
  }catch(Throwable $ex){$error=$ex instanceof PDOException?'Datenbankoperation fehlgeschlagen.':($ex instanceof RuntimeException?$ex->getMessage():'Aktion fehlgeschlagen.');}
 }
}

require __DIR__.'/Views/page.php';
