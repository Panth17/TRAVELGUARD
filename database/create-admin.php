<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/bootstrap.php';
if(PHP_SAPI!=='cli'){http_response_code(404);exit("Not Found\n");}
if($argc!==2){fwrite(STDERR,"Usage: php database/create-admin.php admin@example.com\n");exit(2);}
$email=validate_email($argv[1]);fwrite(STDOUT,"Enter administrator password (minimum 16 characters): ");$password=trim((string)fgets(STDIN));
if(!$email['valid']||strlen($password)<16){fwrite(STDERR,"Use a valid email and a password of at least 16 characters.\n");exit(2);}
try{
 $pdo=db();$pdo->beginTransaction();
 $q=$pdo->prepare("INSERT INTO users(email,password_hash,role,account_status,email_verified_at) VALUES(:email,:hash,'admin','active',UTC_TIMESTAMP())");
 $q->execute([':email'=>$email['value'],':hash'=>password_hash($password,PASSWORD_DEFAULT)]);
 $id=(int)$pdo->lastInsertId();$pdo->prepare('INSERT INTO user_profiles(user_id,display_name) VALUES(:id,:name)')->execute([':id'=>$id,':name'=>'Administrator']);
 $pdo->commit();echo "Administrator account created (user ID {$id}). Store the credentials securely and remove them from shell history.\n";
}catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();fwrite(STDERR,"Admin creation failed. Check database configuration and logs.\n");exit(1);}
