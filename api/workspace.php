<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
$user=tg_require_user(); $uid=(int)$user['id']; $method=strtoupper($_SERVER['REQUEST_METHOD']??'GET');
if($method==='GET') {
 $saved=db()->prepare("SELECT d.id,d.slug,d.city,d.country,d.image_path FROM saved_destinations s JOIN destinations d ON d.id=s.destination_id WHERE s.user_id=:uid AND d.status='published' ORDER BY s.created_at DESC"); $saved->execute([':uid'=>$uid]);
 $trips=db()->prepare('SELECT t.*,COUNT(td.id) AS destination_count FROM trips t LEFT JOIN trip_destinations td ON td.trip_id=t.id WHERE t.user_id=:uid GROUP BY t.id ORDER BY t.updated_at DESC'); $trips->execute([':uid'=>$uid]);
 $profile=db()->prepare('SELECT u.email,p.first_name,p.last_name,p.display_name,p.phone_country_code,p.phone_number,p.country_code,p.avatar_path FROM users u LEFT JOIN user_profiles p ON p.user_id=u.id WHERE u.id=:uid'); $profile->execute([':uid'=>$uid]);
 $prefs=db()->prepare('SELECT preference_key,preference_value,value_type FROM user_preferences WHERE user_id=:uid'); $prefs->execute([':uid'=>$uid]);
 $dest=db()->query("SELECT id,city,country,region FROM destinations WHERE status='published' ORDER BY city LIMIT 500");
 $notif=db()->prepare('SELECT COUNT(*) FROM user_notifications WHERE user_id=:uid AND read_at IS NULL');$notif->execute([':uid'=>$uid]);
 $activity=db()->prepare('SELECT activity_code,description,created_at FROM user_activity WHERE user_id=:uid ORDER BY created_at DESC LIMIT 12');$activity->execute([':uid'=>$uid]);
 api_success(['saved_destinations'=>$saved->fetchAll(),'trips'=>$trips->fetchAll(),'profile'=>$profile->fetch() ?: [],'preferences'=>$prefs->fetchAll(),'destinations'=>$dest->fetchAll(),'unread_notifications'=>(int)$notif->fetchColumn(),'recent_activity'=>$activity->fetchAll()]);
}
tg_method('POST','PUT','DELETE'); tg_require_csrf(); $data=tg_json_input(); $action=(string)($data['action']??'');
if($action==='save_destination' || $action==='unsave_destination') {
 $did=filter_var($data['destination_id']??null,FILTER_VALIDATE_INT); if(!$did) api_error('invalid_destination','A valid destination ID is required.',422);
 if($action==='save_destination') {
  $q=db()->prepare("INSERT IGNORE INTO saved_destinations(user_id,destination_id) SELECT :uid,id FROM destinations WHERE id=:did AND status='published'"); $q->execute([':uid'=>$uid,':did'=>$did]);
  if(!$q->rowCount()) { $c=db()->prepare("SELECT 1 FROM destinations WHERE id=:id AND status='published'");$c->execute([':id'=>$did]);if(!$c->fetchColumn())api_error('destination_not_found','Destination not found.',404); }
 } else db()->prepare('DELETE FROM saved_destinations WHERE user_id=:uid AND destination_id=:did')->execute([':uid'=>$uid,':did'=>$did]);
 tg_activity($uid,$action,$action==='save_destination'?'Saved a destination':'Removed a saved destination','destination',$did); api_success(['saved'=>$action==='save_destination']);
}
if($action==='create_trip') {
    $name = validate_string($data['name'] ?? null, 'Trip name', 2, 180, true);
    $start = validate_date($data['start_date'] ?? null, 'Start date');
    $end = validate_date($data['end_date'] ?? null, 'End date');
    $status = validate_enum(
        $data['trip_status'] ?? 'draft',
        ['draft', 'planned', 'completed', 'cancelled'],
        'Trip status'
    );

    if (
        !$name['valid'] ||
        !$start['valid'] ||
        !$end['valid'] ||
        !$status['valid'] ||
        ($start['value'] && $end['value'] && $end['value'] < $start['value'])
    ) {
        api_error('validation_failed', 'Enter valid trip details and dates.', 422);
    }

    $id = db_transaction(function(PDO $pdo) use ($uid, $name, $start, $end, $status, $data) {
        $s = $pdo->prepare(
            'INSERT INTO trips
            (user_id, name, start_date, end_date, trip_status, notes)
            VALUES (:uid, :name, :start, :end, :status, :notes)'
        );

        $s->execute([
            ':uid' => $uid,
            ':name' => $name['value'],
            ':start' => $start['value'],
            ':end' => $end['value'],
            ':status' => $status['value'],
            ':notes' => is_string($data['notes'] ?? null)
                ? substr($data['notes'], 0, 5000)
                : null
        ]);

        return (int)$pdo->lastInsertId();
    });

    tg_activity($uid, 'trip.create', 'Created a trip', 'trip', $id);
    api_success(['trip_id' => $id], 201);
}
if(in_array($action,['update_trip','delete_trip','add_trip_destination','remove_trip_destination'],true)) {
 $tid=filter_var($data['trip_id']??null,FILTER_VALIDATE_INT); if(!$tid)api_error('invalid_trip','A valid trip ID is required.',422);
 $own=db()->prepare('SELECT id FROM trips WHERE id=:id AND user_id=:uid');$own->execute([':id'=>$tid,':uid'=>$uid]);if(!$own->fetchColumn())api_error('not_found','Trip not found.',404);
 if($action==='delete_trip'){db()->prepare('DELETE FROM trips WHERE id=:id AND user_id=:uid')->execute([':id'=>$tid,':uid'=>$uid]);tg_activity($uid,'trip.delete','Deleted a trip','trip',$tid);api_success(['deleted'=>true]);}
 if($action==='update_trip'){
  $name=validate_string($data['name']??null,'Trip name',2,180,true);$start=validate_date($data['start_date']??null);$end=validate_date($data['end_date']??null);
  if(!$name['valid']||!$start['valid']||!$end['valid']||($start['value']&&$end['value']&&$end['value']<$start['value']))api_error('validation_failed','Trip details are invalid.',422);
  $status=validate_enum($data['trip_status']??'draft',['draft','planned','completed','cancelled'],'Trip status');if(!$status['valid'])api_error('invalid_status','Unsupported trip status.',422);
  db()->prepare('UPDATE trips SET name=:name,start_date=:start,end_date=:end,notes=:notes,trip_status=:status WHERE id=:id AND user_id=:uid')->execute([':name'=>$name['value'],':start'=>$start['value'],':end'=>$end['value'],':notes'=>substr((string)($data['notes']??''),0,5000),':status'=>$status['value'],':id'=>$tid,':uid'=>$uid]);tg_activity($uid,'trip.update','Updated a trip','trip',$tid);api_success(['updated'=>true]);
 }
 $did=filter_var($data['destination_id']??null,FILTER_VALIDATE_INT);if(!$did)api_error('invalid_destination','Destination ID is required.',422);
 if($action==='add_trip_destination'){
  $q=db()->prepare("INSERT INTO trip_destinations(trip_id,destination_id,sort_order) SELECT :trip,id,:sort FROM destinations WHERE id=:did AND status='published'");$q->execute([':trip'=>$tid,':sort'=>max(0,(int)($data['sort_order']??0)),':did'=>$did]); if(!$q->rowCount())api_error('destination_not_found','Destination not found or already added.',404);
 } else db()->prepare('DELETE FROM trip_destinations WHERE trip_id=:trip AND destination_id=:did')->execute([':trip'=>$tid,':did'=>$did]);
 api_success(['updated'=>true]);
}
if($action==='save_profile') {
 $display=validate_string($data['display_name']??null,'Display name',2,160,true);
 $email=validate_email($data['email']??null);
 $first=validate_string($data['first_name']??'', 'First name',0,100);
 $last=validate_string($data['last_name']??'', 'Last name',0,100);
 $phone=validate_string($data['phone_number']??'', 'Phone',0,32);
 $countryCode=validate_string(strtoupper((string)($data['country_code']??'')), 'Country code',0,2);
 if(!$display['valid']||!$email['valid']||!$first['valid']||!$last['valid']||!$phone['valid']||!$countryCode['valid']||($countryCode['value']!==''&&!preg_match('/^[A-Z]{2}$/D',$countryCode['value']))) api_error('validation_failed','Profile fields are invalid.',422);
 $dupe=db()->prepare('SELECT id FROM users WHERE email=:email AND id<>:uid LIMIT 1');$dupe->execute([':email'=>$email['value'],':uid'=>$uid]);if($dupe->fetchColumn())api_error('email_exists','That email address is already in use.',409);
 try {
  db_transaction(function(PDO $pdo)use($uid,$display,$email,$first,$last,$phone,$countryCode){
   $pdo->prepare('UPDATE users SET email=:email WHERE id=:uid')->execute([':email'=>$email['value'],':uid'=>$uid]);
   $pdo->prepare('INSERT INTO user_profiles(user_id,display_name,first_name,last_name,phone_number,country_code) VALUES(:uid,:name,:first,:last,:phone,:country) ON DUPLICATE KEY UPDATE display_name=VALUES(display_name),first_name=VALUES(first_name),last_name=VALUES(last_name),phone_number=VALUES(phone_number),country_code=VALUES(country_code)')->execute([':uid'=>$uid,':name'=>$display['value'],':first'=>$first['value']?:null,':last'=>$last['value']?:null,':phone'=>$phone['value']?:null,':country'=>$countryCode['value']?:null]);
  });
 } catch(PDOException $e){api_error('profile_save_failed','Profile could not be saved.',503);}
 $_SESSION['user']['email']=$email['value'];$_SESSION['user']['display_name']=$display['value'];
 tg_activity($uid,'profile.update','Updated profile','user',$uid);api_success(['updated'=>true]);
}
if($action==='save_preferences') {
 $allowed=['region','units','language','notifications','travel_types','travel_interests','accessibility'];
 $validOptions=['region'=>['all','Asia','Europe','Middle East','Africa','Americas','Oceania'],'units'=>['km','mi'],'language'=>['en'],'notifications'=>['0','1',0,1,false,true]];
 foreach($allowed as $key) if(array_key_exists($key,$data)) {
  $value=$data[$key];
  if(in_array($key,['travel_types','travel_interests','accessibility'],true)){
   if(!is_array($value)||count($value)>30)api_error('invalid_preference','Preference list is invalid.',422);
   $clean=[];foreach($value as $item){if(!is_string($item)||strlen($item)>80)api_error('invalid_preference','Preference list contains an invalid item.',422);$item=trim($item);if($item!=='')$clean[]=$item;}
   $value=json_encode(array_values(array_unique($clean)),JSON_THROW_ON_ERROR);$type='json';
  } else {
   if(!is_scalar($value)||!in_array($value,$validOptions[$key],true))api_error('invalid_preference','Preference value is not supported.',422);
   $type=is_bool($value)?'boolean':(is_int($value)?'integer':'string');$value=(string)$value;
  }
  $q=db()->prepare('INSERT INTO user_preferences(user_id,preference_key,preference_value,value_type) VALUES(:uid,:key,:value,:type) ON DUPLICATE KEY UPDATE preference_value=VALUES(preference_value),value_type=VALUES(value_type)');
  $q->execute([':uid'=>$uid,':key'=>$key,':value'=>$value,':type'=>$type]);
 }
 tg_activity($uid,'preferences.update','Updated travel preferences','user',$uid);api_success(['updated'=>true]);
}
api_error('unknown_action','Unsupported workspace action.',400);
