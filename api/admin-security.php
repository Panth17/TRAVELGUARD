<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_once BASE_PATH . '/includes/security-risk.php';
tg_require_admin();
$method=strtoupper($_SERVER['REQUEST_METHOD']??'GET');
if($method==='GET'){
 $rows=db()->query("SELECT a.*,GROUP_CONCAT(CONCAT(d.city, ', ', d.country) ORDER BY d.city SEPARATOR '; ') destinations FROM security_advisories a LEFT JOIN security_advisory_destinations m ON m.advisory_id=a.id LEFT JOIN destinations d ON d.id=m.destination_id GROUP BY a.id ORDER BY a.updated_at DESC LIMIT 300")->fetchAll();
 $dest=db()->query("SELECT id,city,country FROM destinations WHERE status='published' ORDER BY country,city")->fetchAll();
 api_success(['advisories'=>$rows,'destinations'=>$dest,'provider'=>tg_security_provider_status()]);
}
if($method!=='POST'){header('Allow: GET, POST');api_error('method_not_allowed','Method not allowed.',405);}
tg_require_csrf();tg_rate_limit('security_admin_write',30,3600);
$in=tg_json_input();$action=(string)($in['action']??'save');$id=filter_var($in['id']??null,FILTER_VALIDATE_INT);$id=$id?:null;
if($action==='expire'&&$id){$q=db()->prepare("UPDATE security_advisories SET status='expired',updated_by=:uid,valid_until=LEAST(COALESCE(valid_until,UTC_TIMESTAMP()),UTC_TIMESTAMP()) WHERE id=:id");$q->execute([':uid'=>tg_user()['id']??null,':id'=>$id]);tg_audit('security_advisory_expire','security_advisory',$id,'Security advisory expired by administrator');api_success(['id'=>$id,'status'=>'expired']);}
$required=['destination_area','advisory_title','description','source_organization','source_url','advisory_type','severity','verification_status','valid_until'];
foreach($required as $k){if(!isset($in[$k])||trim((string)$in[$k])==='')api_error('validation_error',"Field {$k} is required.",422);}
$url=filter_var((string)$in['source_url'],FILTER_VALIDATE_URL);if(!$url||!in_array(strtolower((string)parse_url($url,PHP_URL_SCHEME)),['http','https'],true))api_error('validation_error','Source URL must be a valid HTTP(S) URL.',422);
$types=['government_travel_advice','civil_unrest','political_instability','terrorism_security','crime','border_closure','transport_disruption','other'];$severities=['unknown','low','moderate','high','critical'];$verifications=['verified','corroborated','unverified'];
$type=(string)$in['advisory_type'];$severity=(string)$in['severity'];$verification=(string)$in['verification_status'];
if(!in_array($type,$types,true)||!in_array($severity,$severities,true)||!in_array($verification,$verifications,true))api_error('validation_error','Invalid advisory type, severity or verification status.',422);
$level=($in['advisory_level']??'')!==''?(int)$in['advisory_level']:null;if($level!==null&&($level<1||$level>5))api_error('validation_error','Advisory level must be 1–5.',422);
$valid=tg_security_parse_datetime((string)$in['valid_until']);$pub=empty($in['publication_date'])?null:tg_security_parse_datetime((string)$in['publication_date']);if(!$valid||(!empty($in['publication_date'])&&!$pub))api_error('validation_error','Publication or validity date is invalid.',422);
$destIds=$in['destination_ids']??[];if(!is_array($destIds)||count($destIds)>100)api_error('validation_error','Destination association list is invalid.',422);
$status=$action==='publish'?'active':'draft';if($status==='active'&&($severity==='unknown'||$level===null||$pub===null||$verification==='unverified'))api_error('security_incomplete','Publishing requires reviewed severity, level, publication date and verified/corroborated source.',422);
$pdo=db();$pdo->beginTransaction();try{
 $p=[':area'=>substr(trim((string)$in['destination_area']),0,255),':title'=>substr(trim((string)$in['advisory_title']),0,180),':type'=>$type,':severity'=>$severity,':level'=>$level,':description'=>trim((string)$in['description']),':org'=>substr(trim((string)$in['source_organization']),0,180),':url'=>$url,':pub'=>$pub,':valid'=>$valid,':review'=>empty($in['review_date'])?null:$in['review_date'],':verification'=>$verification,':status'=>$status];
 if($id){$p[':id']=$id;$p[':uid']=tg_user()['id']??null;$sql="UPDATE security_advisories SET destination_area=:area,advisory_title=:title,advisory_type=:type,severity=:severity,advisory_level=:level,description=:description,source_organization=:org,source_url=:url,publication_date=:pub,valid_until=:valid,review_date=:review,verification_status=:verification,status=:status,updated_by=:uid,retrieved_at=UTC_TIMESTAMP() WHERE id=:id";}
 else{$p[':created']=tg_user()['id']??null;$p[':updated']=tg_user()['id']??null;$sql="INSERT INTO security_advisories(destination_area,advisory_title,advisory_type,severity,advisory_level,description,source_organization,source_url,publication_date,retrieved_at,valid_until,review_date,verification_status,status,created_by,updated_by) VALUES(:area,:title,:type,:severity,:level,:description,:org,:url,:pub,UTC_TIMESTAMP(),:valid,:review,:verification,:status,:created,:updated)";}
 $st=$pdo->prepare($sql);$st->execute($p);if(!$id)$id=(int)$pdo->lastInsertId();
 $del=$pdo->prepare('DELETE FROM security_advisory_destinations WHERE advisory_id=:id');$del->execute([':id'=>$id]);
 $map=$pdo->prepare("INSERT INTO security_advisory_destinations(advisory_id,destination_id) SELECT :aid,id FROM destinations WHERE id=:did AND status='published'");
 foreach(array_unique(array_map('intval',$destIds)) as $did){if($did>0)$map->execute([':aid'=>$id,':did'=>$did]);}
 if($status==='active'&&!$pdo->query('SELECT COUNT(*) FROM security_advisory_destinations WHERE advisory_id='.(int)$id)->fetchColumn())throw new RuntimeException('At least one published destination must be associated before publishing.');
 $pdo->commit();tg_audit($status==='active'?'security_advisory_publish':'security_advisory_save','security_advisory',$id,'Security advisory '.$status);api_success(['id'=>$id,'status'=>$status]);
}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();app_log('warning','Security advisory save failed',['exception'=>get_class($e),'code'=>(string)$e->getCode(),'message'=>$e->getMessage()]);api_error('security_save_failed','Security advisory could not be saved. Verify its fields and destination associations.',422);}
api_error('invalid_action','Unsupported security action.',400);
