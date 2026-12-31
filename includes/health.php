<?php
declare(strict_types=1);
require_once BASE_PATH . '/includes/providers.php';

const TG_HEALTH_PROVIDER_CODE = 'who_outbreak_news';
const TG_HEALTH_PROVIDER_URL = 'https://www.who.int/api/news/diseaseoutbreaknews';
const TG_HEALTH_TTL_SECONDS = 3600;


function tg_health_parse_datetime(string $value): ?string {
    $value=trim($value); if($value==='') return null;
    $formats=['!Y-m-d\TH:i','!Y-m-d H:i:s','!Y-m-d'];
    foreach($formats as $format){$dt=DateTimeImmutable::createFromFormat($format,$value,new DateTimeZone(date_default_timezone_get()));$errors=DateTimeImmutable::getLastErrors();if($dt instanceof DateTimeImmutable && ($errors===false || ((int)$errors['warning_count']===0 && (int)$errors['error_count']===0))) return $dt->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');}
    return null;
}

function tg_health_score(array $advisory, ?DateTimeImmutable $now = null): array {
    $now = $now ?? new DateTimeImmutable('now', new DateTimeZone('UTC'));
    if (($advisory['status'] ?? '') !== 'active' || empty($advisory['valid_until'])) return ['status'=>'incomplete','score'=>null,'level'=>null,'explanation'=>'No currently valid published advisory is available.'];
    try { $valid = new DateTimeImmutable((string)$advisory['valid_until'], new DateTimeZone('UTC')); } catch(Throwable $e) { return ['status'=>'incomplete','score'=>null,'level'=>null,'explanation'=>'Advisory validity is invalid.']; }
    if ($valid <= $now) return ['status'=>'expired','score'=>null,'level'=>null,'explanation'=>'The advisory validity period has ended.'];
    $severity = ['low'=>25,'moderate'=>50,'high'=>75,'critical'=>100,'unknown'=>null][$advisory['severity'] ?? 'unknown'] ?? null;
    $level = isset($advisory['advisory_level']) && $advisory['advisory_level'] !== null ? (int)$advisory['advisory_level'] : null;
    $confirmed = $advisory['confirmation_status'] ?? 'unconfirmed';
    if ($severity === null || $level === null || $level < 1 || $level > 5 || !in_array($confirmed,['confirmed','potential','unconfirmed'],true)) return ['status'=>'incomplete','score'=>null,'level'=>null,'explanation'=>'A score requires a reviewed severity, official advisory level (1–5), confirmation status and valid period.'];
    $base = [1=>20,2=>40,3=>60,4=>80,5=>100][$level];
    $recency = null;
    if (!empty($advisory['publication_date'])) {
        try { $published = new DateTimeImmutable((string)$advisory['publication_date'], new DateTimeZone('UTC')); if($published>$now->modify('+5 minutes') || $valid<=$published) return ['status'=>'incomplete','score'=>null,'level'=>null,'explanation'=>'Publication date is future-dated or falls outside the advisory validity period.']; $age=max(0,($now->getTimestamp()-$published->getTimestamp())/86400); $recency=$age<=7?100:($age<=30?70:($age<=90?40:10)); } catch(Throwable $e) { return ['status'=>'incomplete','score'=>null,'level'=>null,'explanation'=>'Publication date is invalid; recency cannot be assessed.']; }
    } else return ['status'=>'incomplete','score'=>null,'level'=>null,'explanation'=>'Publication date is required to assess advisory recency.'];
    $confirmation = ['confirmed'=>100,'potential'=>50,'unconfirmed'=>0][$confirmed];
    $score = min(100, (int)round($base*0.40 + $severity*0.35 + $recency*0.15 + $confirmation*0.10));
    $risk = $score < 25 ? 'low' : ($score < 50 ? 'moderate' : ($score < 75 ? 'high' : 'critical'));
    return ['status'=>'complete','score'=>$score,'level'=>$risk,'explanation'=>"Rule-based health screening: advisory level {$level}/5 (40%), severity {$advisory['severity']} (35%), publication recency (15%), and confirmation status (10%). This is not a clinical risk estimate."];
}

function tg_health_extract_who_items(array $data): array {
    $items=$data['value']??$data['Items']??$data['items']??(array_is_list($data)?$data:null);
    if(!is_array($items)) throw new RuntimeException('provider_unexpected_schema');
    return $items;
}

function tg_health_normalize_who_item(array $item): ?array {
    $title = trim(strip_tags((string)($item['Title'] ?? $item['title'] ?? $item['Overview'] ?? '')));
    $summary = trim(strip_tags((string)($item['Summary'] ?? $item['summary'] ?? '')));
    $overview = $summary !== '' ? $summary : trim(strip_tags((string)($item['Overview'] ?? $item['Description'] ?? $item['description'] ?? '')));
    $overview = html_entity_decode($overview, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $urlName = trim((string)($item['UrlName'] ?? $item['urlName'] ?? ''));
    $id = trim((string)($item['Id'] ?? $item['id'] ?? $item['DonId'] ?? $item['donId'] ?? $urlName));
    $pub = $item['PublicationDate'] ?? $item['publicationDate'] ?? null;
    if ($title === '' || $id === '' || $overview === '') return null;
    $date = null;
    if (is_string($pub) && $pub !== '') { try { $date=(new DateTimeImmutable($pub))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'); } catch(Throwable $e) { $date=null; } }
    $candidate = (string)($item['ItemDefaultUrl'] ?? $item['Url'] ?? '');
    if ($candidate !== '' && str_starts_with($candidate, '/')) $candidate = 'https://www.who.int'.$candidate;
    $url = $urlName !== '' ? 'https://www.who.int/emergencies/disease-outbreak-news/item/'.$urlName : (filter_var($candidate, FILTER_VALIDATE_URL) ? $candidate : 'https://www.who.int/emergencies/disease-outbreak-news/');
    return ['external_key'=>substr($id,0,190),'title'=>substr($title,0,180),'description'=>substr($overview,0,20000),'publication_date'=>$date,'source_url'=>$url,'raw'=>$item];
}

function tg_health_sync_who(bool $force=false): array {
    $pdo=db(); $lock=$pdo->query("SELECT GET_LOCK('travelguard_health_who_sync',0)")->fetchColumn();
    if ((int)$lock !== 1) return ['ok'=>false,'skipped'=>true,'reason'=>'sync_already_running','seen'=>0,'imported'=>0];
    $result=['ok'=>false,'seen'=>0,'imported'=>0,'skipped'=>0];
    try {
        $pdo->exec("UPDATE health_advisories SET status='expired' WHERE status='active' AND valid_until IS NOT NULL AND valid_until<=UTC_TIMESTAMP()");
        $state=$pdo->prepare('SELECT last_success_at FROM health_sync_state WHERE provider_code=:code');$state->execute([':code'=>TG_HEALTH_PROVIDER_CODE]);$last=$state->fetchColumn();
        if (!$force && $last && strtotime((string)$last.' UTC') > time()-TG_HEALTH_TTL_SECONDS) return ['ok'=>true,'skipped'=>true,'reason'=>'refresh_not_due','seen'=>0,'imported'=>0];
        $url=TG_HEALTH_PROVIDER_URL.'?$orderby=PublicationDate%20desc&$top=50';
        if($force){$cached=tg_http_get($url,['Accept: application/json'],15);if(!empty($cached['ok']))tg_provider_cache_set(TG_HEALTH_PROVIDER_CODE,hash('sha256',$url),$cached['data'],TG_HEALTH_TTL_SECONDS);}else{$cached=tg_provider_cached_fetch(TG_HEALTH_PROVIDER_CODE,$url,TG_HEALTH_TTL_SECONDS,['Accept: application/json']);}
        if (empty($cached['ok'])) throw new RuntimeException((string)($cached['error']??'provider_unavailable'));
        $data=$cached['data']; $items=tg_health_extract_who_items($data);
        $result['seen']=count($items);
        $pdo->beginTransaction();
        $insert=$pdo->prepare("INSERT INTO health_advisories(external_key,destination_area,disease_name,severity,description,source_organization,source_url,publication_date,retrieved_at,review_date,confirmation_status,status,raw_metadata_json) VALUES(:key,'Unreviewed — geographic relevance not confirmed',:title,'unknown',:description,'World Health Organization',:url,:published,UTC_TIMESTAMP(),DATE_ADD(UTC_DATE(),INTERVAL 7 DAY),'unconfirmed','draft',:raw) ON DUPLICATE KEY UPDATE disease_name=VALUES(disease_name),description=VALUES(description),source_url=VALUES(source_url),publication_date=VALUES(publication_date),retrieved_at=VALUES(retrieved_at),raw_metadata_json=VALUES(raw_metadata_json)");
        foreach ($items as $item) { if (!is_array($item)) { $result['skipped']++; continue; } $n=tg_health_normalize_who_item($item); if (!$n) { $result['skipped']++; continue; } $insert->execute([':key'=>$n['external_key'],':title'=>$n['title'],':description'=>$n['description'],':url'=>$n['source_url'],':published'=>$n['publication_date'],':raw'=>json_encode($n['raw'],JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE)]); if ($insert->rowCount()>0) $result['imported']++; }
        $pdo->commit(); $result['ok']=true;
        $log=['ok'=>true,'http_status'=>$cached['http_status']??200,'data'=>$data]; tg_log_provider(TG_HEALTH_PROVIDER_CODE,null,'health',$log,$result['imported']); if($result['skipped']>0){$src=$pdo->prepare('SELECT id,risk_category_id FROM data_sources WHERE code=:code LIMIT 1');$src->execute([':code'=>TG_HEALTH_PROVIDER_CODE]);$source=$src->fetch();if($source){$partial=$pdo->prepare("INSERT INTO data_source_logs(data_source_id,risk_category_id,result_status,http_status,retrieved_at,fresh_until,records_count,error_code,error_summary,response_sha256) VALUES(:sid,:category,'partial',200,UTC_TIMESTAMP(),DATE_ADD(UTC_TIMESTAMP(),INTERVAL 1 HOUR),:count,'records_skipped','Some WHO items did not contain the required documented fields.',:hash)");$partial->execute([':sid'=>$source['id'],':category'=>$source['risk_category_id'],':count'=>$result['skipped'],':hash'=>hash('sha256',json_encode($data,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE))]);}}
        $up=$pdo->prepare("INSERT INTO health_sync_state(provider_code,last_attempt_at,last_success_at,last_error_code,last_error_summary,last_records_seen,last_records_imported,consecutive_failures) VALUES(:code,UTC_TIMESTAMP(),UTC_TIMESTAMP(),NULL,NULL,:seen,:imported,0) ON DUPLICATE KEY UPDATE last_attempt_at=VALUES(last_attempt_at),last_success_at=VALUES(last_success_at),last_error_code=NULL,last_error_summary=NULL,last_records_seen=VALUES(last_records_seen),last_records_imported=VALUES(last_records_imported),consecutive_failures=0");$up->execute([':code'=>TG_HEALTH_PROVIDER_CODE,':seen'=>$result['seen'],':imported'=>$result['imported']]);
        return $result;
    } catch(Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $result['error']='provider_refresh_failed';
        $up=$pdo->prepare("INSERT INTO health_sync_state(provider_code,last_attempt_at,last_error_code,last_error_summary,consecutive_failures) VALUES(:code,UTC_TIMESTAMP(),:err,'WHO source refresh failed; see application logs.',1) ON DUPLICATE KEY UPDATE last_attempt_at=VALUES(last_attempt_at),last_error_code=VALUES(last_error_code),last_error_summary=VALUES(last_error_summary),consecutive_failures=consecutive_failures+1");$up->execute([':code'=>TG_HEALTH_PROVIDER_CODE,':err'=>substr($e->getMessage(),0,80)]);
        tg_log_provider(TG_HEALTH_PROVIDER_CODE,null,'health',['ok'=>false,'error'=>'provider_refresh_failed']); app_log('warning','Health provider refresh failed',['exception'=>get_class($e)]); return $result;
    } finally { $pdo->query("SELECT RELEASE_LOCK('travelguard_health_who_sync')"); }
}

function tg_health_for_destination(PDO $pdo,int $destinationId): array {
    $q=$pdo->prepare("SELECT a.* FROM health_advisories a JOIN health_advisory_destinations m ON m.advisory_id=a.id WHERE m.destination_id=:id AND a.status='active' AND a.valid_until>UTC_TIMESTAMP() ORDER BY a.publication_date DESC,a.updated_at DESC");$q->execute([':id'=>$destinationId]);$rows=$q->fetchAll();
    if (!$rows) { $sync=$pdo->query("SELECT last_success_at,last_error_code FROM health_sync_state WHERE provider_code='who_outbreak_news' LIMIT 1")->fetch(); $expired=$pdo->prepare("SELECT COUNT(*) FROM health_advisories a JOIN health_advisory_destinations m ON m.advisory_id=a.id WHERE m.destination_id=:id AND (a.status='expired' OR (a.status='active' AND a.valid_until<=UTC_TIMESTAMP()))");$expired->execute([':id'=>$destinationId]); if ((int)$expired->fetchColumn()>0) return ['status'=>'expired','score'=>null,'level'=>null,'advisories'=>[],'explanation'=>'Previously published health advisory data has expired; no current score is available.']; if (!$sync || empty($sync['last_success_at']) || !empty($sync['last_error_code']) || strtotime((string)$sync['last_success_at'].' UTC') < time()-10800) return ['status'=>'unavailable','score'=>null,'level'=>null,'advisories'=>[],'explanation'=>'No successful health source synchronization is recorded.']; return ['status'=>'no_active_advisory','score'=>null,'level'=>null,'advisories'=>[],'explanation'=>'No active published health advisory is currently associated with this destination. This does not confirm that the destination is free of health risks.']; }
    $scored=[]; foreach($rows as $row){$score=tg_health_score($row);$row['assessment']=$score;$scored[]=$row;}
    $valid=array_values(array_filter($scored,static fn($r)=>$r['assessment']['status']==='complete'));
    if (!$valid) return ['status'=>'incomplete','score'=>null,'level'=>null,'advisories'=>$scored,'explanation'=>'Published advisory information exists, but required assessment fields are incomplete.'];
    usort($valid,static fn($a,$b)=>($b['assessment']['score']??0)<=>($a['assessment']['score']??0));
    $best=$valid[0]['assessment'];return ['status'=>'current_assessment','score'=>$best['score'],'level'=>$best['level'],'advisories'=>$scored,'explanation'=>$best['explanation']];
}
