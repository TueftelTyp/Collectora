<?php
declare(strict_types=1);
require_once __DIR__.'/tmdb-title.php';
/** Import Koillection XPath definitions. Never execute expressions as PHP or regex. */
function ct_import_scraper(array $data): array {
    ct_fail(!ct_string($data['name']??null,100,true),'Scraper-Name fehlt.');
    if(isset($data['fields'],$data['url'])){$data['id']=(int)floor(microtime(true)*1000);$checked=ct_validate_providers(['custom'=>[$data]],[]);$result=$checked['custom'][0];$result['titleSearch']=ct_tmdb_title_capable($result);return $result;}
    $pattern=$data['urlPattern']??'';ct_fail(!is_string($pattern)||strlen($pattern)>2000,'URL-Muster ungültig.');
    // Koillection exports escaped dots and colons in its URL pattern.
    $url=str_replace(['\\.','\\:','\\/'],['.',':','/'],$pattern);$url=ltrim($url,'^');$url=rtrim($url,'$');
    ct_fail(!preg_match('~^https://[a-z0-9.-]+/[-a-z0-9/_]*$~iD',$url),'URL-Muster benötigt einen eindeutigen HTTPS-Präfix ohne reguläre Ausdrücke.');
    $strip=function($v){ct_fail(!is_string($v)||strlen($v)>502,'XPath ungültig.');return str_starts_with($v,'#')&&str_ends_with($v,'#')?substr($v,1,-1):$v;};
    $d=['id'=>(int)floor(microtime(true)*1000),'name'=>$data['name'],'url'=>$url,'urlOnly'=>true,'fields'=>['name'=>$strip($data['namePath']??'')],'fieldTypes'=>[]];
    if(!empty($data['imagePath']))$d['fields']['cover']=$strip($data['imagePath']);
    $map=['jahr'=>'year','year'=>'year','laufzeit'=>'runtime','runtime'=>'runtime','bewertung'=>'rating','rating'=>'rating','genre'=>'genre','regisseur'=>'director','director'=>'director','schauspieler'=>'cast','cast'=>'cast','originaltitel'=>'original','original title'=>'original','handlung'=>'description','description'=>'description','tagline'=>'tagline','autor'=>'author','author'=>'author','verlag'=>'publisher','publisher'=>'publisher','backdrop'=>'backdrop','hintergrund'=>'backdrop'];
    $paths=$data['dataPaths']??[];ct_fail(!is_array($paths)||count($paths)>18,'Zu viele Metadatenfelder.');
    usort($paths,fn($a,$b)=>($a['position']??0)<=>($b['position']??0));
    foreach($paths as $f){ct_fail(!is_array($f)||!ct_string($f['name']??null,100,true),'Feldname fehlt.');$key=$map[mb_strtolower(trim($f['name']))]??null;ct_fail($key===null,'Unbekannte Feldzuordnung: '.$f['name'].'. Bitte vor Import einen unterstützten Feldnamen verwenden.');ct_fail(isset($d['fields'][$key]),'Doppelte Feldzuordnung: '.$key);ct_fail(!in_array($f['type']??'text',['text','list'],true),'Nur Text und Liste werden unterstützt.');$d['fields'][$key]=$strip($f['path']??'');$d['fieldTypes'][$key]=$f['type']??'text';}
    $checked=ct_validate_providers(['custom'=>[$d]],[]);$result=$checked['custom'][0];$result['titleSearch']=ct_tmdb_title_capable($result);return $result;
}
function ct_fetch(string $url,array $headers=[],array $extraHosts=[],int $redirects=0): string {
    ct_fail(!filter_var($url,FILTER_VALIDATE_URL)||str_contains($url,chr(92))||preg_match('/[[:cntrl:]]/',$url),'URL ungültig.');
    $parts=parse_url($url);$host=strtolower($parts['host']??'');$allowed=array_merge(['openlibrary.org','www.googleapis.com','api.themoviedb.org','api.discogs.com','api.rawg.io'],$extraHosts);
    if(($parts['scheme']??'')!=='https'||isset($parts['user'])||isset($parts['pass'])||($parts['port']??443)!==443||!in_array($host,$extraHosts?:$allowed,true))throw new RuntimeException('Quelle nicht erlaubt.');
    $ip=gethostbyname($host);if(!filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4|FILTER_FLAG_GLOBAL_RANGE))throw new RuntimeException('Provider-DNS ungültig.');
    foreach($headers as $h)ct_fail(!is_string($h)||str_contains($h,"\r")||str_contains($h,"\n"),'Ungültiger Provider-Header.');
    if(!function_exists('curl_init'))throw new RuntimeException('cURL fehlt.');$ch=curl_init($url);$body='';$location='';
    curl_setopt_array($ch,[CURLOPT_HEADERFUNCTION=>function($ch,$line)use(&$location){if(stripos($line,'Location:')===0)$location=trim(substr($line,9));return strlen($line);},CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_RETURNTRANSFER=>false,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_PROXY=>'',CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,CURLOPT_USERAGENT=>'Collectora/1.0.0 (self-hosted collection manager)',CURLOPT_HTTPHEADER=>$headers,CURLOPT_RESOLVE=>[$host.':443:'.$ip],CURLOPT_WRITEFUNCTION=>function($c,$chunk)use(&$body){if(strlen($body)+strlen($chunk)>2000000)return 0;$body.=$chunk;return strlen($chunk);}]);
    $ok=curl_exec($ch);$status=curl_getinfo($ch,CURLINFO_RESPONSE_CODE);curl_close($ch);if(in_array($status,[301,302,303,307,308],true)&&$redirects>0&&$location!==''){
        $location=ct_tmdb_redirect_url($location,$host);
        return ct_fetch($location,$headers,array_merge($extraHosts,[(string)parse_url($location,PHP_URL_HOST)]),$redirects-1);
    }if($status===429)throw new RuntimeException('Anfragelimit erreicht (HTTP 429). Bitte später erneut versuchen.'.($host==='www.googleapis.com'?' Google Books-Kontingent und API-Schlüssel prüfen.':''));if(!$ok||$status!==200)throw new RuntimeException('Provider nicht erreichbar oder Zugang abgewiesen (HTTP '.(int)$status.').');return $body;
}
function ct_fetch_json(string $url,array $headers=[]): array {return json_decode(ct_fetch($url,$headers),true,64,JSON_THROW_ON_ERROR);}
function ct_provider_settings(PDO $db): array {$v=ct_query($db,"SELECT payload FROM ct_options WHERE name='providers'")->fetchColumn();return $v?json_decode($v,true,64,JSON_THROW_ON_ERROR):['tmdb'=>'','discogs'=>'','rawg'=>'','custom'=>[]];}
function ct_provider_catalog(array $config): array {$list=[];foreach([[1,'TMDB','tmdb'],[2,'Open Library',''],[3,'Discogs','discogs'],[4,'Google Books',''],[5,'RAWG','rawg']] as [$id,$name,$key])$list[]=['id'=>$id,'name'=>$name,'type'=>'REST / JSON','active'=>$key===''||!empty($config[$key])];foreach($config['custom']??[] as $c)$list[]=['id'=>$c['id'],'name'=>$c['name'],'type'=>'XPath','active'=>true,'urlOnly'=>!empty($c['urlOnly'])&&!ct_tmdb_title_capable($c),'titleSearch'=>ct_tmdb_title_capable($c),'urlPrefix'=>!empty($c['urlOnly'])?$c['url']:''];return $list;}
function ct_validate_providers(array $next,array $current): array {
    foreach(['tmdb','discogs','rawg','google'] as $key){$value=$next[$key]??'';ct_fail(!is_string($value)||($value!==''&&!preg_match('/^[A-Za-z0-9._-]{8,4096}$/D',$value)),'Provider-Schlüssel ungültig.');if(!empty($next['clear_'.$key]))$current[$key]='';elseif($value!=='')$current[$key]=$value;}
    if(isset($next['custom'])){
        ct_fail(!is_array($next['custom'])||count($next['custom'])>20,'Maximal 20 eigene Scraper.');$ids=[];$names=['TMDB','Discogs','RAWG','Open Library','Google Books'];
        foreach($next['custom'] as &$d){ct_fail(!is_array($d)||!is_int($d['id']??null)||$d['id']<100||$d['id']>9007199254740991||isset($ids[$d['id']])||!ct_string($d['name']??null,100,true)||in_array($d['name'],$names,true),'Scraper-ID/Name ungültig.');$ids[$d['id']]=true;$names[]=$d['name'];
            ct_fail(!ct_string($d['url']??null,2000,true)||(!str_contains($d['url'],'{query}')&&empty($d['urlOnly'])),'Such-URL muss {query} enthalten.');$p=parse_url(str_replace('{query}','test',$d['url']));ct_fail(($p['scheme']??'')!=='https'||isset($p['user'])||isset($p['pass'])||($p['port']??443)!==443||!preg_match('/^[a-z0-9.-]+\.[a-z]{2,63}$/Di',$p['host']??''),'HTTPS-Domain ohne Zugangsdaten erforderlich.');$d['host']=strtolower($p['host']);
            ct_fail(!is_array($d['fields']??null)||count($d['fields'])>20||empty($d['fields']['name']),'Titel-XPath erforderlich.');foreach($d['fields'] as $key=>$expression)ct_fail(!in_array($key,['name','year','description','cover','backdrop','author','director','artist','genre','code','edition','publisher','platform','runtime','rating','cast','original','tagline'],true)||!ct_string($expression,500,true),'XPath-Feld ungültig.');
            ct_fail(isset($d['urlOnly'])&&!is_bool($d['urlOnly']),'URL-Modus ungültig.');
            ct_fail(isset($d['fieldTypes'])&&!is_array($d['fieldTypes']),'Feldtypen ungültig.');
            foreach($d['fieldTypes']??[] as $key=>$type)ct_fail(!isset($d['fields'][$key])||!in_array($type,['text','list'],true),'Feldtyp ungültig.');
            $before=libxml_use_internal_errors(true);try{$dom=new DOMDocument();$dom->loadXML('<root/>',LIBXML_NONET);$xp=new DOMXPath($dom);foreach($d['fields'] as $expression)ct_fail($xp->query($expression)===false,'Ungültiger XPath-Ausdruck.');}finally{libxml_clear_errors();libxml_use_internal_errors($before);}
        }unset($d);$current['custom']=$next['custom'];
    }return $current;
}
function ct_provider_request(array $in,array $config): array {
    $q=trim((string)($in['q']??''));ct_fail($q===''||strlen($q)>300,'Suchbegriff fehlt/zu lang.');$p=$in['provider']??'Open Library';$mode=$in['mode']??'search';$headers=[];
    if($p==='TMDB'){
        ct_fail(empty($config['tmdb']),'TMDB API Read Access Token in Scraper-Einstellungen hinterlegen.');$headers=['Authorization: Bearer '.$config['tmdb']];$lang=($in['lang']??'de')==='en'?'en-US':'de-DE';
        if($mode==='url'){ct_fail(!preg_match('~^https://(?:www\.)?themoviedb\.org/(movie|tv)/(\d+)(?:-[^/?#]*)?(?:\?[^#]*)?$~D',$q,$m),'TMDB-Film-/Serien-URL erwartet.');$url='https://api.themoviedb.org/3/'.$m[1].'/'.$m[2].'?append_to_response=credits&language='.$lang;return compact('url','headers')+['provider'=>$p,'detail'=>$m[1]];}
        ct_fail($mode==='barcode','TMDB bietet keine Barcode-Suche. Bitte Titel verwenden.');$url='https://api.themoviedb.org/3/search/multi?include_adult=false&language='.$lang.'&query='.rawurlencode($q);
    }elseif($p==='Discogs'){
        ct_fail(empty($config['discogs']),'Discogs Personal Access Token hinterlegen.');$headers=['Authorization: Discogs token='.$config['discogs']];
        if($mode==='url'){ct_fail(!preg_match('~^https://(?:www\.)?discogs\.com/(?:[a-z]{2}/)?release/(\d+)(?:-[^?#]*)?$~D',$q,$m),'Discogs-Release-URL erwartet.');$url='https://api.discogs.com/releases/'.$m[1];return compact('url','headers')+['provider'=>$p,'detail'=>'release'];}
        $url='https://api.discogs.com/database/search?type=release&per_page=10&'.($mode==='barcode'?'barcode=':'q=').rawurlencode($q);
    }elseif($p==='RAWG'){
        ct_fail(empty($config['rawg']),'RAWG API-Key hinterlegen.');ct_fail($mode==='barcode','RAWG bietet keine Barcode-Suche.');
        if($mode==='url'){ct_fail(!preg_match('~^https://rawg\.io/games/([a-z0-9-]+)$~D',$q,$m),'RAWG-Spiel-URL erwartet.');$url='https://api.rawg.io/api/games/'.$m[1].'?key='.rawurlencode($config['rawg']);return compact('url','headers')+['provider'=>$p,'detail'=>'game'];}
        $url='https://api.rawg.io/api/games?page_size=10&key='.rawurlencode($config['rawg']).'&search='.rawurlencode($q);
    }elseif($p==='Google Books'){$url='https://www.googleapis.com/books/v1/volumes?maxResults=10&q='.rawurlencode(($mode==='barcode'?'isbn:':'').$q);if(!empty($config['google']))$headers[]='X-Goog-Api-Key: '.$config['google'];ct_fail($mode==='url','Für Google Books Titel oder ISBN eingeben.');
    }elseif($p==='Open Library'){
        if($mode==='url'){ct_fail(!preg_match('~^https://openlibrary\.org/(books|works)/([A-Za-z0-9]+)(?:/[^?#]*)?$~D',$q,$m),'Open-Library-Buch-/Werk-URL erwartet.');$url='https://openlibrary.org/'.$m[1].'/'.$m[2].'.json';return compact('url','headers')+['provider'=>$p,'detail'=>$m[1],'source'=>$q];}
        $url='https://openlibrary.org/search.json?limit=10&'.($mode==='barcode'?'isbn=':'q=').rawurlencode($q);
    }else throw new RuntimeException('Unbekannter Provider.');
    return compact('url','headers')+['provider'=>$p];
}
function ct_provider_results(array $request,array $data): array {
    $p=$request['provider'];$detail=$request['detail']??false;
    if($p==='TMDB'){$rows=$detail?[$data]:($data['results']??[]);$out=[];foreach($rows as $x){$kind=$detail?:($x['media_type']??'movie');if(!in_array($kind,['movie','tv'],true))continue;$directors=array_filter($x['credits']['crew']??[],fn($c)=>($c['job']??'')==='Director');$out[]=['name'=>$x['title']??$x['name']??'','original'=>$x['original_title']??$x['original_name']??'','year'=>substr($x['release_date']??$x['first_air_date']??'',0,4),'description'=>$x['overview']??'','cover'=>!empty($x['poster_path'])?'https://image.tmdb.org/t/p/w500'.$x['poster_path']:'','backdrop'=>!empty($x['backdrop_path'])?'https://image.tmdb.org/t/p/w1280'.$x['backdrop_path']:'','director'=>implode(', ',array_column($directors,'name')),'cast'=>implode(', ',array_column(array_slice($x['credits']['cast']??[],0,12),'name')),'runtime'=>(string)($x['runtime']??''),'genre'=>implode(', ',array_column($x['genres']??[],'name')),'source'=>'https://www.themoviedb.org/'.$kind.'/'.(int)$x['id']];}return array_slice($out,0,10);}
    if($p==='Discogs')return array_map(fn($x)=>['name'=>$x['title']??'','year'=>(string)($x['year']??''),'artist'=>implode(', ',array_column($x['artists']??[],'name')),'label'=>isset($x['labels'])?implode(', ',array_column($x['labels'],'name')):implode(', ',$x['label']??[]),'genre'=>implode(', ',$x['genres']??$x['genre']??[]),'tracks'=>implode('\n',array_column($x['tracklist']??[],'title')),'description'=>$x['notes']??'','cover'=>$x['images'][0]['uri']??$x['cover_image']??$x['thumb']??'','source'=>'https://www.discogs.com/release/'.(int)$x['id']],$detail?[$data]:($data['results']??[]));
    if($p==='RAWG')return array_map(fn($x)=>['name'=>$x['name']??'','year'=>substr($x['released']??'',0,4),'description'=>$x['description_raw']??strip_tags($x['description']??''),'cover'=>$x['background_image']??'','platform'=>implode(', ',array_map(fn($v)=>$v['platform']['name']??'',$x['platforms']??[])),'publisher'=>implode(', ',array_column($x['publishers']??[],'name')),'developer'=>implode(', ',array_column($x['developers']??[],'name')),'genre'=>implode(', ',array_column($x['genres']??[],'name')),'source'=>'https://rawg.io/games/'.rawurlencode($x['slug']??(string)$x['id'])],$detail?[$data]:($data['results']??[]));
    if($p==='Google Books')return array_map(fn($x)=>['name'=>$x['volumeInfo']['title']??'','year'=>substr($x['volumeInfo']['publishedDate']??'',0,4),'author'=>implode(', ',$x['volumeInfo']['authors']??[]),'description'=>$x['volumeInfo']['description']??'','cover'=>str_replace('http:','https:',$x['volumeInfo']['imageLinks']['thumbnail']??''),'source'=>'https://books.google.com/books?id='.rawurlencode($x['id']??'')],$data['items']??[]);
    if($detail)return [['name'=>$data['title']??'','description'=>is_array($data['description']??null)?$data['description']['value']:($data['description']??''),'cover'=>isset($data['covers'][0])?'https://covers.openlibrary.org/b/id/'.(int)$data['covers'][0].'-L.jpg':'','source'=>$request['source']??'']];
    return array_map(fn($x)=>['name'=>$x['title']??'','year'=>(string)($x['first_publish_year']??''),'author'=>implode(', ',$x['author_name']??[]),'code'=>$x['isbn'][0]??'','cover'=>isset($x['cover_i'])?'https://covers.openlibrary.org/b/id/'.(int)$x['cover_i'].'-L.jpg':'','source'=>'https://openlibrary.org'.($x['key']??'')],$data['docs']??[]);
}
function ct_xpath_result(string $html,array $definition,string $url): array {
    // Correct only the original Koillection defaults. Preserve user-defined selectors.
    if (ct_tmdb_title_capable($definition)) {
        $scorePath = $definition['fields']['rating'] ?? '';
        $percent = in_array($scorePath, [
            "//div[contains(@class,'user_score')]//text()",
            "//div[contains(@class,'user_score')]/@data-percent",
            "(//div[contains(@class,'user_score')]/@data-percent)[1]"
        ],true);
        if ($percent) {
            $definition['fields']['rating']="(//div[contains(@class,'user_score') and @data-percent]/@data-percent)[1]";
        }
    if (($definition['fields']['director'] ?? null) === "//ol[contains(@class,'people')]//p//a/text()") {
        $definition['fields']['director'] = "//ol[contains(@class,'people')]/li[p[contains(@class,'character')][contains(concat(',',translate(normalize-space(.),' ',''),','),',Director,') or contains(concat(',',translate(normalize-space(.),' ',''),','),',Regie,') or contains(concat(',',translate(normalize-space(.),' ',''),','),',Regisseur,') or contains(concat(',',translate(normalize-space(.),' ',''),','),',Regisseurin,')]] /p/a[starts-with(@href,'/person/')]/text()";
    }
    if (($definition['fields']['cast'] ?? null) === "//ol[contains(@class,'people scroller')]//p//a/text()") {
        $definition['fields']['cast'] = "//ol[contains(@class,'people') and contains(@class,'scroller')]/li/p/a[starts-with(@href,'/person/')]/text()";
    }
    }
    if(!class_exists('DOMDocument'))throw new RuntimeException('DOM/XML-Erweiterung fehlt.');$before=libxml_use_internal_errors(true);try{$dom=new DOMDocument();$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);$xpath=new DOMXPath($dom);$row=['source'=>$url];foreach($definition['fields'] as $name=>$expression){$nodes=$xpath->query($expression);ct_fail($nodes===false,'XPath ungültig: '.$name);$values=[];foreach($nodes as $node){$v=trim($node->textContent);if($v!=='')$values[]=$v;}$value=implode(($definition['fieldTypes'][$name]??'text')==='list'?', ':' ',array_unique($values));if(in_array($name,['cover','backdrop'],true)&&$value!==''){if(str_starts_with($value,'//'))$value='https:'.$value;elseif(str_starts_with($value,'/'))$value='https://'.$definition['host'].$value;ct_fail(!ct_url($value,true),'XPath-Bildadresse ungültig.');}$row[$name]=mb_substr($value,0,60000);}if (!empty($percent)) {
            $score = rtrim(trim($row['rating']), '%');
            $row['rating'] = is_numeric($score) && $score >= 0 && $score <= 100
                ? (string)round((float)$score / 10, 1) : '';
        }
        ct_fail(empty($row['name']),'XPath lieferte keinen Titel.');return [$row];}finally{libxml_clear_errors();libxml_use_internal_errors($before);}
}
/** Only resolve Open Library record IDs, never a URL supplied by the response. */
function ct_open_detail(array $request, callable $fetch): array {
    $seen = [];
    for ($hop = 0; $hop <= 3; $hop++) {
        $url = $request['url'];
        ct_fail(isset($seen[$url]), 'Open Library: zyklischer Verweis.');
        $seen[$url] = true;
        $data = $fetch($url);
        if (!isset($data['location'])) {
            ct_fail(!is_string($data['title'] ?? null) || trim($data['title']) === '',
                'Open Library lieferte keinen Titel.');
            return ct_provider_results($request, $data);
        }
        $target = $data['location'];
        ct_fail(!is_string($target) || !preg_match('~^/(works/OL[0-9]{1,16}W|books/OL[0-9]{1,16}M)$~D', $target),
            'Open Library: ungültige Ziel-ID.');
        $request['source'] = 'https://openlibrary.org'.$target;
        $request['url'] = $request['source'].'.json';
    }
    throw new RuntimeException('Open Library: zu viele Verweise.');
}
function ct_scrape(array $in,array $config=[]): array {
    foreach($config['custom']??[] as $definition)if(($in['provider']??'')===$definition['name']){$q=trim((string)($in['q']??''));ct_fail($q===''||strlen($q)>2000,'Suchbegriff/URL ungültig.');if(ct_tmdb_title_capable($definition)&&($in['mode']??'search')==='search')return ct_tmdb_title_search($q,$definition,(string)($in['lang']??'de'));ct_fail(!empty($definition['urlOnly'])&&($in['mode']??'')!=='url','Dieser Scraper benötigt eine vollständige Quell-URL.');$url=($in['mode']??'')==='url'?$q:str_replace('{query}',rawurlencode($q),$definition['url']);ct_fail(!empty($definition['urlOnly'])&&!str_starts_with($url,$definition['url']),'Quell-URL passt nicht zum importierten URL-Präfix.');return ct_xpath_result(ct_fetch($url,[],[$definition['host']],ct_tmdb_title_capable($definition)?3:0),$definition,$url);}
    $request=ct_provider_request($in,$config);if ($request['provider']==='Open Library' && isset($request['detail'])) {
        return ct_open_detail($request,'ct_fetch_json');
    }
    return ct_provider_results($request,ct_fetch_json($request['url'],$request['headers']));
}
