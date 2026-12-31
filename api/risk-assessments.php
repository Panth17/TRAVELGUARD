<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_once BASE_PATH . '/includes/risk-engine.php';

$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$admin = tg_require_admin();
$pdo = db();

function tg_risk_datetime_to_utc(string $value): string
{
    $local = new DateTimeImmutable($value, new DateTimeZone(APP_TIMEZONE));
    return $local->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
}

function tg_risk_input_category(array $row, bool $requireReason = true): array
{
    $code = (string)($row['code'] ?? '');
    $allowed = array_keys(tg_risk_config()['weights']);
    if (!in_array($code, $allowed, true)) api_error('invalid_category', 'An unsupported risk category was supplied.', 422);
    $scoreRaw = $row['score'] ?? null;
    $score = ($scoreRaw === '' || $scoreRaw === null) ? null : filter_var($scoreRaw, FILTER_VALIDATE_FLOAT);
    if ($scoreRaw !== null && $scoreRaw !== '' && ($score === false || !is_finite((float)$score) || (float)$score < 0 || (float)$score > 100)) {
        api_error('invalid_score', 'Each risk score must be a number from 0 to 100.', 422, ['category' => $code]);
    }
    $dataStatus = (string)($row['data_status'] ?? ($score === null ? 'unavailable' : 'available'));
    if (!in_array($dataStatus, ['available','unavailable','stale','invalid'], true)) api_error('invalid_data_status', 'Unsupported category data status.', 422, ['category' => $code]);
    $explanation = trim((string)($row['explanation'] ?? ''));
    $observation = trim((string)($row['observation'] ?? ''));
    $sourceName = trim((string)($row['source_name'] ?? ''));
    $sourceUrl = trim((string)($row['source_url'] ?? ''));
    $sourceNote = trim((string)($row['source_note'] ?? ''));
    $reason = trim((string)($row['unavailable_reason'] ?? ''));
    if (strlen($explanation) > 10000 || strlen($observation) > 10000 || strlen($sourceName) > 180 || strlen($sourceUrl) > 1000 || strlen($sourceNote) > 500 || strlen($reason) > 500) api_error('field_too_long', 'One or more category fields exceed the allowed length.', 422, ['category' => $code]);
    if ($sourceUrl !== '') { $scheme = strtolower((string)parse_url($sourceUrl, PHP_URL_SCHEME)); if (filter_var($sourceUrl, FILTER_VALIDATE_URL) === false || !in_array($scheme, ['http','https'], true) || !parse_url($sourceUrl, PHP_URL_HOST)) api_error('invalid_source_url', 'Source URL must be a valid HTTP or HTTPS URL.', 422, ['category' => $code]); }
    if ($dataStatus === 'available' && $score !== null && $reason !== '') $reason = '';
    $sourceComplete = $sourceName !== '' && (($sourceUrl !== '' && filter_var($sourceUrl, FILTER_VALIDATE_URL) !== false) || $sourceNote !== '');
    $needsReason = $score === null || $dataStatus !== 'available' || $explanation === '' || !$sourceComplete;
    if ($requireReason && $needsReason && $reason === '') api_error('unavailable_reason_required', 'Provide a reason whenever a category score, explanation or source data is incomplete or unavailable.', 422, ['category' => $code]);
    return ['code'=>$code,'score'=>$score === false ? null : ($score === null ? null : round((float)$score, 2)),'data_status'=>$dataStatus,'explanation'=>$explanation,'observation'=>$observation,'source_name'=>$sourceName,'source_url'=>$sourceUrl,'source_note'=>$sourceNote,'unavailable_reason'=>$reason];
}

