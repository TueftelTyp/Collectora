<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
require __DIR__.'/../app/domain/security.php';require __DIR__.'/../app/domain/validation.php';
$n=0;function test(bool $v,string $name): void {global $n;if(!$v)throw new RuntimeException($name);$n++;echo "PASS $name\n";}
$s=json_decode(file_get_contents(__DIR__.'/../app/domain/defaults.json'),true);$user=['role'=>'Superadmin'];$roles=$s['roles'];
$s['cats']=[['id'=>1,'name'=>'Test','type'=>1,'parent'=>0,'color'=>'#9871eb']];$s['items']=[['id'=>1,'cat'=>1,'name'=>'Test','price'=>0,'quantity'=>1]];
test(count(ct_validate($s,$s,$user,$roles)['items'])===1,'Valid state');
$bad=function(callable $change,string $name)use($s,$user,$roles){$x=$s;$change($x);try{ct_validate($x,$s,$user,$roles);$rejected=false;}catch(Throwable){$rejected=true;}test($rejected,$name);};
$bad(function(&$x){$x['cats'][0]['parent']=1;},'Reject hierarchy cycle');
$bad(function(&$x){$x['items'][0]['cat']=2;},'Reject orphan item');
$bad(function(&$x){$x['items'][]=$x['items'][0];},'Reject duplicate IDs');
$bad(function(&$x){$x['items'][0]['cover']='javascript:alert(1)';},'Reject script image');
$bad(function(&$x){$x['items'][0]['__proto__']=['polluted'=>true];},'Reject prototype pollution');
$bad(function(&$x){$x['types'][0]['fields'][]=['key'=>'id','de'=>'Bad','type'=>'text'];},'Reject reserved field');
$bad(function(&$x){$x['items'][0]['quantity']=1.5;},'Reject fractional quantity');
$bad(function(&$x){$x['items'][0]['price']=-1;},'Reject negative price');
$bad(function(&$x){$x['items'][0]['coverDisplay87']=['mode'=>'fixed','fit'=>'contain','width'=>0,'height'=>1];},'Reject invalid cover ratio');
test(ct_otp(ct_b32('12345678901234567890'),1)==='287082','RFC 6238 vector');
$key=ct_b32(random_bytes(20));$step=intdiv(time(),30);$code=ct_otp($key,$step);test(ct_check_otp($key,$code)===$step,'TOTP accepts valid code');test(ct_check_otp($key,$code,$step)===-1,'TOTP rejects replay');
test(!ct_url('https://user:password@example.org/image.jpg',true),'Reject image URL credentials');
test(!ct_url('data:image/svg+xml;base64,AAAA',true),'Reject embedded SVG');
test(ct_url('https://example.org/image.jpg',true),'Accept HTTPS image');
echo "$n tests passed\n";
