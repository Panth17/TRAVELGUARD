<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/bootstrap.php';
$user=tg_require_user();$uid=(int)$user['id'];$method=strtoupper($_SERVER['REQUEST_METHOD']??'GET');
if($method==='GET'){
 $q=db()->prepare('SELECT n.id,n.read_at,n.created_at,a.title,a.message,a.severity,a.destination_id,d.city,d.country FROM user_notifications n JOIN alerts a ON a.id=n.alert_id JOIN destinations d ON d.id=a.destination_id WHERE n.user_id=:uid ORDER BY n.created_at DESC LIMIT 100');$q->execute([':uid'=>$uid]);$count=db()->prepare('SELECT COUNT(*) FROM user_notifications WHERE user_id=:uid AND read_at IS NULL');$count->execute([':uid'=>$uid]);api_success(['notifications'=>$q->fetchAll(),'unread_count'=>(int)$count->fetchColumn()]);
}
tg_method('POST');tg_require_csrf();$data=tg_json_input();if(($data['action']??'')==='mark_all_read'){$q=db()->prepare('UPDATE user_notifications SET read_at=UTC_TIMESTAMP() WHERE user_id=:uid AND read_at IS NULL');$q->execute([':uid'=>$uid]);api_success(['marked_read'=>$q->rowCount()]);}
$id=filter_var($data['notification_id']??null,FILTER_VALIDATE_INT);if(!$id)api_error('invalid_id','Notification ID is required.',422);
$q=db()->prepare('UPDATE user_notifications SET read_at=UTC_TIMESTAMP() WHERE id=:id AND user_id=:uid');$q->execute([':id'=>$id,':uid'=>$uid]);api_success(['marked_read'=>$q->rowCount()>0]);
