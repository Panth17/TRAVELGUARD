<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/bootstrap.php';
$user=tg_require_user();$id=filter_var($_GET['id']??null,FILTER_VALIDATE_INT);if(!$id)api_error('invalid_id','Report ID is required.',422);
$q=db()->prepare("SELECT storage_path,title FROM reports WHERE id=:id AND user_id=:uid AND report_status='generated'");$q->execute([':id'=>$id,':uid'=>$user['id']]);$r=$q->fetch();
if(!$r||!is_string($r['storage_path'])||preg_match('/^report-[0-9]+-[a-f0-9]+\\.txt$/D',$r['storage_path'])!==1)api_error('not_found','Report not found.',404);
$file=BASE_PATH.'/storage/reports/'.$r['storage_path'];if(!is_file($file))api_error('not_found','Report file is unavailable.',404);
header('Cache-Control: no-store, private');header('Content-Type: text/plain; charset=UTF-8');header('Content-Disposition: attachment; filename="travelguard-report-'.$id.'.txt"');header('X-Content-Type-Options: nosniff');readfile($file);exit;
