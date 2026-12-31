<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/bootstrap.php';
tg_require_admin();tg_method('POST','DELETE');tg_require_csrf();$data=tg_json_input();
$did=filter_var($data['destination_id']??null,FILTER_VALIDATE_INT);$cid=filter_var($data['category_id']??null,FILTER_VALIDATE_INT);
if(!$did||!$cid)api_error('invalid_reference','Destination and category IDs are required.',422);
$d=db()->prepare('SELECT id FROM destinations WHERE id=:id');$d->execute([':id'=>$did]);if(!$d->fetchColumn())api_error('destination_not_found','Destination does not exist.',404);
if(strtoupper($_SERVER['REQUEST_METHOD'])==='POST'){$c=db()->prepare("SELECT id FROM destination_categories WHERE id=:id AND status='active'");$c->execute([':id'=>$cid]);if(!$c->fetchColumn())api_error('category_not_found','Active category does not exist.',404);
 $q=db()->prepare('INSERT IGNORE INTO destination_category_map(destination_id,category_id) VALUES(:did,:cid)');$q->execute([':did'=>$did,':cid'=>$cid]);
 tg_audit('destination.category.assign','destination',$did,'Destination category assigned');api_success(['assigned'=>true],201);
}
db()->prepare('DELETE FROM destination_category_map WHERE destination_id=:did AND category_id=:cid')->execute([':did'=>$did,':cid'=>$cid]);
tg_audit('destination.category.remove','destination',$did,'Destination category removed');api_success(['removed'=>true]);
