<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/bootstrap.php';
require_once __DIR__.'/../includes/health.php';
$passed=0;$failed=0;$check=static function(bool $ok,string $name)use(&$passed,&$failed):void{if($ok){$passed++;echo "PASS {$name}\n";}else{$failed++;echo "FAIL {$name}\n";}};
$now=new DateTimeImmutable('2026-12-21 12:00:00',new DateTimeZone('UTC'));
$base=['status'=>'active','valid_until'=>'2026-12-28 12:00:00','severity'=>'high','advisory_level'=>3,'confirmation_status'=>'confirmed','publication_date'=>'2026-12-20 12:00:00'];
$r=tg_health_score($base,$now);$check($r['status']==='complete'&&$r['score']!==null,'complete valid advisory scores');$check($r['level']==='critical','weighted score maps to the documented critical threshold');
foreach([['status'=>'draft'],['status'=>'expired'],['valid_until'=>'2026-12-20 00:00:00'],['severity'=>'unknown'],['advisory_level'=>null],['confirmation_status'=>'unknown'],['publication_date'=>null]] as $change){$v=array_merge($base,$change);$x=tg_health_score($v,$now);$check($x['score']===null,'missing, stale, expired or invalid advisory never scores');}
$check(tg_health_score(array_merge($base,['publication_date'=>'not-a-date']),$now)['score']===null,'invalid publication date rejected');
$check(tg_health_score(array_merge($base,['publication_date'=>'2026-12-22 00:00:00']),$now)['score']===null,'future publication date rejected');
$check(tg_health_score(array_merge($base,['valid_until'=>'2026-12-19 00:00:00']),$now)['score']===null,'expired validity never scores');
$n=tg_health_normalize_who_item(['Id'=>'abc','Title'=>'Test outbreak','Summary'=>'Summary text','PublicationDate'=>'2026-12-20T00:00:00Z','ItemDefaultUrl'=>'/test']);$check($n!==null&&$n['description']==='Summary text'&&str_starts_with($n['source_url'],'https://www.who.int/'),'WHO response normalized from documented fields');
$check(tg_health_normalize_who_item(['Title'=>'No id','Overview'=>'Text'])===null,'malformed WHO item skipped');
$check(count(tg_health_extract_who_items(['value'=>[['Id'=>'1']]]))===1,'WHO OData value collection extracted');
$invalidProvider=false;try{tg_health_extract_who_items(['unexpected'=>'schema']);}catch(RuntimeException $e){$invalidProvider=$e->getMessage()==='provider_unexpected_schema';}$check($invalidProvider,'invalid provider response schema rejected');
$check(tg_health_parse_datetime('2026-12-21T12:30')!==null,'admin local datetime converts to UTC');
$check(tg_health_parse_datetime('2026-02-30T12:30')===null,'impossible admin date rejected');
echo "\nHealth engine: {$passed} passed, {$failed} failed\n";exit($failed?1:0);
