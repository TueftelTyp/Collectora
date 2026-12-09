<?php
declare(strict_types=1);
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'diagnostics.php') { http_response_code(404); exit; }
function ct_diagnostics(PDO $pdo): array {
    $report = ['version'=>ct_version(),'php'=>PHP_VERSION,'driver'=>'mysql','tests'=>[]];
    $check = function(string $name, callable $fn) use (&$report): bool {
        try { if ($fn() !== true) throw new RuntimeException('assertion'); $report['tests'][]=['test'=>$name,'status'=>'pass']; return true; }
        catch (Throwable $e) { $report['tests'][]=['test'=>$name,'status'=>'fail','error'=> $e instanceof PDOException ? 'SQLSTATE '.preg_replace('/[^A-Z0-9]/','',(string)$e->getCode()) : 'Pruefung fehlgeschlagen']; return false; }
    };
    $skip=function(string $name)use(&$report){$report['tests'][]=['test'=>$name,'status'=>'skip'];};
    $check('DocumentRoot ist public',fn()=>realpath($_SERVER['DOCUMENT_ROOT']??'')===realpath(dirname(__DIR__,2).'/public'));
    $check('App ausserhalb DocumentRoot',fn()=>realpath(dirname(__DIR__))!==realpath($_SERVER['DOCUMENT_ROOT']??'') && !str_starts_with(realpath(dirname(__DIR__)).DIRECTORY_SEPARATOR,realpath($_SERVER['DOCUMENT_ROOT']??'').DIRECTORY_SEPARATOR));
    $check('Konfigurationsordner beschreibbar',fn()=>is_writable(dirname(__DIR__).'/config'));
    $check('Dateiintegritaet',fn()=>ct_integrity()['errors']===[]);
    $check('Schema-Version 0.2.0',fn()=>(bool)$pdo->query("SELECT COUNT(*) FROM ct_schema_versions WHERE version='0.2.0'")->fetchColumn());
    $check('PHP >= 8.3',fn()=>PHP_VERSION_ID>=80300);
    $check('PDO MySQL',fn()=>in_array('mysql',PDO::getAvailableDrivers(),true));
    $check('Datenbankverbindung',fn()=>(int)$pdo->query('SELECT 1')->fetchColumn()===1);
    foreach(['ct_users'=>['id','email','password_hash','failures','locked_until'],'ct_collections'=>['id','user_id','parent_id','name'],'ct_items'=>['id','user_id','collection_id','title','cover','backdrop','description']] as $table=>$columns){
        $check('Schema '.$table,function()use($pdo,$table,$columns){$rows=$pdo->query('SHOW COLUMNS FROM '.$table)->fetchAll(PDO::FETCH_ASSOC);return !array_diff($columns,array_column($rows,'Field'));});
    }
    $check('JSON',fn()=>json_decode(json_encode(['text'=>'Ä😀'],JSON_THROW_ON_ERROR),true,512,JSON_THROW_ON_ERROR)===['text'=>'Ä😀']);
    foreach(['ct_accounts','ct_workspaces','ct_options','ct_events'] as $table)$check('Schema '.$table,fn()=>$pdo->query('SELECT COUNT(*) FROM '.$table)->fetchColumn()!==false);
    $check('Workspace JSON lesbar',function()use($pdo){foreach($pdo->query('SELECT payload FROM ct_workspaces') as $r)if(!is_array(json_decode($r['payload'],true,512,JSON_THROW_ON_ERROR)))return false;return true;});
    $report['optional_extensions']=['zip'=>extension_loaded('zip'),'mbstring'=>extension_loaded('mbstring'),'curl'=>extension_loaded('curl')];
    $check('Dateisystem Schreiben Lesen Entfernen',function(){ $file=dirname(__DIR__).'/config/cfg-diag-'.bin2hex(random_bytes(16)).'.php';$h=@fopen($file,'xb');if(!$h)return false;try{$ok=fwrite($h,'<?php exit;')===11; }finally{fclose($h);} $ok=$ok&&file_get_contents($file)==='<?php exit;';return @unlink($file)&&$ok; });
    $prefix='ct_diag_'.bin2hex(random_bytes(8)); $a=$prefix.'_p';$b=$prefix.'_c';$created=[];
    $ready=false;
    try {
        $ready=$check('CREATE InnoDB',function()use($pdo,$a,&$created){$pdo->exec("CREATE TABLE `$a` (id INT PRIMARY KEY, label VARCHAR(190) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");$created[]=$a;return true;});
        if($ready){
            $check('ALTER und INDEX',function()use($pdo,$a){$pdo->exec("ALTER TABLE `$a` ADD COLUMN extra INT NULL, ADD INDEX ix_label(label)");return true;});
            $fk=$check('CREATE und REFERENCES',function()use($pdo,$a,$b,&$created){$pdo->exec("CREATE TABLE `$b` (id INT PRIMARY KEY, parent_id INT NOT NULL, FOREIGN KEY(parent_id) REFERENCES `$a`(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");$created[]=$b;return true;});
            $insert=$check('INSERT SELECT UTF-8 und Parameterbindung',function()use($pdo,$a){$value="Ä😀 ' OR 1=1 --";$s=$pdo->prepare("INSERT INTO `$a` (id,label) VALUES (?,?)");$s->execute([1,$value]);$s=$pdo->prepare("SELECT label FROM `$a` WHERE id=?");$s->execute([1]);return $s->fetchColumn()===$value;});
            if($insert){
                $check('UPDATE',function()use($pdo,$a){$s=$pdo->prepare("UPDATE `$a` SET label=? WHERE id=?");$s->execute(['neu',1]);return $pdo->query("SELECT label FROM `$a` WHERE id=1")->fetchColumn()==='neu';});
                if($fk){$check('Fremdschluessel lehnt ungueltigen Elternwert ab',function()use($pdo,$b){try{$pdo->exec("INSERT INTO `$b` VALUES (1,999)");return false;}catch(PDOException $e){return $e->getCode()==='23000';}});}
                $check('Transaktion Rollback',function()use($pdo,$a){$pdo->beginTransaction();try{$pdo->exec("INSERT INTO `$a` (id,label) VALUES (2,'rollback')");}finally{$pdo->rollBack();}return (int)$pdo->query("SELECT COUNT(*) FROM `$a` WHERE id=2")->fetchColumn()===0;});
                $check('Transaktion Commit',function()use($pdo,$a){$pdo->beginTransaction();try{$pdo->exec("INSERT INTO `$a` (id,label) VALUES (3,'commit')");$pdo->commit();}finally{if($pdo->inTransaction())$pdo->rollBack();}return (int)$pdo->query("SELECT COUNT(*) FROM `$a` WHERE id=3")->fetchColumn()===1;});
                $check('DELETE',function()use($pdo,$a){$pdo->exec("DELETE FROM `$a` WHERE id=1");return (int)$pdo->query("SELECT COUNT(*) FROM `$a` WHERE id=1")->fetchColumn()===0;});
            }else{$skip('UPDATE / Fremdschluessel / Transaktionen / DELETE');}
        }else{$skip('ALTER / INDEX / REFERENCES / CRUD / Transaktionen');}
    } finally {
        foreach(array_reverse($created) as $table){$check('DROP Testtabelle',function()use($pdo,$table){$pdo->exec("DROP TABLE `$table`");return true;});}
    }
    $report['summary']=array_count_values(array_column($report['tests'],'status'));
    return $report;
}
