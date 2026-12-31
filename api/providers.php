<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/bootstrap.php';
require_once BASE_PATH.'/includes/providers.php';
if(strtoupper($_SERVER['REQUEST_METHOD']??'GET')!=='GET')api_error('method_not_allowed','Method not allowed.',405);
$category=(string)($_GET['category']??'');$allowed=['weather','health','political','disaster'];
if(!in_array($category,$allowed,true))api_error('invalid_category','Choose weather, health, political or disaster.',422);
$did=filter_var($_GET['destination_id']??null,FILTER_VALIDATE_INT);
$destination=null;
if($did){$q=db()->prepare("SELECT id,city,country,latitude,longitude FROM destinations WHERE id=:id AND status='published'");$q->execute([':id'=>$did]);$destination=$q->fetch();if(!$destination)api_error('not_found','Destination not found.',404);}
$cfg=tg_provider_config()[$category];
if(!$cfg['configured'])api_error('provider_not_configured','This provider requires an official endpoint configuration.',503);
if(in_array($category,['weather','disaster'],true)&&(!$destination||$destination['latitude']===null||$destination['longitude']===null))api_error('coordinates_required','A published destination with coordinates is required.',422);
if($category==='weather'){
 $url=$cfg['url'].'?'.http_build_query(['latitude'=>$destination['latitude'],'longitude'=>$destination['longitude'],'current'=>'temperature_2m,relative_humidity_2m,apparent_temperature,is_day,precipitation,rain,showers,snowfall,weather_code,cloud_cover,pressure_msl,surface_pressure,wind_speed_10m,wind_direction_10m,wind_gusts_10m','timezone'=>'auto']);
 $result=tg_provider_cached_fetch($cfg['code'],$url,900);
 tg_log_provider($cfg['code'],$did,$category,$result,(!empty($result['ok'])?1:0));
 if(empty($result['ok']))api_error('provider_unavailable','Weather provider is temporarily unavailable.',503,['provider'=>$cfg['name'],'reason'=>$result['error']??'unknown']);
 $current=$result['data']['current']??null;if(!is_array($current))api_error('provider_invalid_response','Weather provider returned an unsupported response.',502);
 api_success(['category'=>$category,'provider'=>$cfg['name'],'attribution'=>'Open-Meteo · CC BY 4.0','retrieved_at'=>$result['retrieved_at'],'timezone'=>$result['data']['timezone']??null,'current'=>$current,'risk_score'=>null,'note'=>'Weather observations are returned as source data only. No risk score is inferred.']);
}
if($category==='disaster'){
 $url=$cfg['url'].'?'.http_build_query(['format'=>'geojson','latitude'=>$destination['latitude'],'longitude'=>$destination['longitude'],'maxradiuskm'=>250,'starttime'=>gmdate('Y-m-d',time()-30*86400),'endtime'=>gmdate('Y-m-d'),'orderby'=>'time','limit'=>100]);
 $result=tg_provider_cached_fetch($cfg['code'],$url,300);
 $count=count($result['data']['features']??[]);
 tg_log_provider($cfg['code'],$did,$category,$result,$count);
 if(empty($result['ok']))api_error('provider_unavailable','USGS earthquake service is temporarily unavailable.',503,['reason'=>$result['error']??'unknown']);
 $features=array_map(static function($f){$p=$f['properties']??[];$g=$f['geometry']['coordinates']??[];return ['id'=>$f['id']??null,'magnitude'=>$p['mag']??null,'place'=>$p['place']??null,'time'=>$p['time']??null,'url'=>$p['url']??null,'longitude'=>$g[0]??null,'latitude'=>$g[1]??null,'depth_km'=>$g[2]??null];},$result['data']['features']??[]);
 api_success(['category'=>$category,'provider'=>$cfg['name'],'retrieved_at'=>$result['retrieved_at'],'events'=>$features,'risk_score'=>null,'note'=>'USGS events are source records, not a complete natural-disaster assessment. No risk score is inferred.']);
}
if($category==='health'){
 $result=tg_provider_cached_fetch($cfg['code'],$cfg['url'],3600);
 tg_log_provider($cfg['code'],$did,$category,$result,count($result['data']??[]));
 if(empty($result['ok']))api_error('provider_unavailable','WHO Disease Outbreak News is temporarily unavailable.',503,['reason'=>$result['error']??'unknown']);
 api_success(['category'=>$category,'provider'=>$cfg['name'],'retrieved_at'=>$result['retrieved_at'],'items'=>array_slice($result['data'],0,50),'risk_score'=>null,'note'=>'WHO Disease Outbreak News is global and not exhaustive. Results are not automatically matched to a destination and do not constitute a destination health risk score.']);
}
$url=(string)env('TRAVEL_ADVISORY_API_URL','');
if($url===''||!str_starts_with($url,'https://'))api_error('provider_not_configured','Configure a documented HTTPS official government advisory endpoint in .env.',503);
$headers=[];$key=env('TRAVEL_ADVISORY_API_TOKEN');if($key)$headers[]='Authorization: Bearer '.$key;
$result=tg_provider_cached_fetch($cfg['code'],$url,1800,$headers);
tg_log_provider($cfg['code'],$did,$category,$result,(!empty($result['ok'])?1:0));
if(empty($result['ok']))api_error('provider_unavailable','Configured advisory source is unavailable.',503,['reason'=>$result['error']??'unknown']);
api_success(['category'=>$category,'provider'=>$cfg['name'],'retrieved_at'=>$result['retrieved_at'],'data'=>$result['data'],'risk_score'=>null,'note'=>'The configured endpoint response is unclassified. Validate official provenance and mapping before risk assessment.']);
