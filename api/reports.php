<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/bootstrap.php';
$user=tg_require_user();$uid=(int)$user['id'];$method=strtoupper($_SERVER['REQUEST_METHOD']??'GET');
if($method==='GET'){
 $q=db()->prepare('SELECT id,destination_id,risk_assessment_id,report_type,report_status,title,requested_at,generated_at FROM reports WHERE user_id=:uid ORDER BY requested_at DESC LIMIT 100');$q->execute([':uid'=>$uid]);api_success(['reports'=>$q->fetchAll()]);
}
tg_method('POST');tg_require_csrf();$data=tg_json_input();$did=filter_var($data['destination_id']??null,FILTER_VALIDATE_INT);if(!$did)api_error('invalid_destination','Destination ID is required.',422);
$pdo=db();$d=$pdo->prepare("SELECT id,city,country FROM destinations WHERE id=:id AND status='published'");$d->execute([':id'=>$did]);$destination=$d->fetch();if(!$destination)api_error('not_found','Destination not found.',404);
$a=$pdo->prepare("SELECT a.* FROM risk_assessments a JOIN risk_assessment_lifecycle l ON l.risk_assessment_id=a.id WHERE a.destination_id=:id AND a.assessment_status='complete' AND l.publication_status='published' AND (l.valid_until IS NULL OR l.valid_until>=UTC_TIMESTAMP()) ORDER BY a.assessed_at DESC,a.id DESC LIMIT 1");$a->execute([':id'=>$did]);$assessment=$a->fetch();
$rid=db_transaction(function(PDO $pdo)use($uid,$did,$assessment,$destination){
 $s=$pdo->prepare("INSERT INTO reports(user_id,destination_id,risk_assessment_id,report_type,report_status,title) VALUES(:uid,:did,:aid,'destination_safety','queued',:title)");
 $s->execute([':uid'=>$uid,':did'=>$did,':aid'=>$assessment['id']??null,':title'=>'TravelGuard safety report — '.$destination['city'].', '.$destination['country']]);return (int)$pdo->lastInsertId();
});
$dir=BASE_PATH.'/storage/reports';if(!is_dir($dir)&&!mkdir($dir,0750,true)&&!is_dir($dir))api_error('storage_unavailable','Report storage is unavailable.',503);
$lines=["TRAVELGUARD DESTINATION SAFETY REPORT","Destination: ".$destination['city'].", ".$destination['country'],"Generated (UTC): ".gmdate('Y-m-d H:i:s'),"","ASSESSMENT"];
if(!$assessment||$assessment['assessment_status']!=='complete')$lines[]="Overall assessment: INCOMPLETE — verified data coverage is insufficient.";
else {$lines[]="Overall score: ".$assessment['overall_score']."/100";$lines[]="Risk level: ".$assessment['risk_level'];$lines[]="Coverage: ".$assessment['coverage_pct']."%";$lines[]="Confidence: ".$assessment['confidence_pct']."%";}
$lines[]="";$lines[]="This report includes only records stored in TravelGuard. Missing data is not interpreted as zero risk.";
$content=implode("\n",$lines)."\n";$filename='report-'.$rid.'-'.bin2hex(random_bytes(8)).'.txt';$path=$dir.'/'.$filename;
if(file_put_contents($path,$content,LOCK_EX)===false){db()->prepare("UPDATE reports SET report_status='failed' WHERE id=:id AND user_id=:uid")->execute([':id'=>$rid,':uid'=>$uid]);api_error('report_failed','Report generation failed.',500);}
$hash=hash('sha256',$content);db()->prepare("UPDATE reports SET report_status='generated',storage_path=:path,mime_type='text/plain',file_size_bytes=:size,content_sha256=:hash,generated_at=UTC_TIMESTAMP() WHERE id=:id AND user_id=:uid")->execute([':path'=>$filename,':size'=>strlen($content),':hash'=>$hash,':id'=>$rid,':uid'=>$uid]);
tg_activity($uid,'report.create','Generated a destination report','report',$rid);api_success(['report_id'=>$rid,'download_url'=>url('api/report-download.php?id='.$rid)],201);