function tg_risk_categories_for_assessment(PDO $pdo, int $assessmentId): array
{
    $sql = "SELECT c.code,c.name,c.description,rd.category_score AS score,rd.weight_snapshot,rd.data_status,rd.freshness_status,rd.explanation,e.observation,e.source_name,e.source_url,e.source_note,e.unavailable_reason,rd.observed_at FROM risk_assessment_details rd JOIN risk_categories c ON c.id=rd.risk_category_id LEFT JOIN risk_assessment_category_evidence e ON e.risk_assessment_detail_id=rd.id WHERE rd.risk_assessment_id=:id ORDER BY c.display_order";
    $q=$pdo->prepare($sql);$q->execute([':id'=>$assessmentId]);return $q->fetchAll();
}

if ($method === 'GET') {
    if (isset($_GET['destinations'])) {
        $rows=$pdo->query("SELECT id,city,country,status FROM destinations WHERE status<>'archived' ORDER BY country,city")->fetchAll();
        $cats=$pdo->query('SELECT id,code,name,description,display_order FROM risk_categories WHERE is_active=1 ORDER BY display_order')->fetchAll();
        api_success(['destinations'=>$rows,'categories'=>$cats,'weights'=>tg_risk_config()['weights'],'levels'=>tg_risk_config()['levels']]);
    }
    $id=filter_var($_GET['id']??null,FILTER_VALIDATE_INT);
    if ($id) {
        $q=$pdo->prepare('SELECT a.*,d.city,d.country,l.publication_status,l.valid_until,l.created_by,l.updated_by,l.published_at,l.superseded_at,l.updated_at AS lifecycle_updated_at FROM risk_assessments a JOIN destinations d ON d.id=a.destination_id LEFT JOIN risk_assessment_lifecycle l ON l.risk_assessment_id=a.id WHERE a.id=:id LIMIT 1');
        $q->execute([':id'=>$id]);$a=$q->fetch();if(!$a)api_error('assessment_not_found','Risk assessment was not found.',404);
        $a['categories']=tg_risk_categories_for_assessment($pdo,(int)$id);api_success(['assessment'=>$a]);
    }
    $page=max(1,(int)($_GET['page']??1));$limit=filter_var($_GET['limit']??15,FILTER_VALIDATE_INT);$limit=$limit===false?15:max(1,min(50,$limit));$offset=($page-1)*$limit;
    $where=[];$params=[];$effectivePublication="CASE WHEN l.publication_status='published' AND l.valid_until IS NOT NULL AND l.valid_until<UTC_TIMESTAMP() THEN 'expired' ELSE l.publication_status END";
    foreach(['destination_id'=>'a.destination_id','publication_status'=>$effectivePublication,'assessment_status'=>'a.assessment_status'] as $key=>$column){$v=trim((string)($_GET[$key]??''));if($v!==''){$where[]="$column=:{$key}";$params[":{$key}"]=$v;}}
    $qText=trim((string)($_GET['q']??''));if($qText!==''){$where[]='(d.city LIKE :q OR d.country LIKE :q)';$params[':q']='%'.$qText.'%';}
    $whereSql=$where?' WHERE '.implode(' AND ',$where):'';
    $count=$pdo->prepare('SELECT COUNT(*) FROM risk_assessments a JOIN destinations d ON d.id=a.destination_id LEFT JOIN risk_assessment_lifecycle l ON l.risk_assessment_id=a.id'.$whereSql);$count->execute($params);$total=(int)$count->fetchColumn();
    $sql="SELECT a.id,a.destination_id,d.city,d.country,a.assessment_status,a.overall_score,a.risk_level,a.assessed_at,a.summary,{$effectivePublication} AS publication_status,l.valid_until,l.updated_at FROM risk_assessments a JOIN destinations d ON d.id=a.destination_id LEFT JOIN risk_assessment_lifecycle l ON l.risk_assessment_id=a.id".$whereSql.' ORDER BY a.assessed_at DESC,a.id DESC LIMIT :limit OFFSET :offset';$s=$pdo->prepare($sql);foreach($params as $k=>$v)$s->bindValue($k,$v);$s->bindValue(':limit',$limit,PDO::PARAM_INT);$s->bindValue(':offset',$offset,PDO::PARAM_INT);$s->execute();
    api_success(['items'=>$s->fetchAll(),'pagination'=>['page'=>$page,'limit'=>$limit,'total'=>$total,'pages'=>max(1,(int)ceil($total/$limit))]]);
}

