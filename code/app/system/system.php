<?php
declare(strict_types=1);
function ct_version(): string { return trim((string)file_get_contents(dirname(__DIR__,2).'/VERSION')); }
function ct_integrity(): array {
    $root=dirname(__DIR__,2); $manifest=$root.'/SHA256SUMS.txt';
    $result=['version'=>ct_version(),'checked'=>0,'errors'=>[]];
    $lines=@file($manifest,FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES);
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
