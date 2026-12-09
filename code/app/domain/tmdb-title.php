<?php
declare(strict_types=1);
function ct_tmdb_redirect_url(string $location,string $host): string {
    if(str_starts_with($location,'/')&&!str_starts_with($location,'//'))$location='https://'.$host.$location;
    $next=parse_url($location);$nextHost=strtolower($next['host']??'');$aliases=['www.themoviedb.org','themoviedb.org'];$same=$nextHost===$host||(in_array($host,$aliases,true)&&in_array($nextHost,$aliases,true));ct_fail(($next['scheme']??'')!=='https'||!$same||isset($next['user'])||isset($next['pass'])||($next['port']??443)!==443||!str_starts_with($next['path']??'','/movie/'),'Unsichere TMDb-Weiterleitung abgewiesen.');return $location;
}
function ct_tmdb_title_capable(array $definition): bool {
    $p=parse_url($definition['url']??'');
    return ($p['scheme']??'')==='https'&&in_array(strtolower($p['host']??''),['www.themoviedb.org','themoviedb.org'],true)&&($p['path']??'')==='/movie/';
}
function ct_tmdb_search_results(string $html,array $definition): array {
    $before=libxml_use_internal_errors(true);
    try{$dom=new DOMDocument();$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);$xp=new DOMXPath($dom);$found=[];
        foreach($xp->query('//a[@href]') as $a){$href=$a->getAttribute('href');if(!preg_match('~^(?:https://(?:www\.)?themoviedb\.org)?/movie/(\d+)(?:-[^/?#]*)?/?(?:\?[^#]*)?$~D',$href,$m))continue;$id=$m[1];$title=trim(preg_replace('/\s+/u',' ',$a->textContent));if($title===''||isset($found[$id]))continue;
            // Only title links, not arbitrary cast, navigation or recommendation links.
            if(!$xp->query('.//h2|.//h3',$a)->length&&!in_array(strtolower($a->parentNode->nodeName),['h2','h3'],true))continue;
            $year='';$node=$a;for($depth=0;$depth<4&&$node->parentNode;$depth++,$node=$node->parentNode){$dates=$xp->query('.//*[contains(@class,"release_date") or contains(@class,"release") or self::time]',$node);foreach($dates as $date)if(preg_match('/\b(18|19|20)\d{2}\b/',$date->textContent,$ym)){$year=$ym[0];break 2;}}
            $path=parse_url($href,PHP_URL_PATH);$found[$id]=['name'=>mb_substr($title,0,500),'year'=>$year,'source'=>'https://'.parse_url($definition['url'],PHP_URL_HOST).$path,'_ctResolve'=>true];if(count($found)===5)break;
        }return array_values($found);
    }finally{libxml_clear_errors();libxml_use_internal_errors($before);}
}
function ct_tmdb_title_search(string $query,array $definition,string $lang='de',?callable $fetch=null): array {
    ct_fail(!ct_tmdb_title_capable($definition),'Titelsuche für diesen URL-Scraper nicht verfügbar.');
    ct_fail(trim($query)===''||mb_strlen($query)>300,'Filmtitel fehlt oder ist zu lang.');
    $url='https://www.themoviedb.org/search/movie?query='.rawurlencode(trim($query)).'&language='.($lang==='en'?'en-US':'de-DE');
    $html=$fetch?$fetch($url):ct_fetch($url,[],['www.themoviedb.org']);
    return ct_tmdb_search_results($html,$definition);
}
