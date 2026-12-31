<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/bootstrap.php';
require_once BASE_PATH.'/includes/risk-public.php';
tg_method('GET');
$did=filter_var($_GET['destination_id']??null,FILTER_VALIDATE_INT);if(!$did)api_error('invalid_destination','Destination ID is required.',422);
$destination=db()->prepare("SELECT id FROM destinations WHERE id=:id AND status='published' LIMIT 1");$destination->execute([':id'=>$did]);if(!$destination->fetchColumn())api_error('destination_not_found','Published destination was not found.',404);
$assessment=tg_public_current_assessment(db(),(int)$did);
if(!$assessment)api_success(['assessment'=>null,'status'=>'unavailable','message'=>'No current complete published assessment is available.']);
api_success(['assessment'=>$assessment,'status'=>'complete','disclaimer'=>'This is a manually prepared, time-bounded assessment based on the cited sources. It is not a live prediction or a guarantee of safety.']);
