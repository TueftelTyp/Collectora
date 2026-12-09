<?php
declare(strict_types=1);
function ct_upgrade(PDO $db): void {
    $key='collectora_'.substr(hash('sha256',(string)$db->query('SELECT DATABASE()')->fetchColumn()),0,30);
    if((int)ct_query($db,'SELECT GET_LOCK(?,10)',[$key])->fetchColumn()!==1)throw new RuntimeException('Migration gesperrt.');
    try {
        // Additive and retryable DDL: MySQL implicitly commits schema changes.
        $db->exec('CREATE TABLE IF NOT EXISTS ct_accounts (user_id BIGINT UNSIGNED PRIMARY KEY,name VARCHAR(190) NOT NULL,role VARCHAR(190) NOT NULL,disabled TINYINT NOT NULL DEFAULT 0,totp_secret VARCHAR(64) NULL,totp_last BIGINT NOT NULL DEFAULT -1,recovery_codes TEXT NULL,FOREIGN KEY(user_id) REFERENCES ct_users(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $db->exec('CREATE TABLE IF NOT EXISTS ct_workspaces (user_id BIGINT UNSIGNED PRIMARY KEY,revision BIGINT UNSIGNED NOT NULL DEFAULT 0,payload LONGTEXT NOT NULL,updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,FOREIGN KEY(user_id) REFERENCES ct_users(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $db->exec('CREATE TABLE IF NOT EXISTS ct_options (name VARCHAR(64) PRIMARY KEY,payload LONGTEXT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $db->exec('CREATE TABLE IF NOT EXISTS ct_events (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,action VARCHAR(60) NOT NULL,details LONGTEXT NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $defaults=json_decode(file_get_contents(__DIR__.'/defaults.json'),true,512,JSON_THROW_ON_ERROR);
        $roles=[['name'=>'Sammler','rights'=>['read','create','edit','delete','loan','scrape']],['name'=>'Moderator','rights'=>['read','create','edit','delete','loan','scrape','moderate']],['name'=>'Administrator','rights'=>['read','create','edit','delete','loan','scrape','moderate','users','settings']]];
        $db->beginTransaction();
        ct_query($db,"INSERT IGNORE INTO ct_options(name,payload) VALUES ('roles',?)",[ct_json($roles)]);
        $first=(int)$db->query('SELECT MIN(id) FROM ct_users')->fetchColumn();
        foreach($db->query('SELECT id,email FROM ct_users')->fetchAll() as $u){
            ct_query($db,'INSERT IGNORE INTO ct_accounts(user_id,name,role) VALUES (?,?,?)',[$u['id'],$u['email'],(int)$u['id']===$first?'Superadmin':'Sammler']);
            if(ct_query($db,'SELECT 1 FROM ct_workspaces WHERE user_id=?',[$u['id']])->fetchColumn())continue;
            $s=$defaults;
            $s['roles']=$roles;
            foreach(ct_query($db,'SELECT * FROM ct_collections WHERE user_id=? ORDER BY id',[$u['id']])->fetchAll() as $c)$s['cats'][]=['id'=>(int)$c['id'],'name'=>$c['name'],'en'=>$c['name'],'parent'=>(int)$c['parent_id'],'type'=>1,'color'=>'#9871eb','icon'=>'📦','symbol'=>'collections'];
            foreach(ct_query($db,'SELECT * FROM ct_items WHERE user_id=? ORDER BY id',[$u['id']])->fetchAll() as $i)$s['items'][]=['id'=>(int)$i['id'],'cat'=>(int)$i['collection_id'],'name'=>$i['title'],'cover'=>$i['cover'],'backdrop'=>$i['backdrop'],'description'=>$i['description'],'price'=>0,'quantity'=>1,'wish'=>false,'createdAt'=>gmdate('c')];
            ct_query($db,'INSERT INTO ct_workspaces(user_id,payload) VALUES (?,?)',[$u['id'],ct_json($s)]);
        }
        ct_query($db,"INSERT IGNORE INTO ct_schema_versions(version) VALUES ('0.2.0')");$db->commit();
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}finally{ct_query($db,'SELECT RELEASE_LOCK(?)',[$key]);}
}
