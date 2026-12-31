<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/bootstrap.php';
require_once BASE_PATH.'/includes/health.php';
tg_require_admin();
$method=strtoupper($_SERVER['REQUEST_METHOD']??'GET');
if($method==='GET'){
 $rows=db()->query("SELECT a.id,a.disease_name,a.destination_area,a.severity,a.advisory_level,a.confirmation_status,a.status,a.publication_date,a.retrieved_at,a.valid_until,a.source_organization,a.source_url,a.description,a.review_date,GROUP_CONCAT(CONCAT(d.city,', ',d.country) ORDER BY d.city SEPARATOR '; ') destinations FROM health_advisories a LEFT JOIN health_advisory_destinations m ON m.advisory_id=a.id LEFT JOIN destinations d ON d.id=m.destination_id GROUP BY a.id ORDER BY a.updated_at DESC LIMIT 300")->fetchAll();
 $dest=db()->query("SELECT id,city,country FROM destinations WHERE status='published' ORDER BY country,city")->fetchAll();
 $sync=db()->query("SELECT * FROM health_sync_state WHERE provider_code='who_outbreak_news' LIMIT 1")->fetch()?:null;
 api_success(['advisories'=>$rows,'destinations'=>$dest,'sync'=>$sync,'provider'=>['name'=>'WHO Disease Outbreak News','url'=>TG_HEALTH_PROVIDER_URL,'automated'=>'WHO documented JSON API imports records as drafts for administrator review.']]);
}
if($method!=='POST'){header('Allow: GET, POST');api_error('method_not_allowed','Method not allowed.',405);}
tg_require_csrf();tg_rate_limit('health_admin_write',30,3600);$input=tg_json_input();$action=(string)($input['action']??'save');
if($action==='refresh'){
 $r=tg_health_sync_who(true);if(empty($r['ok']))api_error('health_refresh_failed','WHO refresh failed or was skipped. Check provider status and application logs.',502,$r);tg_audit('health_provider_refresh','data_source',null,'WHO advisory feed refresh');api_success($r);
}
$id=filter_var($input['id']??null,FILTER_VALIDATE_INT);$id=$id?:null;
if($action==='expire'&&$id){$q=db()->prepare("UPDATE health_advisories SET status='expired',updated_by=:uid,valid_until=LEAST(COALESCE(valid_until,UTC_TIMESTAMP()),UTC_TIMESTAMP()) WHERE id=:id");$q->execute([':uid'=>tg_user()['id']??null,':id'=>$id]);tg_audit('health_advisory_expire','health_advisory',$id,'Advisory expired by administrator');api_success(['id'=>$id,'status'=>'expired']);}
$required=['destination_area','disease_name','description','source_organization','source_url','severity','confirmation_status','valid_until'];foreach($required as $key){if(!isset($input[$key])||trim((string)$input[$key])==='')api_error('validation_error',"Field {$key} is required.",422);}
$sourceUrl=filter_var((string)$input['source_url'],FILTER_VALIDATE_URL);if(!$sourceUrl||!in_array(strtolower((string)parse_url($sourceUrl,PHP_URL_SCHEME)),['http','https'],true))api_error('validation_error','Source URL must be a valid HTTP(S) URL.',422);
$severity=(string)$input['severity'];$confirm=(string)$input['confirmation_status'];if(!in_array($severity,['unknown','low','moderate','high','critical'],true)||!in_array($confirm,['confirmed','potential','unconfirmed'],true))api_error('validation_error','Invalid severity or confirmation status.',422);
$level=isset($input['advisory_level'])&&$input['advisory_level']!==''?(int)$input['advisory_level']:null;if($level!==null&&($level<1||$level>5))api_error('validation_error','Advisory level must be 1–5.',422);
$valid=tg_health_parse_datetime((string)$input['valid_until']);$pub=empty($input['publication_date'])?null:tg_health_parse_datetime((string)$input['publication_date']);if($valid===null||(!empty($input['publication_date'])&&$pub===null))api_error('validation_error','Publication or validity date is invalid.',422);
$destIds=$input['destination_ids']??[];if(!is_array($destIds)||count($destIds)>100)api_error('validation_error','Destination association list is invalid.',422);
$status=($action==='publish')?'active':'draft';if($status==='active'&&($severity==='unknown'||$level===null||$pub===null))api_error('health_incomplete','Publishing requires a reviewed severity, advisory level and publication date.',422);
$pdo=db();$pdo->beginTransaction();try{
 $params=[':area'=>substr(trim((string)$input['destination_area']),0,255),':name'=>substr(trim((string)$input['disease_name']),0,180),':severity'=>$severity,':level'=>$level,':description'=>trim((string)$input['description']),':org'=>substr(trim((string)$input['source_organization']),0,180),':url'=>$sourceUrl,':pub'=>$pub,':valid'=>$valid,':review'=>empty($input['review_date'])?null:$input['review_date'],':confirm'=>$confirm,':status'=>$status,':created'=>tg_user()['id']??null,':updated'=>tg_user()['id']??null];
 if($id){unset($params[':created']);$params[':id']=$id;$params[':uid']=tg_user()['id']??null;$sql="UPDATE health_advisories SET destination_area=:area,disease_name=:name,severity=:severity,advisory_level=:level,description=:description,source_organization=:org,source_url=:url,publication_date=:pub,valid_until=:valid,review_date=:review,confirmation_status=:confirm,status=:status,updated_by=:uid,retrieved_at=UTC_TIMESTAMP() WHERE id=:id";}else{$sql="INSERT INTO health_advisories(destination_area,disease_name,severity,advisory_level,description,source_organization,source_url,publication_date,retrieved_at,valid_until,review_date,confirmation_status,status,created_by,updated_by) VALUES(:area,:name,:severity,:level,:description,:org,:url,:pub,UTC_TIMESTAMP(),:valid,:review,:confirm,:status,:created,:updated)";}
 $st=$pdo->prepare($sql);$st->execute($params);if(!$id)$id=(int)$pdo->lastInsertId();
 $pdo->prepare('DELETE FROM health_advisory_destinations WHERE advisory_id=:id')->execute([':id'=>$id]);$map=$pdo->prepare('INSERT INTO health_advisory_destinations(advisory_id,destination_id) SELECT :aid,id FROM destinations WHERE id=:did AND status=\'published\'');foreach(array_unique(array_map('intval',$destIds)) as $did){if($did>0)$map->execute([':aid'=>$id,':did'=>$did]);}
 if($status==='active'&&!$pdo->query('SELECT COUNT(*) FROM health_advisory_destinations WHERE advisory_id='.(int)$id)->fetchColumn())throw new RuntimeException('At least one published destination must be associated before publishing.');
 $pdo->commit();tg_audit($status==='active'?'health_advisory_publish':'health_advisory_save','health_advisory',$id,'Health advisory '.$status);api_success(['id'=>$id,'status'=>$status]);
}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();app_log('warning','Health advisory save failed',['exception'=>get_class($e)]);api_error('health_save_failed','Health advisory could not be saved. Verify its fields and destination associations.',422);}
api_error('invalid_action','Unsupported health action.',400);
