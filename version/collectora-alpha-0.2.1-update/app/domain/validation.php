<?php
declare(strict_types=1);
function ct_fail(bool $bad,string $message): void {if($bad)throw new RuntimeException($message,422);}
function ct_index(array $rows,string $label): array {
    $out=[];ct_fail(count($rows)>20000,$label.': maximal 20000 Einträge.');
    foreach($rows as $r){ct_fail(!is_array($r)||!is_int($r['id']??null)||$r['id']<1||$r['id']>9007199254740991,$label.': ungültige ID.');ct_fail(isset($out[$r['id']]),$label.': doppelte ID.');$out[$r['id']]=$r;}return $out;
}
function ct_string(mixed $v,int $max,bool $required=false): bool {return is_string($v)&&strlen($v)<=$max&&(!$required||trim($v)!=='');}
function ct_url(mixed $url,bool $image=false): bool {
    if($url===''||$url===null)return true;if(!is_string($url))return false;
    if($image&&strlen($url)<=2000000&&preg_match('~^data:image/(png|jpeg|webp|gif);base64,[A-Za-z0-9+/=]+$~D',$url))return true;
    if(strlen($url)>2000||!filter_var($url,FILTER_VALIDATE_URL))return false;
    $p=parse_url($url);return in_array($p['scheme']??'',['http','https'],true)&&!isset($p['user'])&&!isset($p['pass']);
}
function ct_walk(mixed $v,int $depth=0): void {
    ct_fail($depth>24,'Daten zu tief verschachtelt.');
    if(is_array($v))foreach($v as $k=>$x){ct_fail(in_array((string)$k,['__proto__','prototype','constructor'],true),'Ungültiger Schlüssel.');ct_walk($x,$depth+1);}
    elseif(is_string($v))ct_fail(strlen($v)>2000000,'Text/Bild zu groß.');
}
function ct_geometry(mixed $v): void {
    if($v===null)return;ct_fail(!is_array($v),'Coverformat ungültig.');
    ct_fail(!in_array($v['mode']??'', ['auto','fixed'],true)||!in_array($v['fit']??'',['contain','cover'],true),'Coverformat ungültig.');
    $w=$v['width']??0;$h=$v['height']??0;ct_fail(!is_numeric($w)||!is_numeric($h)||$w<.1||$h<.1||$w>100||$h>100||$w/$h<.1||$w/$h>10,'Coververhältnis ungültig.');
}
function ct_validate(array $s,array $old,array $user,array $roles,bool $restore=false): array {
    ct_walk($s);
    ct_fail(!is_array($s['settings']??null),'Einstellungen ungültig.');
    foreach(['cats','items','types','loans','scrapers','templates','users','roles'] as $k)ct_fail(!isset($s[$k])||!is_array($s[$k])||!array_is_list($s[$k]),'Ungültige Liste: '.$k);
    ct_fail(!in_array($s['lang']??'',['de','en'],true),'Sprache ungültig.');
    ct_fail(!in_array($s['skin5']??'',['midnight','cloud','ocean','emerald','amoled','sunset'],true),'Theme ungültig.');
    $cats=ct_index($s['cats'],'Sammlungen');$items=ct_index($s['items'],'Objekte');$types=ct_index($s['types'],'Typen');$loans=ct_index($s['loans'],'Ausleihen');
    foreach($cats as $id=>$c){
        ct_fail(!ct_string($c['name']??null,190,true),'Sammlungsname ungültig.');
        ct_fail(!isset($types[$c['type']??$id]),'Sammlungstyp fehlt.');
        ct_fail(!ct_url($c['image']??'',true),'Sammlungsbild ungültig.');
        ct_fail(!preg_match('/^#[a-fA-F0-9]{6}$/D',$c['color']??'#9871eb'),'Farbe ungültig.');
        $seen=[$id=>true];$parent=$c['parent']??0;
        while($parent){ct_fail(!is_int($parent)||!isset($cats[$parent])||isset($seen[$parent]),'Hierarchie enthält Kreis oder fehlende Eltern.');$seen[$parent]=true;$parent=$cats[$parent]['parent']??0;}
        ct_geometry($c['coverDisplay87']??null);
    }
    $standard=['year','code','edition','price','value','quantity','condition','location','purchaseDate','note','description','cover','backdrop'];
    $reserved=array_merge($standard,['id','cat','name','wish','favorite','protect','history','createdAt','updatedAt','metadataArchive']);$typeNames=[];
    foreach($types as $t){
        ct_fail(!ct_string($t['name']??null,160,true)||!is_array($t['fields']??null),'Typ ungültig.');
        ct_fail(isset($t['hiddenStandard'])&&(!is_array($t['hiddenStandard'])||array_diff($t['hiddenStandard'],$standard)),'Standardfelder ungültig.');
        $tn=mb_strtolower(trim($t['name']));ct_fail(isset($typeNames[$tn]),'Doppelter Typname.');$typeNames[$tn]=true;
        ct_fail(!ct_url($t['image']??'',true),'Typbild ungültig.');ct_geometry($t['coverDisplay87']??null);
        $keys=[];foreach($t['fields'] as $f){
            ct_fail(!is_array($f)||!preg_match('/^[a-zA-Z][a-zA-Z0-9_]{0,80}$/D',$f['key']??'')||in_array($f['key'],$reserved,true)||isset($keys[$f['key']]),'Feldschlüssel ungültig oder doppelt.');$keys[$f['key']]=true;
            ct_fail(!ct_string($f['de']??null,160,true)||!in_array($f['type']??'',['text','textarea','number','integer','date','checkbox','select','multi','url','image','currency','rating','barcode','color'],true),'Felddefinition ungültig.');
            if(in_array($f['type'],['select','multi'],true)){ct_fail(!is_array($f['options']??null)||count($f['options'])>500,'Feldoptionen ungültig.');foreach($f['options'] as $o)ct_fail(!ct_string($o,500,true),'Auswahloption ungültig.');}
        }
    }
    $oldItems=ct_index($old['items'],'Objekte');$oldCats=ct_index($old['cats'],'Sammlungen');$oldTypes=ct_index($old['types'],'Typen');
    foreach($items as $id=>&$i){
        ct_fail(!ct_string($i['name']??null,255,true)||!is_int($i['cat']??null)||!isset($cats[$i['cat']]),'Objekttitel oder Sammlung ungültig.');
        foreach(['price','value'] as $n)if(isset($i[$n])&&$i[$n]!=='')ct_fail(!is_numeric($i[$n])||!is_finite((float)$i[$n])||$i[$n]<0,'Preis/Wert ungültig.');
        if(isset($i['quantity']))ct_fail(!is_numeric($i['quantity'])||$i['quantity']<1||floor((float)$i['quantity'])!=$i['quantity'],'Anzahl ungültig.');
        foreach(['cover','backdrop'] as $n)ct_fail(!ct_url($i[$n]??'',true),'Bildadresse ungültig.');ct_geometry($i['coverDisplay87']??null);
        $type=$types[$cats[$i['cat']]['type']??$i['cat']];$before=$oldItems[$id]??null;
        // Preserve archived and no-longer-applicable metadata on ordinary edits/type migrations.
        if($before&&!$restore){$oc=$oldCats[$before['cat']]??null;$ot=$oldTypes[$oc['type']??$before['cat']]??null;
            if(isset($before['metadataArchive']))$i['metadataArchive']=$before['metadataArchive'];
            if(($ot['id']??null)!==$type['id']){$i['metadataArchive']=$before['metadataArchive']??[];$values=[];foreach($ot['fields']??[] as $f)if(array_key_exists($f['key'],$before))$values[$f['key']]=$before[$f['key']];$i['metadataArchive'][]=['type'=>$ot['id']??null,'at'=>gmdate('c'),'values'=>$values];}
            foreach($ot['fields']??[] as $f)if(array_key_exists($f['key'],$before)&&(!array_key_exists($f['key'],$i)||!empty($f['archived'])))$i[$f['key']]=$before[$f['key']];
        }
        foreach($type['fields'] as $f){
            if(!empty($f['archived']))continue;$key=$f['key'];$v=$i[$key]??null;
            // Legacy rows remain editable without silently inventing required metadata.
            if($before&&($before[$key]??null)===$v)continue;
            ct_fail(!empty($f['required'])&&($v===null||$v===''||$v===[]),'Pflichtfeld fehlt: '.$f['de']);if($v===null||$v==='')continue;
            $bad=match($f['type']){
                'number','currency'=>!is_numeric($v)||!is_finite((float)$v),
                'integer'=>!is_numeric($v)||floor((float)$v)!=$v,
                'rating'=>!is_numeric($v)||$v<0||$v>10,
                'checkbox'=>!is_bool($v),
                'select'=>!in_array($v,$f['options'],true),
                'multi'=>!is_array($v)||count(array_diff($v,$f['options']))>0,
                'url','image'=>!ct_url($v,$f['type']==='image'),
                'date'=>!is_string($v)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$v)||date('Y-m-d',strtotime($v)?:0)!==$v,
                'color'=>!is_string($v)||!preg_match('/^#[a-fA-F0-9]{6}$/D',$v),
                default=>!ct_string($v,60000),
            };ct_fail($bad,'Ungültiger Wert: '.$f['de']);
        }
        if(!$restore){$i['createdAt']=$before['createdAt']??gmdate('c');if($before!==$i){$i['updatedAt']=gmdate('c');$history=$before['history']??[];$history[]=gmdate('c').' · '.($before?'Bearbeitet / Edited':'Erstellt / Created');$i['history']=array_slice($history,-200);}}
    }unset($i);
    foreach($oldTypes as $id=>$t)if(isset($types[$id]))foreach($t['fields'] as $f){$new=array_column($types[$id]['fields'],null,'key')[$f['key']]??null;foreach($oldItems as $i)if(($oldCats[$i['cat']]['type']??$i['cat'])===$id&&array_key_exists($f['key'],$i)&&$i[$f['key']]!=='')ct_fail(!$restore&&(!$new||$new['type']!==$f['type']),'Verwendete Felder archivieren; Typ nicht destruktiv ändern.');}
    $active=[];foreach($loans as $l){
        ct_fail(!is_int($l['item']??null)||!ct_string($l['person']??null,190,true),'Ausleihe ungültig.');
        foreach(['start','due','returned'] as $k)if(!empty($l[$k]))ct_fail(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$l[$k])||date('Y-m-d',strtotime($l[$k])?:0)!==$l[$k],'Datum ungültig.');
        ct_fail(empty($l['start'])||(!empty($l['due'])&&$l['due']<$l['start'])||(!empty($l['returned'])&&$l['returned']<$l['start']),'Ausleihzeitraum ungültig.');
        if(empty($l['returned'])){ct_fail(!isset($items[$l['item']])||!empty($items[$l['item']]['wish'])||isset($active[$l['item']]),'Aktive Ausleihe ungültig oder doppelt.');$active[$l['item']]=true;}
    }
    foreach($old['loans'] as $l)if(empty($l['returned']))ct_fail(!$restore&&!isset($items[$l['item']]),'Zuerst zurückgeben.');
    foreach(['cats','items','types'] as $bucket){$a=ct_index($old[$bucket],$bucket);$b=ct_index($s[$bucket],$bucket);if(array_diff_key($b,$a))ct_right($user,'create',$roles);if(array_diff_key($a,$b))ct_right($user,'delete',$roles);foreach($b as $id=>$row)if(isset($a[$id])&&$row!==$a[$id]){ct_right($user,'edit',$roles);break;}}
    if($s['loans']!==$old['loans'])ct_right($user,'loan',$roles);
    foreach(['scrapers','settings','coverFormats87'] as $key)if(($s[$key]??null)!==($old[$key]??null))ct_right($user,'settings',$roles);
    ct_index($s['scrapers'],'Scraper');ct_index($s['templates'],'Vorlagen');
    foreach($s['coverFormats87']??[] as $v)ct_geometry($v['config']??null);
    $s['items']=array_values($items);$s['users']=[];$s['roles']=$roles;$s['enriched8']=true;
    ct_fail(strlen(ct_json($s))>8*1024*1024,'Alpha-Grenze: maximal 8 MiB Sammlungsdaten pro Benutzer. Große Bilder als HTTPS-Links speichern.');
    return $s;
}
