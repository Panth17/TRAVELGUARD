<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/bootstrap.php';
if(PHP_SAPI!=='cli'){http_response_code(404);exit("Not Found\n");}
if($argc!==2){fwrite(STDERR,"Usage: php database/create-reset-token.php user@example.com\n");exit(2);}
$email=validate_email($argv[1]);if(!$email['valid']){fwrite(STDERR,"Invalid email address.\n");exit(2);}
$q=db()->prepare("SELECT id FROM users WHERE email=:email AND account_status='active' LIMIT 1");$q->execute([':email'=>$email['value']]);$uid=$q->fetchColumn();
if(!$uid){fwrite(STDERR,"No eligible account found.\n");exit(1);}
$token=bin2hex(random_bytes(32));db()->prepare('INSERT INTO password_reset_tokens(user_id,token_hash,expires_at) VALUES(:uid,:hash,DATE_ADD(UTC_TIMESTAMP(),INTERVAL 30 MINUTE))')->execute([':uid'=>$uid,':hash'=>hash('sha256',$token)]);
echo "One-time reset link (valid 30 minutes): ".APP_URL."/reset-password.php?token=".$token."\n";
