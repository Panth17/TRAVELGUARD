<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/bootstrap.php';
tg_method('POST');tg_require_admin();tg_require_csrf();tg_rate_limit('destination-image-upload',20,3600);
if(!isset($_FILES['image'])||!is_array($_FILES['image']))api_error('missing_file','Choose an image to upload.',422);
$file=$_FILES['image'];if(($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK)api_error('upload_failed','The image upload did not complete.',422);
if((int)$file['size']<1||(int)$file['size']>5*1024*1024)api_error('invalid_size','Image must be 5 MB or smaller.',422);
$tmp=(string)$file['tmp_name'];if(!is_uploaded_file($tmp))api_error('invalid_upload','Uploaded file could not be verified.',422);
$info=@getimagesize($tmp);$mime=(new finfo(FILEINFO_MIME_TYPE))->file($tmp);$types=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
if(!$info||!isset($types[$mime])||!in_array($info[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP],true))api_error('invalid_image','Only valid JPEG, PNG or WebP image content is accepted.',422);
if($info[0]>8000||$info[1]>8000)api_error('invalid_dimensions','Image dimensions must not exceed 8000 by 8000 pixels.',422);
$dir=BASE_PATH.'/assets/img/travel';if(!is_dir($dir)||!is_writable($dir))api_error('storage_unavailable','Destination image storage is unavailable.',503);
$name='destination-'.bin2hex(random_bytes(16)).'.'.$types[$mime];$target=$dir.'/'.$name;
if(!move_uploaded_file($tmp,$target))api_error('upload_failed','Unable to store the uploaded image.',500);
@chmod($target,0644);tg_audit('destination.image.upload','destination',null,'Destination image uploaded');api_success(['image_path'=>$name],201);