if ($method === 'POST') {
    tg_require_csrf();$data=tg_json_input();
    if (($data['action'] ?? '') === 'preview') {
        $input=$data['categories']??null;if(!is_array($input))api_error('categories_required','Category data is required for preview.',422);
        $normalized=[];foreach($input as $row){if(!is_array($row))api_error('invalid_category','Category data is invalid.',422);$item=tg_risk_input_category($row,false);if(isset($normalized[$item['code']]))api_error('duplicate_category','A risk category may only be supplied once.',422);$normalized[$item['code']]=$item;}
        if(array_diff(array_keys(tg_risk_config()['weights']),array_keys($normalized))!==[])api_error('categories_required','Provide all four risk categories.',422);
        $complete=tg_assessment_completeness(array_values($normalized));$calc=tg_weighted_risk_assessment(array_column($normalized,'score','code'),array_column($normalized,'data_status','code'));
        if($complete['status']!=='complete'){$calc['status']=$complete['status'];$calc['overall_score']=null;$calc['risk_level']=null;}
        api_success(['calculation'=>$calc,'complete_categories'=>$complete['complete_categories']]);
    }
    $destinationId=filter_var($data['destination_id']??null,FILTER_VALIDATE_INT);if(!$destinationId)api_error('invalid_destination','Select a valid destination.',422);
    $destination=$pdo->prepare("SELECT id FROM destinations WHERE id=:id AND status<>'archived' LIMIT 1");$destination->execute([':id'=>$destinationId]);if(!$destination->fetchColumn())api_error('destination_not_found','Published destination was not found.',404);
    $assessedAt=trim((string)($data['assessed_at']??''));$validUntil=trim((string)($data['valid_until']??''));$summary=trim((string)($data['summary']??''));
    if($assessedAt===''||strtotime($assessedAt)===false)api_error('invalid_assessed_at','Enter a valid assessment date.',422);
    if($validUntil!==''&&strtotime($validUntil)===false)api_error('invalid_valid_until','Enter a valid validity/expiry date.',422);
    if($validUntil!==''&&strtotime($validUntil)<strtotime($assessedAt))api_error('invalid_validity_range','Validity date cannot be earlier than the assessment date.',422);
    if(strlen($summary)>10000)api_error('summary_too_long','Safety summary is too long.',422);
    $input=$data['categories']??null;if(!is_array($input))api_error('categories_required','All four category records must be supplied.',422);
    $normalized=[];foreach($input as $row){if(!is_array($row))api_error('invalid_category','Category data is invalid.',422);$item=tg_risk_input_category($row);if(isset($normalized[$item['code']]))api_error('duplicate_category','A risk category may only be supplied once.',422);$normalized[$item['code']]=$item;}
    $codes=array_keys(tg_risk_config()['weights']);if(array_diff($codes,array_keys($normalized))!==[])api_error('categories_required','Provide a row for each of the four risk categories.',422);
    $completeness=tg_assessment_completeness(array_values($normalized));$calculation=tg_weighted_risk_assessment(array_column($normalized,'score','code'),array_column($normalized,'data_status','code'));
    if($completeness['status']!=='complete'){$calculation['status']=$completeness['status'];$calculation['overall_score']=null;$calculation['risk_level']=null;}
    $pdo->beginTransaction();
    try{
      $status=$calculation['status']==='complete'?'complete':($calculation['status']==='unavailable'?'failed':'incomplete');
      $s=$pdo->prepare('INSERT INTO risk_assessments(destination_id,assessment_status,overall_score,risk_level,coverage_pct,confidence_pct,assessment_version,summary,assessed_at) VALUES(:did,:status,:score,:level,:coverage,NULL,:version,:summary,:assessed)');
      $s->execute([':did'=>$destinationId,':status'=>$status,':score'=>$calculation['overall_score'],':level'=>$calculation['risk_level'],':coverage'=>round(($completeness['complete_categories']/4)*100,2),':version'=>'manual-v1',':summary'=>$summary?:null,':assessed'=>tg_risk_datetime_to_utc($assessedAt)]);$assessmentId=(int)$pdo->lastInsertId();
      $life=$pdo->prepare("INSERT INTO risk_assessment_lifecycle(risk_assessment_id,publication_status,valid_until,created_by,updated_by) VALUES(:id,'draft',:valid,:created_by,:updated_by)");$life->execute([':id'=>$assessmentId,':valid'=>$validUntil!==''?tg_risk_datetime_to_utc($validUntil):null,':created_by'=>$admin['id'],':updated_by'=>$admin['id']]);
      $catIds=$pdo->query('SELECT code,id FROM risk_categories WHERE is_active=1')->fetchAll(PDO::FETCH_KEY_PAIR);$detail=$pdo->prepare('INSERT INTO risk_assessment_details(risk_assessment_id,risk_category_id,category_score,weight_snapshot,data_status,freshness_status,coverage_pct,confidence_pct,explanation,observed_at) VALUES(:aid,:cid,:score,:weight,:status,:fresh,NULL,NULL,:explanation,:observed)');$evidence=$pdo->prepare('INSERT INTO risk_assessment_category_evidence(risk_assessment_detail_id,observation,source_name,source_url,source_note,unavailable_reason) VALUES(:id,:observation,:source,:url,:note,:reason)');
      foreach(tg_risk_config()['weights'] as $code=>$weight){if(!isset($catIds[$code]))throw new RuntimeException('Required risk category seed is missing.');$row=$normalized[$code];$detail->execute([':aid'=>$assessmentId,':cid'=>$catIds[$code],':score'=>$row['score'],':weight'=>$weight,':status'=>$row['data_status'],':fresh'=>$row['data_status']==='available'?'fresh':($row['data_status']==='stale'?'stale':'unknown'),':explanation'=>$row['explanation']?:null,':observed'=>tg_risk_datetime_to_utc($assessedAt)]);$evidence->execute([':id'=>(int)$pdo->lastInsertId(),':observation'=>$row['observation']?:null,':source'=>$row['source_name']?:null,':url'=>$row['source_url']?:null,':note'=>$row['source_note']?:null,':reason'=>$row['unavailable_reason']?:null]);}
      $pdo->commit();tg_audit('risk_assessment.created','risk_assessment',$assessmentId,'Manual risk assessment saved as draft.');api_success(['id'=>$assessmentId,'assessment_status'=>$status,'calculation'=>$calculation],201);
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();app_log('error','Risk assessment creation failed',['exception'=>get_class($e)]);api_error('assessment_save_failed','The assessment could not be saved. Check required category data and try again.',503);}
}

