<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
require __DIR__.'/../app/domain/security.php';require __DIR__.'/../app/domain/validation.php';require __DIR__.'/../app/domain/scraper.php';
$n=0;function test_import($condition,$name){global $n;if(!$condition)throw new RuntimeException($name);echo 'PASS '.$name."\n";$n++;}
$sample=['name'=>'TMDb Film','namePath'=>'#//h2/a/text()#','imagePath'=>'#//img/@src#','urlPattern'=>'https\\://www\\.themoviedb.org/movie/','dataPaths'=>[['name'=>'Genre','path'=>'#//span/a/text()#','type'=>'list','position'=>1],['name'=>'Handlung','path'=>'#//p//text()#','type'=>'text','position'=>2]]];
$d=ct_import_scraper($sample);test_import($d['urlOnly']&&$d['host']==='www.themoviedb.org','Koillection import and host normalization');test_import($d['fields']['name']==='//h2/a/text()','XPath delimiters removed');
$r=ct_xpath_result('<h2><a>Film</a></h2><img src="/poster.jpg"><span><a>Drama</a><a>Comedy</a><a>Drama</a></span><p>First <b>second</b> last</p>',$d,'https://www.themoviedb.org/movie/123')[0];
test_import($r['genre']==='Drama, Comedy','All list matches with deduplication');test_import($r['description']==='First second last','All text nodes preserved');test_import($r['cover']==='https://www.themoviedb.org/poster.jpg','Relative image resolution');
foreach(['http://example.org/','https://127.0.0.1/','https://example.org/.*','https://user:pass@example.org/'] as $url){$bad=$sample;$bad['urlPattern']=$url;$caught=false;try{ct_import_scraper($bad);}catch(Throwable){$caught=true;}test_import($caught,'Reject unsafe/ambiguous pattern '.$url);}
$bad=$sample;$bad['dataPaths'][0]['name']='Not mapped';$caught=false;try{ct_import_scraper($bad);}catch(Throwable){$caught=true;}test_import($caught,'Unknown field explicitly rejected instead of lost');
$caught=false;try{ct_scrape(['provider'=>$d['name'],'q'=>'Title','mode'=>'search'],['custom'=>[$d]]);}catch(Throwable){$caught=true;}test_import($caught,'URL-only scraper refuses title search without network');
echo "$n scraper import tests passed (HTML fixtures, no external request)\n";
