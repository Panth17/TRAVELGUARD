<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/bootstrap.php';
$admin=tg_require_admin();tg_method('POST');tg_require_csrf();$data=tg_json_input();
$aid=filter_var($data['assessment_id']??null,FILTER_VALIDATE_INT);$code=validate_string($data['alert_code']??null,'Alert code',3,100,true);$title=validate_string($data['title']??null,'Title',3,200,true);$message=validate_string($data['message']??null,'Message',5,5000,true);$severity=validate_enum($data['severity']??null,['low','moderate','high','critical'],'Severity');
if(!$aid||!$code['valid']||!$title['valid']||!$message['valid']||!$severity['valid'])api_error('validation_failed','Alert details are invalid.',422);
$q=db()->prepare("SELECT a.id,a.destination_id FROM risk_assessments a JOIN risk_assessment_lifecycle l ON l.risk_assessment_id=a.id WHERE a.id=:id AND a.assessment_status='complete' AND l.publication_status='published' AND (l.valid_until IS NULL OR l.valid_until>=UTC_TIMESTAMP())");$q->execute([':id'=>$aid]);$a=$q->fetch();if(!$a)api_error('assessment_not_complete','Alerts can only be generated from a complete assessment.',409);
$alertId=db_transaction(function(PDO $pdo)use($aid,$a,$code,$title,$message,$severity){
 $s=$pdo->prepare("INSERT INTO alerts(destination_id,risk_assessment_id,alert_code,title,message,severity,alert_status,valid_from) VALUES(:did,:aid,:code,:title,:message,:severity,'active',UTC_TIMESTAMP())");
 $s->execute([':did'=>$a['destination_id'],':aid'=>$aid,':code'=>$code['value'],':title'=>$title['value'],':message'=>$message['value'],':severity'=>$severity['value']]);
 $id=(int)$pdo->lastInsertId();
 $u=$pdo->prepare('INSERT IGNORE INTO user_notifications(user_id,alert_id,delivered_at) SELECT DISTINCT s.user_id,:alert,UTC_TIMESTAMP() FROM saved_destinations s WHERE s.destination_id=:did UNION SELECT DISTINCT t.user_id,:alert2,UTC_TIMESTAMP() FROM trips t JOIN trip_destinations td ON td.trip_id=t.id WHERE td.destination_id=:did2');
 $u->execute([':alert'=>$id,':did'=>$a['destination_id'],':alert2'=>$id,':did2'=>$a['destination_id']]);
 return $id;
});
tg_audit('alert.create','alert',$alertId,'Alert generated from complete assessment');api_success(['alert_id'=>$alertId],201);