if ($method === 'PUT') {
    tg_require_csrf();$data=tg_json_input();$id=filter_var($data['id']??null,FILTER_VALIDATE_INT);if(!$id)api_error('invalid_assessment','A valid assessment ID is required.',422);
    $check=$pdo->prepare("SELECT a.destination_id,l.publication_status FROM risk_assessments a JOIN risk_assessment_lifecycle l ON l.risk_assessment_id=a.id WHERE a.id=:id");$check->execute([':id'=>$id]);$existing=$check->fetch();if(!$existing)api_error('assessment_not_found','Assessment was not found.',404);if($existing['publication_status']!=='draft')api_error('assessment_locked','Published, expired and superseded assessments are immutable. Create a new assessment to preserve history.',409);
    $assessedAt=trim((string)($data['assessed_at']??''));$validUntil=trim((string)($data['valid_until']??''));$summary=trim((string)($data['summary']??''));if(strlen($summary)>10000)api_error('summary_too_long','Safety summary is too long.',422);if($assessedAt===''||strtotime($assessedAt)===false)api_error('invalid_assessed_at','Enter a valid assessment date.',422);if($validUntil!==''&&(strtotime($validUntil)===false||strtotime($validUntil)<strtotime($assessedAt)))api_error('invalid_valid_until','Enter a valid expiry date after the assessment date.',422);
    $input=$data['categories']??null;if(!is_array($input))api_error('categories_required','All four category records must be supplied.',422);$normalized=[];foreach($input as $row){$item=tg_risk_input_category((array)$row);$normalized[$item['code']]=$item;}if(array_diff(array_keys(tg_risk_config()['weights']),array_keys($normalized))!==[])api_error('categories_required','Provide all four risk categories.',422);
    $complete=tg_assessment_completeness(array_values($normalized));$calc=tg_weighted_risk_assessment(array_column($normalized,'score','code'),array_column($normalized,'data_status','code'));if($complete['status']!=='complete'){$calc['status']=$complete['status'];$calc['overall_score']=null;$calc['risk_level']=null;}$dbStatus=$calc['status']==='complete'?'complete':($calc['status']==='unavailable'?'failed':'incomplete');
    $pdo->beginTransaction();try{$pdo->prepare('UPDATE risk_assessments SET assessment_status=:status,overall_score=:score,risk_level=:level,coverage_pct=:coverage,summary=:summary,assessed_at=:assessed WHERE id=:id')->execute([':status'=>$dbStatus,':score'=>$calc['overall_score'],':level'=>$calc['risk_level'],':coverage'=>round(($complete['complete_categories']/4)*100,2),':summary'=>$summary?:null,':assessed'=>tg_risk_datetime_to_utc($assessedAt),':id'=>$id]);$pdo->prepare('UPDATE risk_assessment_lifecycle SET valid_until=:valid,updated_by=:uid WHERE risk_assessment_id=:id')->execute([':valid'=>$validUntil!==''?tg_risk_datetime_to_utc($validUntil):null,':uid'=>$admin['id'],':id'=>$id]);$catIds=$pdo->query('SELECT code,id FROM risk_categories WHERE is_active=1')->fetchAll(PDO::FETCH_KEY_PAIR);$q=$pdo->prepare('SELECT id,risk_category_id FROM risk_assessment_details WHERE risk_assessment_id=:id');$q->execute([':id'=>$id]);$details=[];foreach($q->fetchAll() as $r)$details[$r['risk_category_id']]=(int)$r['id'];$upd=$pdo->prepare('UPDATE risk_assessment_details SET category_score=:score,weight_snapshot=:weight,data_status=:status,freshness_status=:fresh,explanation=:explanation,observed_at=:observed WHERE id=:id');$ev=$pdo->prepare('INSERT INTO risk_assessment_category_evidence(risk_assessment_detail_id,observation,source_name,source_url,source_note,unavailable_reason) VALUES(:id,:observation,:source,:url,:note,:reason) ON DUPLICATE KEY UPDATE observation=VALUES(observation),source_name=VALUES(source_name),source_url=VALUES(source_url),source_note=VALUES(source_note),unavailable_reason=VALUES(unavailable_reason)');foreach($normalized as $code=>$row){if(!isset($catIds[$code]))throw new RuntimeException('Required risk category seed is missing.');$cid=(int)$catIds[$code];$did=$details[$cid]??0;if(!$did)throw new RuntimeException('Assessment category detail row is missing.');$upd->execute([':score'=>$row['score'],':weight'=>tg_risk_config()['weights'][$code],':status'=>$row['data_status'],':fresh'=>$row['data_status']==='available'?'fresh':($row['data_status']==='stale'?'stale':'unknown'),':explanation'=>$row['explanation']?:null,':observed'=>tg_risk_datetime_to_utc($assessedAt),':id'=>$did]);$ev->execute([':id'=>$did,':observation'=>$row['observation']?:null,':source'=>$row['source_name']?:null,':url'=>$row['source_url']?:null,':note'=>$row['source_note']?:null,':reason'=>$row['unavailable_reason']?:null]);}$pdo->commit();tg_audit('risk_assessment.updated','risk_assessment',(int)$id,'Draft risk assessment updated.');api_success(['updated'=>true,'assessment_status'=>$dbStatus,'calculation'=>$calc]);}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();app_log('error','Risk assessment update failed',['exception'=>get_class($e)]);api_error('assessment_update_failed','The assessment could not be updated.',503);}
}

