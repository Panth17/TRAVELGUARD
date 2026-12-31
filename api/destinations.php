<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
$method=strtoupper($_SERVER['REQUEST_METHOD']??'GET');
if($method==='GET'){
    $adminMode=isset($_GET['admin'])&&$_GET['admin']==='1';
    if($adminMode) tg_require_admin();
    $slug=trim((string)($_GET['slug']??'')); $id=filter_var($_GET['id']??null,FILTER_VALIDATE_INT);
    $q=trim((string)($_GET['q']??'')); $country=trim((string)($_GET['country']??'')); $category=trim((string)($_GET['category']??''));
    $status=trim((string)($_GET['status']??'')); $sort=(string)($_GET['sort']??'name');
    $page=max(1,(int)($_GET['page']??1)); $limit=min(50,max(1,(int)($_GET['limit']??12)));
    $where=[]; $params=[];
    if(!$adminMode) $where[]="d.status='published'";
    elseif($status!==''&&in_array($status,['draft','published','archived'],true)){ $where[]='d.status=:status';$params[':status']=$status; }
    if($slug!==''){ $where[]='d.slug=:slug';$params[':slug']=$slug; }
    if($id){$where[]='d.id=:id';$params[':id']=$id;}
    if($q!==''){ $where[]='(d.city LIKE :q OR d.country LIKE :q OR d.region LIKE :q OR d.slug LIKE :q)';$params[':q']='%'.$q.'%'; }
    if($country!==''){ $where[]='d.country=:country';$params[':country']=$country; }
    if($category!==''){ $where[]="EXISTS(SELECT 1 FROM destination_category_map m JOIN destination_categories c ON c.id=m.category_id WHERE m.destination_id=d.id AND c.slug=:category AND c.status='active')";$params[':category']=$category; }
    $whereSql=$where?' WHERE '.implode(' AND ',$where):'';
    $count=db()->prepare('SELECT COUNT(*) FROM destinations d'.$whereSql);$count->execute($params);$total=(int)$count->fetchColumn();
    $order=match($sort){'oldest'=>'d.created_at ASC','newest'=>'d.created_at DESC','country'=>'d.country ASC,d.city ASC','updated'=>'d.updated_at DESC','featured'=>'d.is_featured DESC,d.city ASC',default=>'d.city ASC'};
    $sql="SELECT d.id,d.slug,d.city,d.country,d.country_code,d.region,d.short_description,d.description,d.latitude,d.longitude,d.timezone,d.image_path,d.is_featured,d.status,d.created_at,d.updated_at FROM destinations d{$whereSql} ORDER BY {$order} LIMIT :limit OFFSET :offset";
    $stmt=db()->prepare($sql);foreach($params as $k=>$v)$stmt->bindValue($k,$v);$stmt->bindValue(':limit',$limit,PDO::PARAM_INT);$stmt->bindValue(':offset',($page-1)*$limit,PDO::PARAM_INT);$stmt->execute();$rows=$stmt->fetchAll();
    if($id||$slug!==''){
        if(!$rows)api_error('not_found','Destination not found.',404);
        $dest=$rows[0];$c=db()->prepare('SELECT c.id,c.slug,c.name,c.description,c.status FROM destination_categories c JOIN destination_category_map m ON m.category_id=c.id WHERE m.destination_id=:id ORDER BY c.name');$c->execute([':id'=>$dest['id']]);$dest['categories']=$c->fetchAll();
        api_success(['destination'=>$dest]);
    }
    foreach($rows as &$row){$c=db()->prepare('SELECT c.id,c.slug,c.name FROM destination_categories c JOIN destination_category_map m ON m.category_id=c.id WHERE m.destination_id=:id ORDER BY c.name');$c->execute([':id'=>$row['id']]);$row['categories']=$c->fetchAll();}unset($row);
    api_success(['items'=>$rows,'pagination'=>['page'=>$page,'limit'=>$limit,'total'=>$total,'pages'=>(int)ceil($total/$limit)]]);
}
tg_method('POST','PUT','PATCH','DELETE');tg_require_admin();tg_require_csrf();$data=tg_json_input();
$optional=function(string $key,int $max)use($data):?string{$v=validate_string($data[$key]??null,$key,0,$max,false);if(!$v['valid'])api_error('validation_failed',$v['error']['message'],422);return $v['value'];};
$validateCoordinates=function(string $key,float $min,float $max)use($data):?float{if(!array_key_exists($key,$data)||$data[$key]==='')return null;if(!is_numeric($data[$key])||(float)$data[$key]<$min||(float)$data[$key]>$max)api_error('invalid_coordinates',ucfirst($key).' is outside the permitted range.',422);return (float)$data[$key];};
if($method==='POST'){
    $city=validate_string($data['city']??null,'City',1,160,true);$country=validate_string($data['country']??null,'Country',1,160,true);$slug=validate_string($data['slug']??null,'Slug',2,180,true);
    if(!$city['valid']||!$country['valid']||!$slug['valid']||preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$slug['value'])!==1)api_error('validation_failed','Valid city, country and URL slug are required.',422);
    $lat=$validateCoordinates('latitude',-90,90);$lng=$validateCoordinates('longitude',-180,180);if(($lat===null)!==($lng===null))api_error('invalid_coordinates','Provide both latitude and longitude, or leave both empty.',422);
    $dup=db()->prepare('SELECT id FROM destinations WHERE slug=:slug LIMIT 1');$dup->execute([':slug'=>$slug['value']]);if($dup->fetchColumn())api_error('duplicate_slug','That destination slug is already in use.',409);
    $image=$optional('image_path',500);if($image!==null&&preg_match('~^[A-Za-z0-9._-]+\.(?:jpg|jpeg|png|webp)$~iD',$image)!==1)api_error('invalid_image','Invalid destination image path.',422);
    $status=$data['status']??'draft';if(!in_array($status,['draft','published'],true))api_error('invalid_status','New destinations can be draft or published.',422);
    $stmt=db()->prepare("INSERT INTO destinations(slug,city,country,country_code,region,short_description,description,latitude,longitude,timezone,image_path,is_featured,status) VALUES(:slug,:city,:country,:cc,:region,:short,:description,:lat,:lng,:tz,:image,:featured,:status)");
    $stmt->execute([':slug'=>$slug['value'],':city'=>$city['value'],':country'=>$country['value'],':cc'=>$optional('country_code',2),':region'=>$optional('region',120),':short'=>$optional('short_description',500),':description'=>$optional('description',10000),':lat'=>$lat,':lng'=>$lng,':tz'=>$optional('timezone',80),':image'=>$image,':featured'=>!empty($data['is_featured'])?1:0,':status'=>$status]);
    $id=(int)db()->lastInsertId();tg_audit('destination.create','destination',$id,'Destination created');api_success(['id'=>$id],201);
}
$id=filter_var($data['id']??$_GET['id']??null,FILTER_VALIDATE_INT);if(!$id)api_error('invalid_id','A valid destination ID is required.',422);
$exists=db()->prepare('SELECT id FROM destinations WHERE id=:id');$exists->execute([':id'=>$id]);if(!$exists->fetchColumn())api_error('not_found','Destination not found.',404);
if($method==='DELETE'){
    db()->prepare("UPDATE destinations SET status='archived' WHERE id=:id")->execute([':id'=>$id]);tg_audit('destination.archive','destination',(int)$id,'Destination archived; record retained for relational integrity');api_success(['archived'=>true]);
}
$allowed=['slug','city','country','country_code','region','short_description','description','latitude','longitude','timezone','image_path','is_featured','status'];$sets=[];$params=[':id'=>$id];
foreach($allowed as $key){if(!array_key_exists($key,$data))continue;$value=$data[$key];
 if($key==='slug'){$v=validate_string($value,'Slug',2,180,true);if(!$v['valid']||preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$v['value'])!==1)api_error('validation_failed','Enter a valid URL slug.',422);$dup=db()->prepare('SELECT id FROM destinations WHERE slug=:slug AND id<>:id LIMIT 1');$dup->execute([':slug'=>$v['value'],':id'=>$id]);if($dup->fetchColumn())api_error('duplicate_slug','That destination slug is already in use.',409);$value=$v['value'];}
 elseif(in_array($key,['city','country'],true)){$v=validate_string($value,$key,1,160,true);if(!$v['valid'])api_error('validation_failed',$v['error']['message'],422);$value=$v['value'];}
 elseif($key==='status'){if(!in_array($value,['draft','published','archived'],true))api_error('invalid_status','Unsupported destination status.',422);}
 elseif($key==='latitude'){if($value===''||$value===null)$value=null;elseif(!is_numeric($value)||(float)$value < -90||(float)$value>90)api_error('invalid_coordinates','Latitude must be between -90 and 90.',422);else $value=(float)$value;}
 elseif($key==='longitude'){if($value===''||$value===null)$value=null;elseif(!is_numeric($value)||(float)$value < -180||(float)$value>180)api_error('invalid_coordinates','Longitude must be between -180 and 180.',422);else $value=(float)$value;}
 elseif($key==='image_path'){if($value!==null&&$value!==''&&(!is_string($value)||preg_match('~^[A-Za-z0-9._-]+\.(?:jpg|jpeg|png|webp)$~iD',$value)!==1||!is_file(BASE_PATH.'/assets/img/travel/'.$value)))api_error('invalid_image','Choose a valid uploaded destination image.',422);$value=$value?:null;}
 elseif($key==='is_featured'){$value=!empty($value)?1:0;}
 else{$max=match($key){'country_code'=>2,'region'=>120,'short_description'=>500,'description'=>10000,'timezone'=>80,default=>500};if($value==='')$value=null;elseif($value!==null){$v=validate_string($value,$key,0,$max,false);if(!$v['valid'])api_error('validation_failed',$v['error']['message'],422);$value=$v['value'];}}
 $sets[]="`{$key}`=:{$key}";$params[":{$key}"]=$value;
}
if(isset($data['latitude']) xor isset($data['longitude']))api_error('invalid_coordinates','Latitude and longitude must be updated together.',422);
if(!$sets)api_error('no_changes','No supported fields were supplied.',422);
$q=db()->prepare('UPDATE destinations SET '.implode(',',$sets).' WHERE id=:id');$q->execute($params);tg_audit('destination.update','destination',(int)$id,'Destination updated');api_success(['updated'=>true]);
