<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
$user = tg_require_user();
$uid = (int)$user['id'];
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

if ($method === 'GET') {
    $q = db()->prepare("SELECT t.id,t.name,t.origin,t.start_date,t.end_date,t.trip_status,t.travel_mode,t.budget_amount,t.budget_currency,t.notes,
        COUNT(td.id) AS stop_count, COALESCE(SUM(td.estimated_cost),0) AS stop_cost
        FROM trips t LEFT JOIN trip_destinations td ON td.trip_id=t.id
        WHERE t.user_id=:uid GROUP BY t.id ORDER BY t.updated_at DESC");
    $q->execute([':uid'=>$uid]);
    $trips = $q->fetchAll();
    $stops = db()->prepare("SELECT td.id,td.trip_id,td.destination_id,td.sort_order,td.planned_arrival_date,td.planned_departure_date,
        td.planned_visit_date,td.arrival_time,td.departure_time,td.activity_title,td.transport_mode,td.estimated_cost,td.currency,td.notes,
        d.city,d.country,d.region FROM trip_destinations td JOIN trips t ON t.id=td.trip_id
        JOIN destinations d ON d.id=td.destination_id WHERE t.user_id=:uid ORDER BY td.trip_id,td.sort_order,td.id");
    $stops->execute([':uid'=>$uid]);
    $dest = db()->query("SELECT id,city,country,region FROM destinations WHERE status='published' ORDER BY city LIMIT 500")->fetchAll();
    api_success(['trips'=>$trips,'stops'=>$stops->fetchAll(),'destinations'=>$dest]);
}

tg_method('POST','PUT','DELETE');
tg_require_csrf();
$data = tg_json_input();
$action = (string)($data['action'] ?? '');

if ($action === 'create_trip') {
    $name=validate_string($data['name']??null,'Trip name',2,180,true);
    $origin=validate_string($data['origin']??'','Starting location',0,180);
    $start=validate_date($data['start_date']??null,'Start date');
    $end=validate_date($data['end_date']??null,'End date');
    $status=validate_enum($data['trip_status']??'draft',['draft','planned','completed','cancelled'],'Trip status');
    $mode=validate_enum($data['travel_mode']??'mixed',['car','bus','train','flight','mixed','other'],'Travel mode');
    $budget=$data['budget_amount']??null;
    $currency=strtoupper((string)($data['budget_currency']??'INR'));
    if(!$name['valid']||!$origin['valid']||!$start['valid']||!$end['valid']||!$status['valid']||!$mode['valid']||
       ($start['value']&&$end['value']&&$end['value']<$start['value'])||
       ($budget!==null&&$budget!==''&&(!is_numeric($budget)||(float)$budget<0||(float)$budget>9999999999))||
       !preg_match('/^[A-Z]{3}$/D',$currency)) api_error('validation_failed','Check the trip name, dates, travel mode and budget.',422);
    $q=db()->prepare('INSERT INTO trips(user_id,name,origin,start_date,end_date,trip_status,travel_mode,budget_amount,budget_currency,notes) VALUES(:uid,:name,:origin,:start,:end,:status,:mode,:budget,:currency,:notes)');
    $q->execute([':uid'=>$uid,':name'=>$name['value'],':origin'=>$origin['value']?:null,':start'=>$start['value'],':end'=>$end['value'],':status'=>$status['value'],':mode'=>$mode['value'],':budget'=>($budget===''?null:$budget),':currency'=>$currency,':notes'=>substr((string)($data['notes']??''),0,5000)]);
    $id=(int)db()->lastInsertId(); tg_activity($uid,'trip.create','Created an itinerary','trip',$id); api_success(['trip_id'=>$id],201);
}

$tid=filter_var($data['trip_id']??null,FILTER_VALIDATE_INT);
if(!$tid) api_error('invalid_trip','A valid trip ID is required.',422);
$own=db()->prepare('SELECT id FROM trips WHERE id=:id AND user_id=:uid');$own->execute([':id'=>$tid,':uid'=>$uid]);
if(!$own->fetchColumn()) api_error('not_found','Trip not found.',404);

if($action==='delete_trip') {
    db()->prepare('DELETE FROM trips WHERE id=:id AND user_id=:uid')->execute([':id'=>$tid,':uid'=>$uid]);
    tg_activity($uid,'trip.delete','Deleted an itinerary','trip',$tid);
    api_success(['deleted'=>true]);
}
if($action==='update_trip') {
    $name=validate_string($data['name']??null,'Trip name',2,180,true);
    $origin=validate_string($data['origin']??'','Starting location',0,180);
    $start=validate_date($data['start_date']??null,'Start date');$end=validate_date($data['end_date']??null,'End date');
    $status=validate_enum($data['trip_status']??'draft',['draft','planned','completed','cancelled'],'Trip status');
    $mode=validate_enum($data['travel_mode']??'mixed',['car','bus','train','flight','mixed','other'],'Travel mode');
    $budget=$data['budget_amount']??null;$currency=strtoupper((string)($data['budget_currency']??'INR'));
    if(!$name['valid']||!$origin['valid']||!$start['valid']||!$end['valid']||!$status['valid']||!$mode['valid']||
       ($start['value']&&$end['value']&&$end['value']<$start['value'])||
       ($budget!==null&&$budget!==''&&(!is_numeric($budget)||(float)$budget<0||(float)$budget>9999999999))||
       !preg_match('/^[A-Z]{3}$/D',$currency)) api_error('validation_failed','Check the trip details and budget.',422);
    db()->prepare('UPDATE trips SET name=:name,origin=:origin,start_date=:start,end_date=:end,trip_status=:status,travel_mode=:mode,budget_amount=:budget,budget_currency=:currency,notes=:notes WHERE id=:id AND user_id=:uid')
      ->execute([':name'=>$name['value'],':origin'=>$origin['value']?:null,':start'=>$start['value'],':end'=>$end['value'],':status'=>$status['value'],':mode'=>$mode['value'],':budget'=>($budget===''?null:$budget),':currency'=>$currency,':notes'=>substr((string)($data['notes']??''),0,5000),':id'=>$tid,':uid'=>$uid]);
    tg_activity($uid,'trip.update','Updated an itinerary','trip',$tid);api_success(['updated'=>true]);
}
if($action==='add_stop') {
    $did=filter_var($data['destination_id']??null,FILTER_VALIDATE_INT);
    $order=max(0,min(999,(int)($data['sort_order']??0)));
    $date=validate_date($data['planned_visit_date']??null,'Visit date');
    $title=validate_string($data['activity_title']??'','Activity title',0,180);
    $mode=validate_enum($data['transport_mode']??'other',['walk','car','bus','train','flight','boat','other'],'Transport mode');
    $cost=$data['estimated_cost']??null;$currency=strtoupper((string)($data['currency']??'INR'));
    if(!$did||!$date['valid']||!$title['valid']||!$mode['valid']||($cost!==null&&$cost!==''&&(!is_numeric($cost)||(float)$cost<0||(float)$cost>9999999999))||!preg_match('/^[A-Z]{3}$/D',$currency)) api_error('validation_failed','Check the itinerary stop details.',422);
    $trip=db()->prepare('SELECT start_date,end_date FROM trips WHERE id=:id AND user_id=:uid');$trip->execute([':id'=>$tid,':uid'=>$uid]);$tr=$trip->fetch();
    if($date['value']&&(($tr['start_date']&&$date['value']<$tr['start_date'])||($tr['end_date']&&$date['value']>$tr['end_date']))) api_error('date_outside_trip','Stop date must fall within the trip dates.',422);
    $q=db()->prepare("INSERT INTO trip_destinations(trip_id,destination_id,sort_order,planned_visit_date,activity_title,transport_mode,estimated_cost,currency,notes)
        SELECT :trip,d.id,:sort,:visit,:title,:mode,:cost,:currency,:notes FROM destinations d WHERE d.id=:did AND d.status='published'");
    $q->execute([':trip'=>$tid,':sort'=>$order,':visit'=>$date['value'],':title'=>$title['value']?:null,':mode'=>$mode['value'],':cost'=>($cost===''?null:$cost),':currency'=>$currency,':notes'=>substr((string)($data['notes']??''),0,1000),':did'=>$did]);
    if(!$q->rowCount()) api_error('destination_unavailable','Destination is unavailable or already in this trip.',409);
    api_success(['stop_id'=>(int)db()->lastInsertId()],201);
}
if($action==='update_stop') {
    $sid=filter_var($data['stop_id']??null,FILTER_VALIDATE_INT);
    if(!$sid)api_error('invalid_stop','A valid stop ID is required.',422);
    $date=validate_date($data['planned_visit_date']??null,'Visit date');
    $title=validate_string($data['activity_title']??'','Activity title',0,180);
    $mode=validate_enum($data['transport_mode']??'other',['walk','car','bus','train','flight','boat','other'],'Transport mode');
    $cost=$data['estimated_cost']??null;
    $currency=strtoupper((string)($data['currency']??'INR'));
    if(!$date['valid']||!$title['valid']||!$mode['valid']||($cost!==null&&$cost!==''&&(!is_numeric($cost)||(float)$cost<0||(float)$cost>9999999999))||!preg_match('/^[A-Z]{3}$/D',$currency))api_error('validation_failed','Stop details are invalid.',422);
    $tripDates=db()->prepare('SELECT start_date,end_date FROM trips WHERE id=:id AND user_id=:uid');
    $tripDates->execute([':id'=>$tid,':uid'=>$uid]);
    $tripRange=$tripDates->fetch();
    if($date['value']&&(($tripRange['start_date']&&$date['value']<$tripRange['start_date'])||($tripRange['end_date']&&$date['value']>$tripRange['end_date'])))api_error('date_outside_trip','Stop date must fall within the trip dates.',422);
    $q=db()->prepare('UPDATE trip_destinations SET planned_visit_date=:date,activity_title=:title,transport_mode=:mode,estimated_cost=:cost,currency=:currency,notes=:notes WHERE id=:sid AND trip_id=:tid');
    $q->execute([':date'=>$date['value'],':title'=>$title['value']?:null,':mode'=>$mode['value'],':cost'=>($cost===''?null:$cost),':currency'=>$currency,':notes'=>substr((string)($data['notes']??''),0,1000),':sid'=>$sid,':tid'=>$tid]);
    api_success(['updated'=>true]);
}
if($action==='delete_stop') {
    $sid=filter_var($data['stop_id']??null,FILTER_VALIDATE_INT);if(!$sid)api_error('invalid_stop','A valid stop ID is required.',422);
    db()->prepare('DELETE FROM trip_destinations WHERE id=:sid AND trip_id=:tid')->execute([':sid'=>$sid,':tid'=>$tid]);
    api_success(['deleted'=>true]);
}
api_error('unknown_action','Unsupported trip planner action.',400);
