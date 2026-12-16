<?php
declare(strict_types=1);
function ct_version(): string { return trim((string)file_get_contents(dirname(__DIR__,2).'/VERSION')); }
function ct_integrity(): array {
    $root=dirname(__DIR__,2); $manifest=$root.'/SHA256SUMS.txt';
    $result=['version'=>ct_version(),'checked'=>0,'errors'=>[]];
    $bytes=@file_get_contents($manifest);
    $signature=base64_decode((string)@file_get_contents($root.'/SHA256SUMS.sig'),true);
    if(!function_exists('sodium_crypto_sign_verify_detached')||!$bytes||strlen((string)$signature)!==64||!sodium_crypto_sign_verify_detached($signature,$bytes,base64_decode('kHwn7wyThVbaGnFRxSD5LzEZy5oCrqLvcvvM7nuYeKw='))){
        $result['errors'][]='Manifestsignatur ungültig oder PHP sodium fehlt.';return $result;
    }
    $lines=preg_split('/\r?\n/',trim($bytes)); // FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES);
    if (!$lines) { $result['errors'][]='Manifest fehlt oder ist leer'; return $result; }
    foreach($lines as $line){
        if(!preg_match('~^([a-f0-9]{64})  ([a-zA-Z0-9_./-]+)$~D',$line,$m)||in_array('..',explode('/',$m[2]),true)||str_starts_with($m[2],'/')){$result['errors'][]='Ungueltiger Manifesteintrag';continue;}
        $path=$root.'/'.$m[2];$real=realpath($path);$result['checked']++;
        if(!$real||!str_starts_with($real,$root.DIRECTORY_SEPARATOR)||!is_file($real)||is_link($path)||!hash_equals($m[1],(string)@hash_file('sha256',$real)))$result['errors'][]=$m[2];
    }
    return $result;
}
function ct_migrate(PDO $pdo): void {
    $lock='ct_migrate_'.substr(hash('sha256',(string)$pdo->query('SELECT DATABASE()')->fetchColumn()),0,32);
    $s=$pdo->prepare('SELECT GET_LOCK(?, 5)');$s->execute([$lock]);if((int)$s->fetchColumn()!==1)throw new RuntimeException('Migration bereits aktiv.');
    try {
        $pdo->exec(require dirname(__DIR__).'/database/migrations/001.php');
        $pdo->exec("INSERT IGNORE INTO ct_schema_versions(version) VALUES ('0.1.3')");
    } finally { $s=$pdo->prepare('SELECT RELEASE_LOCK(?)');$s->execute([$lock]); }
}
function ct_maintenance(): array {
    $dir=dirname(__DIR__).'/storage';$removed=0;$failed=0;
    foreach(glob($dir.'/ct-tmp-*')?:[] as $path){if(!is_link($path)&&is_file($path)&&($mtime=@filemtime($path))!==false&&$mtime<time()-86400){if(@unlink($path))$removed++;else $failed++;}}
    return ['version'=>ct_version(),'removed'=>$removed,'failed'=>$failed];
}

function ct_paused(): bool {
    return is_file(__DIR__.'/../storage/maintenance.flag');
}
function ct_quick(PDO $db): array {
    $extensions=[];
    foreach(['pdo_mysql','sodium','mbstring','dom','curl','zip'] as $name)$extensions[$name]=extension_loaded($name);
    return ['release'=>ct_version(),'paused'=>ct_paused(),'php'=>PHP_VERSION,
        'supported'=>PHP_VERSION_ID>=80300,'db'=>$db->getAttribute(PDO::ATTR_SERVER_VERSION),
        'connected'=>(int)$db->query('SELECT 1')->fetchColumn()===1,
        'extensions'=>$extensions,'storage'=>is_writable(__DIR__.'/../storage'),
        'memory'=>ini_get('memory_limit'),'upload'=>ini_get('upload_max_filesize'),'post'=>ini_get('post_max_size')];
}
function ct_set_paused(PDO $db,array $me,array $in): void {
    if($me['role']!=='Superadmin')ct_reply(['error'=>'Nur Superadmin.'],403);
    guard_password($db,$me,$in['password']??null);
    $enabled=$in['enabled']??null;
    ct_fail(!is_bool($enabled),'Ungültiger Modus.');
    $file=__DIR__.'/../storage/maintenance.flag';
    if(ct_paused()===$enabled)return;
    if($enabled){
        $handle=@fopen($file,'xb');
        if(!$handle)throw new RuntimeException('Wartungsdatei konnte nicht angelegt werden.');
        fclose($handle);
    }elseif(!@unlink($file))throw new RuntimeException('Wartungsdatei konnte nicht entfernt werden.');
    clearstatcache(true,$file);
    ct_event($db,(int)$me['id'],$enabled?'maintenance_on':'maintenance_off');
}
