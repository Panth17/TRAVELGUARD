<?php
declare(strict_types=1);
define('BASE_PATH', dirname(__DIR__));
require_once __DIR__.'/../includes/security-risk.php';
$now=new DateTimeImmutable('2026-12-21 12:00:00',new DateTimeZone('UTC'));
$base=['status'=>'active','valid_until'=>'2026-12-28 00:00:00','publication_date'=>'2026-12-20 00:00:00','severity'=>'high','advisory_level'=>4,'verification_status'=>'verified'];
$r=tg_security_score($base,$now);assert($r['status']==='complete');assert($r['score']===83);assert($r['level']==='critical');
$x=tg_security_score(array_merge($base,['verification_status'=>'unverified']),$now);assert($x['score']===null&&$x['status']==='incomplete');
$x=tg_security_score(array_merge($base,['advisory_level'=>null]),$now);assert($x['score']===null);
$x=tg_security_score(array_merge($base,['severity'=>'unknown']),$now);assert($x['score']===null);
$x=tg_security_score(array_merge($base,['valid_until'=>'2026-12-20 00:00:00']),$now);assert($x['score']===null&&$x['status']==='expired');
$x=tg_security_score(array_merge($base,['publication_date'=>'2026-12-22 00:00:00']),$now);assert($x['score']===null);
$x=tg_security_score(array_merge($base,['valid_until'=>null]),$now);assert($x['score']===null);
assert(tg_security_parse_datetime('2026-12-28T18:30')==='2026-12-28 18:30:00');
assert(tg_security_parse_datetime('not-a-date')===null);
echo "Phase 3C security engine tests passed.\n";
