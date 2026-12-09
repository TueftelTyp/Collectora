<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
require __DIR__.'/../app/domain/security.php';require __DIR__.'/../app/domain/validation.php';require __DIR__.'/../app/domain/scraper.php';
$n=0;function check_provider(bool $v,string $name): void{global $n;if(!$v)throw new RuntimeException($name);$n++;echo "PASS $name\n";}
$c=['tmdb'=>'test_token_123','discogs'=>'test_token_123','rawg'=>'test_key_123','custom'=>[]];
$r=ct_provider_request(['provider'=>'TMDB','q'=>'Dune & test','lang'=>'de'],$c);check_provider(str_contains($r['url'],'query=Dune%20%26%20test')&&$r['headers']===['Authorization: Bearer test_token_123'],'TMDB encoded query and bearer header');
$rows=ct_provider_results($r,['results'=>[['id'=>1,'media_type'=>'movie','title'=>'Test Film','release_date'=>'2024-01-01','poster_path'=>'/test.jpg'],['id'=>2,'media_type'=>'person','name'=>'Ignored']]]);check_provider(count($rows)===1&&$rows[0]['year']==='2024'&&$rows[0]['cover']==='https://image.tmdb.org/t/p/w500/test.jpg','TMDB result mapping excludes people');
$r=ct_provider_request(['provider'=>'TMDB','mode'=>'url','q'=>'https://www.themoviedb.org/movie/123-title'],$c);check_provider(str_contains($r['url'],'/movie/123?'),'TMDB URL lookup');
$r=ct_provider_request(['provider'=>'Discogs','mode'=>'barcode','q'=>'1234567890'],$c);check_provider(str_contains($r['url'],'barcode=1234567890')&&$r['headers']===['Authorization: Discogs token=test_token_123'],'Discogs barcode authentication');
$rows=ct_provider_results($r,['results'=>[['id'=>42,'title'=>'Artist - Album','year'=>2020,'label'=>['Label'],'genre'=>['Rock']]]]);check_provider($rows[0]['source']==='https://www.discogs.com/release/42'&&$rows[0]['genre']==='Rock','Discogs result mapping');
$r=ct_provider_request(['provider'=>'RAWG','q'=>'Game'],$c);$rows=ct_provider_results($r,['results'=>[['id'=>5,'name'=>'Game','slug'=>'game','released'=>'2023-01-01','platforms'=>[['platform'=>['name'=>'PC']]]]]]);check_provider($rows[0]['platform']==='PC'&&$rows[0]['year']==='2023','RAWG game mapping');
$r=ct_provider_request(['provider'=>'Google Books','q'=>'978123','mode'=>'barcode'],$c);check_provider(str_contains($r['url'],'isbn%3A978123'),'Google Books ISBN query');
$r=ct_provider_request(['provider'=>'Open Library','q'=>'https://openlibrary.org/works/OL1W/title','mode'=>'url'],$c);check_provider($r['url']==='https://openlibrary.org/works/OL1W.json','Open Library URL lookup');
$d=['host'=>'example.org','fields'=>['name'=>'//h1','cover'=>'//meta[@property="og:image"]/@content']];$r=ct_xpath_result('<html><head><meta property="og:image" content="/cover.jpg"></head><body><h1>Test &amp; Book</h1></body></html>',$d,'https://example.org/book');check_provider($r[0]['name']==='Test & Book'&&$r[0]['cover']==='https://example.org/cover.jpg','XPath text and relative image mapping');
foreach(['http://example.org','https://127.0.0.1/','https://user:pass@example.org/','https://example.org:8443/'] as $url){try{ct_fetch($url,[],['example.org']);$rejected=false;}catch(Throwable){$rejected=true;}check_provider($rejected,'Unsafe provider URL rejected: '.$url);}
echo "$n provider fixture tests passed (no live external requests)\n";
