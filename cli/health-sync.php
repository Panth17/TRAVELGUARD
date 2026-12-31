<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/bootstrap.php';
require_once BASE_PATH.'/includes/health.php';
if(PHP_SAPI!=='cli'){http_response_code(404);exit("Not Found\n");}
$args=array_slice($argv??[],1);$force=in_array('--force',$args,true);$unknown=array_diff($args,['--force']);if($unknown){fwrite(STDERR,"Usage: php cli/health-sync.php [--force]\n");exit(2);}
$r=tg_health_sync_who($force);echo json_encode($r,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES).PHP_EOL;exit(!empty($r['ok'])?0:1);
