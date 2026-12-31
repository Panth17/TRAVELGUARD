<?php
declare(strict_types=1);
require_once BASE_PATH . '/includes/providers.php';

function tg_security_parse_datetime(string $value): ?string {
    $value=trim($value); if($value==='') return null;
    foreach(['!Y-m-d\\TH:i','!Y-m-d H:i:s','!Y-m-d'] as $format){
        $dt=DateTimeImmutable::createFromFormat($format,$value,new DateTimeZone(date_default_timezone_get()));
        $errors=DateTimeImmutable::getLastErrors();
        if($dt instanceof DateTimeImmutable && ($errors===false || ((int)$errors['warning_count']===0 && (int)$errors['error_count']===0))) return $dt->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    } return null;
}
function tg_security_score(array $a, ?DateTimeImmutable $now=null): array {
    $now=$now??new DateTimeImmutable('now',new DateTimeZone('UTC'));
    if(($a['status']??'')!=='active'||empty($a['valid_until'])) return ['status'=>'incomplete','score'=>null,'level'=>null,'explanation'=>'No currently valid published security advisory is available.'];
    try{$valid=new DateTimeImmutable((string)$a['valid_until'],new DateTimeZone('UTC'));}catch(Throwable $e){return ['status'=>'incomplete','score'=>null,'level'=>null,'explanation'=>'Advisory validity is invalid.'];}
    if($valid<=$now)return ['status'=>'expired','score'=>null,'level'=>null,'explanation'=>'The advisory validity period has ended.'];
    $severity=['low'=>25,'moderate'=>50,'high'=>75,'critical'=>100,'unknown'=>null][$a['severity']??'unknown']??null;
    $level=isset($a['advisory_level'])&&$a['advisory_level']!==null?(int)$a['advisory_level']:null;
    $verification=$a['verification_status']??'unverified';
    if($severity===null||$level===null||$level<1||$level>5||!in_array($verification,['verified','corroborated'],true)) return ['status'=>'incomplete','score'=>null,'level'=>null,'explanation'=>'A score requires reviewed severity, advisory level (1–5), verified or corroborated source status, publication date and valid period.'];
    if(empty($a['publication_date']))return ['status'=>'incomplete','score'=>null,'level'=>null,'explanation'=>'Publication date is required for recency assessment.'];
    try{$pub=new DateTimeImmutable((string)$a['publication_date'],new DateTimeZone('UTC'));}catch(Throwable $e){return ['status'=>'incomplete','score'=>null,'level'=>null,'explanation'=>'Publication date is invalid.'];}
    if($pub>$now->modify('+5 minutes')||$valid<=$pub)return ['status'=>'incomplete','score'=>null,'level'=>null,'explanation'=>'Publication date is future-dated or outside the advisory validity period.'];
    $age=max(0,($now->getTimestamp()-$pub->getTimestamp())/86400);$recency=$age<=7?100:($age<=30?70:($age<=90?40:10));
    $verificationPoints=['verified'=>100,'corroborated'=>60][$verification];
    $base=[1=>20,2=>40,3=>60,4=>80,5=>100][$level];
    $score=(int)round($base*.40+$severity*.35+$recency*.15+$verificationPoints*.10);
    $risk=$score<=25?'low':($score<=50?'moderate':($score<=75?'high':'critical'));
    return ['status'=>'complete','score'=>$score,'level'=>$risk,'explanation'=>"Rule-based security screening: advisory level {$level}/5 (40%), severity {$a['severity']} (35%), publication recency (15%), and source verification (10%). This is not a prediction or official government rating."];
}
function tg_security_for_destination(PDO $pdo,int $destinationId): array {
    $q=$pdo->prepare("SELECT a.* FROM security_advisories a JOIN security_advisory_destinations m ON m.advisory_id=a.id WHERE m.destination_id=:id AND a.status IN ('active','expired') ORDER BY a.updated_at DESC");$q->execute([':id'=>$destinationId]);$rows=$q->fetchAll();
    $pdo->exec("UPDATE security_advisories SET status='expired' WHERE status='active' AND valid_until IS NOT NULL AND valid_until<=UTC_TIMESTAMP()");
    if(!$rows)return ['status'=>'no_active_advisory','score'=>null,'level'=>null,'advisories'=>[],'explanation'=>'No active published security advisory is currently associated with this destination. This does not confirm that the destination is safe.'];
    $scored=[];foreach($rows as $r){$r['assessment']=tg_security_score($r);$scored[]=$r;}
    $valid=array_values(array_filter($scored,static fn($r)=>$r['assessment']['status']==='complete'));
    if(!$valid)return ['status'=>'incomplete','score'=>null,'level'=>null,'advisories'=>$scored,'explanation'=>'Published security advisory information exists, but required reviewed fields are incomplete or expired.'];
    usort($valid,static fn($a,$b)=>($b['assessment']['score']??0)<=>($a['assessment']['score']??0));$best=$valid[0]['assessment'];
    return ['status'=>'current_assessment','score'=>$best['score'],'level'=>$best['level'],'advisories'=>$scored,'explanation'=>$best['explanation']];
}
function tg_security_provider_status(): array {
    $url=trim((string)env('TRAVEL_ADVISORY_API_URL',''));
    $valid=$url!=='' && filter_var($url,FILTER_VALIDATE_URL) && strtolower((string)parse_url($url,PHP_URL_SCHEME))==='https';
    return ['configured'=>$valid,'provider_name'=>$valid?'Configured official advisory endpoint':'No official endpoint configured','note'=>$valid?'Endpoint is configured; response schema and provenance still require verification before any import.':'Manual administrator curation is available. Configure only an official documented HTTPS government endpoint.'];
}
