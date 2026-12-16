<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/app/system/system.php';
if(($argv[1]??'')==='backup'){
    require __DIR__.'/app/domain/security.php';require __DIR__.'/app/domain/validation.php';require __DIR__.'/app/domain/system-backup.php';
    try{
        $configFile=__DIR__.'/app/config/config.php';if(!is_file($configFile))throw new RuntimeException('Nicht installiert.');$c=require $configFile;
        $db=new PDO('mysql:host='.$c['host'].';port='.$c['port'].';dbname='.$c['database'].';charset=utf8mb4',$c['user'],$c['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
        $snapshot=ct_system_export($db);ct_validate_system($snapshot);require_once __DIR__.'/app/domain/guard.php';$json=ct_json(guard_seal($snapshot,getenv('COLLECTORA_BACKUP_PASSWORD')?:''));ct_fail(strlen($json)>24*1024*1024,'Backup zu groß.');$dir=__DIR__.'/app/storage';$name='ct-auto-backup-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(6)).'.json';$path=$dir.'/'.$name;
        $mask=umask(0077);try{if(file_put_contents($path,$json,LOCK_EX)!==strlen($json))throw new RuntimeException('Backup nicht schreibbar.');}finally{umask($mask);}
        echo ct_json(['ok'=>true,'file'=>$name,'sha256'=>hash('sha256',$json),'users'=>count($snapshot['tables']['ct_users'])]).PHP_EOL;exit(0);
    }catch(Throwable $e){fwrite(STDERR,$e instanceof PDOException?'Datenbankfehler.'.PHP_EOL:$e->getMessage().PHP_EOL);exit(1);}
}
$r=ct_maintenance();echo json_encode($r,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR).PHP_EOL;exit($r['failed']?1:0);
