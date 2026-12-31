<?php
declare(strict_types=1);
function tg_provider_config(): array {
 return [
  'weather'=>['code'=>'open_meteo_weather','name'=>'Open-Meteo','configured'=>true,'requires_key'=>false,'url'=>'https://api.open-meteo.com/v1/forecast'],
  'health'=>['code'=>'who_outbreak_news','name'=>'WHO Disease Outbreak News','configured'=>true,'requires_key'=>false,'url'=>'https://www.who.int/api/news/diseaseoutbreaknews'],
  'political'=>['code'=>'government_advisories','name'=>'Official government travel advisory','configured'=>(bool)env('TRAVEL_ADVISORY_API_URL'),'requires_key'=>false,'url'=>env('TRAVEL_ADVISORY_API_URL')],
  'disaster'=>['code'=>'usgs_earthquakes','name'=>'USGS Earthquake Catalog','configured'=>true,'requires_key'=>false,'url'=>'https://earthquake.usgs.gov/fdsnws/event/1/query'],
 ];
}
function tg_http_get(string $url,array $headers=[],int $timeout=8): array {
 if(!function_exists('curl_init')) return ['ok'=>false,'error'=>'curl_extension_missing'];
 $ch=curl_init($url);curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>4,CURLOPT_TIMEOUT=>$timeout,CURLOPT_HTTPHEADER=>$headers,CURLOPT_USERAGENT=>'TRAVELGUARD/1.0 (+local travel safety application)']);
 $body=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);$err=curl_errno($ch);curl_close($ch);
 if($body===false||$err!==0)return ['ok'=>false,'error'=>'transport_error'];
 if($status<200||$status>=300)return ['ok'=>false,'error'=>'http_error','http_status'=>$status];
 $json=json_decode($body,true);if(!is_array($json))return ['ok'=>false,'error'=>'invalid_json','http_status'=>$status];
 return ['ok'=>true,'http_status'=>$status,'data'=>$json,'retrieved_at'=>gmdate('Y-m-d H:i:s')];
}
function tg_log_provider(string $code,?int $destinationId,string $category,array $result,int $records=0): void {
 try {
  $q=db()->prepare('SELECT id,risk_category_id FROM data_sources WHERE code=:code LIMIT 1');$q->execute([':code'=>$code]);$src=$q->fetch();if(!$src)return;
  $s=db()->prepare('INSERT INTO data_source_logs(data_source_id,destination_id,risk_category_id,result_status,http_status,retrieved_at,fresh_until,records_count,error_code,error_summary,response_sha256) VALUES(:source,:destination,:category,:status,:http,UTC_TIMESTAMP(),DATE_ADD(UTC_TIMESTAMP(),INTERVAL 30 MINUTE),:records,:error,:summary,:hash)');
  $s->execute([':source'=>$src['id'],':destination'=>$destinationId,':category'=>$src['risk_category_id'],':status'=>!empty($result['ok'])?'success':'failed',':http'=>$result['http_status']??null,':records'=>$records,':error'=>$result['error']??null,':summary'=>!empty($result['ok'])?null:'Provider retrieval unavailable',':hash'=>!empty($result['ok'])?hash('sha256',json_encode($result['data'],JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE)):null]);
 } catch(Throwable $e){app_log('warning','Provider log write failed',['code'=>$code,'exception'=>get_class($e)]);}
}

function tg_provider_cache_get(string $code,string $key): ?array {
 try{
  $q=db()->prepare('SELECT payload_json,retrieved_at FROM provider_cache c JOIN data_sources s ON s.id=c.data_source_id WHERE s.code=:code AND c.cache_key=:key AND c.expires_at>UTC_TIMESTAMP() LIMIT 1');
  $q->execute([':code'=>$code,':key'=>$key]);$row=$q->fetch();if(!$row)return null;
  $data=json_decode($row['payload_json'],true);return is_array($data)?['data'=>$data,'retrieved_at'=>$row['retrieved_at']]:null;
 }catch(Throwable $e){return null;}
}
function tg_provider_cache_set(string $code,string $key,array $data,int $ttl): void {
 try{
  $q=db()->prepare('SELECT id FROM data_sources WHERE code=:code LIMIT 1');$q->execute([':code'=>$code]);$sid=$q->fetchColumn();if(!$sid)return;
  $json=json_encode($data,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
  $s=db()->prepare('INSERT INTO provider_cache(data_source_id,cache_key,payload_json,payload_sha256,retrieved_at,expires_at) VALUES(:sid,:key,:json,:hash,UTC_TIMESTAMP(),DATE_ADD(UTC_TIMESTAMP(),INTERVAL :ttl SECOND)) ON DUPLICATE KEY UPDATE payload_json=VALUES(payload_json),payload_sha256=VALUES(payload_sha256),retrieved_at=VALUES(retrieved_at),expires_at=VALUES(expires_at)');
  $s->bindValue(':sid',(int)$sid,PDO::PARAM_INT);$s->bindValue(':key',$key);$s->bindValue(':json',$json);$s->bindValue(':hash',hash('sha256',$json));$s->bindValue(':ttl',$ttl,PDO::PARAM_INT);$s->execute();
 }catch(Throwable $e){app_log('warning','Provider cache write failed',['code'=>$code,'exception'=>get_class($e)]);}
}

function tg_provider_cached_fetch(string $code,string $url,int $ttl,array $headers=[]): array {
 $key=hash('sha256',$url);
 $cached=tg_provider_cache_get($code,$key);
 if($cached!==null)return ['ok'=>true,'data'=>$cached['data'],'retrieved_at'=>$cached['retrieved_at'],'cached'=>true];
 $result=tg_http_get($url,$headers);
 if(!empty($result['ok']))tg_provider_cache_set($code,$key,$result['data'],$ttl);
 return $result;
}