if ($method === 'PATCH') {
    tg_require_csrf();$data=tg_json_input();$id=filter_var($data['id']??null,FILTER_VALIDATE_INT);$action=(string)($data['action']??'');if(!$id)api_error('invalid_assessment','A valid assessment ID is required.',422);
    $q=$pdo->prepare('SELECT a.*,l.publication_status,l.valid_until FROM risk_assessments a JOIN risk_assessment_lifecycle l ON l.risk_assessment_id=a.id WHERE a.id=:id FOR UPDATE');$q->execute([':id'=>$id]);$assessment=$q->fetch();if(!$assessment)api_error('assessment_not_found','Assessment was not found.',404);
    if($action==='publish'){
      if($assessment['publication_status']!=='draft')api_error('assessment_locked','Only a draft assessment can be published. Create a new assessment for a new publication.',409);
      $categories=tg_risk_categories_for_assessment($pdo,(int)$id);$complete=tg_assessment_completeness($categories);if($assessment['assessment_status']!=='complete'||$complete['status']!=='complete'||$assessment['overall_score']===null)api_error('assessment_incomplete','Only a complete assessment with four valid, explained and sourced categories can be published.',409,['missing_categories'=>$complete['missing_categories']]);if($assessment['valid_until']!==null&&new DateTimeImmutable((string)$assessment['valid_until'],new DateTimeZone('UTC')) < new DateTimeImmutable('now',new DateTimeZone('UTC')))api_error('assessment_expired','An assessment whose validity date has passed cannot be published.',409);
      $pdo->beginTransaction();try{$pdo->prepare("UPDATE risk_assessment_lifecycle l JOIN risk_assessments a ON a.id=l.risk_assessment_id SET l.publication_status='superseded',l.superseded_at=UTC_TIMESTAMP(),l.updated_by=:uid WHERE a.destination_id=:did AND l.publication_status='published'")->execute([':uid'=>$admin['id'],':did'=>$assessment['destination_id']]);$pdo->prepare("UPDATE risk_assessment_lifecycle SET publication_status='published',published_at=UTC_TIMESTAMP(),updated_by=:uid WHERE risk_assessment_id=:id")->execute([':uid'=>$admin['id'],':id'=>$id]);$pdo->commit();tg_audit('risk_assessment.published','risk_assessment',(int)$id,'Complete manual risk assessment published.');api_success(['published'=>true]);}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    }
    if($action==='expire'||$action==='supersede'){if($action==='expire'&&!in_array($assessment['publication_status'],['published','expired'],true))api_error('assessment_not_published','Only a published assessment can be expired.',409);if($action==='supersede'&&$assessment['publication_status']!=='published')api_error('assessment_not_published','Only a currently published assessment can be superseded.',409);$status=$action==='expire'?'expired':'superseded';$pdo->prepare("UPDATE risk_assessment_lifecycle SET publication_status=:status,superseded_at=IF(:status_check='superseded',UTC_TIMESTAMP(),superseded_at),updated_by=:uid WHERE risk_assessment_id=:id")->execute([':status'=>$status,':status_check'=>$status,':uid'=>$admin['id'],':id'=>$id]);tg_audit('risk_assessment.'.$action,'risk_assessment',(int)$id,'Assessment marked '.$status.'.');api_success(['updated'=>true,'publication_status'=>$status]);}
    api_error('unknown_action','Unsupported assessment action.',400);
}

api_error('method_not_allowed','Method not allowed.',405);
