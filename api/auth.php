<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
tg_session_start();
$method=strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
if ($method==='GET') {
 api_success(['user'=>tg_user(),'csrf_token'=>tg_csrf_token()]);
}
tg_method('POST');
$data=tg_json_input();
$action=(string)($data['action'] ?? '');
if ($action==='register') {
 tg_rate_limit('register',5,3600); tg_require_csrf();
 $email=validate_email($data['email'] ?? null);
 $name=validate_string($data['name'] ?? null,'Name',2,160,true);
 $password=$data['password'] ?? null;
 if (!$email['valid'] || !$name['valid'] || !is_string($password) || strlen($password)<12 || strlen($password)>200) api_error('validation_failed','Enter a valid name, email and password of at least 12 characters.',422);
 try {
  $pdo=db();
  $pdo->beginTransaction();
  $q=$pdo->prepare("INSERT INTO users(email,password_hash,role,account_status) VALUES(:email,:hash,'user','active')");
  $q->execute([':email'=>$email['value'],':hash'=>password_hash($password,PASSWORD_DEFAULT)]);
  $id=(int)$pdo->lastInsertId();
  $parts=preg_split('/\s+/',trim($name['value']),2);
  $p=$pdo->prepare('INSERT INTO user_profiles(user_id,first_name,last_name,display_name) VALUES(:id,:first,:last,:display)');
  $p->execute([':id'=>$id,':first'=>$parts[0] ?? null,':last'=>$parts[1] ?? null,':display'=>$name['value']]);
  $pdo->commit();
  session_regenerate_id(true); $_SESSION['user']=['id'=>$id,'email'=>$email['value'],'role'=>'user','display_name'=>$name['value']]; $_SESSION['session_version']=1;
  $_SESSION['csrf_token']=bin2hex(random_bytes(32)); $_SESSION['last_activity']=time();
  api_success(['user'=>$_SESSION['user'],'csrf_token'=>$_SESSION['csrf_token']],201);
 } catch(PDOException $e) {
  if(isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
  if((int)($e->errorInfo[1] ?? 0)===1062) api_error('email_exists','An account could not be created with those details.',409);
  app_log('error','Registration failed',['exception'=>get_class($e)]); api_error('registration_failed','Registration is temporarily unavailable.',503);
 }
}
if ($action==='login') {
 tg_rate_limit('login',8,900); tg_require_csrf();
 $email=validate_email($data['email'] ?? null);
 if(!$email['valid'] || !is_string($data['password'] ?? null)) api_error('invalid_credentials','Email or password is incorrect.',401);
 $q=db()->prepare("SELECT u.id,u.email,u.password_hash,u.role,u.account_status,u.session_version,p.display_name FROM users u LEFT JOIN user_profiles p ON p.user_id=u.id WHERE u.email=:email LIMIT 1");
 $q->execute([':email'=>$email['value']]); $row=$q->fetch();
 if(!$row || !password_verify($data['password'],$row['password_hash']) || $row['account_status']!=='active') api_error('invalid_credentials','Email or password is incorrect.',401);
 if(password_needs_rehash($row['password_hash'],PASSWORD_DEFAULT)) {
  // Rehashing a password is transparent maintenance; it must not bump
  // session_version or invalidate the session being established below.
  $u=db()->prepare('UPDATE users SET password_hash=:hash WHERE id=:id');
  $u->execute([':hash'=>password_hash($data['password'],PASSWORD_DEFAULT),':id'=>$row['id']]);
 }
 session_regenerate_id(true);
 $_SESSION['user']=['id'=>(int)$row['id'],'email'=>$row['email'],'role'=>$row['role'],'display_name'=>$row['display_name'] ?: $row['email']]; $_SESSION['session_version']=(int)$row['session_version'];
 $_SESSION['csrf_token']=bin2hex(random_bytes(32)); $_SESSION['last_activity']=time();
 db()->prepare('UPDATE users SET last_login_at=UTC_TIMESTAMP() WHERE id=:id')->execute([':id'=>$row['id']]);
 api_success(['user'=>$_SESSION['user'],'csrf_token'=>$_SESSION['csrf_token']]);
}
if ($action==='logout') {
 tg_require_csrf(); $_SESSION=[]; if(ini_get('session.use_cookies')) { $p=session_get_cookie_params(); setcookie(session_name(),'',time()-42000,$p['path'],$p['domain'] ?? '',$p['secure'],$p['httponly']); }
 session_destroy(); api_success(['logged_out'=>true]);
}
if ($action==='change_password') {
 $user=tg_require_user();tg_require_csrf();
 $current=$data['current_password']??'';$next=$data['new_password']??'';
 if(!is_string($current)||!is_string($next)||strlen($next)<12||strlen($next)>200)api_error('validation_failed','Enter your current password and a new password of at least 12 characters.',422);
 $q=db()->prepare('SELECT password_hash FROM users WHERE id=:id');$q->execute([':id'=>$user['id']]);$hash=$q->fetchColumn();
 if(!is_string($hash)||!password_verify($current,$hash))api_error('invalid_credentials','Current password is incorrect.',401);
 db()->prepare('UPDATE users SET password_hash=:hash,session_version=session_version+1 WHERE id=:id')->execute([':hash'=>password_hash($next,PASSWORD_DEFAULT),':id'=>$user['id']]);
 $q=db()->prepare('SELECT session_version FROM users WHERE id=:id');$q->execute([':id'=>$user['id']]);$_SESSION['session_version']=(int)$q->fetchColumn();
 session_regenerate_id(true);$_SESSION['last_activity']=time();api_success(['password_updated'=>true]);
}
if ($action==='forgot') {
 tg_rate_limit('forgot',4,3600); tg_require_csrf();
 $email=validate_email($data['email'] ?? null);
 if($email['valid']) {
  $q=db()->prepare("SELECT id FROM users WHERE email=:email AND account_status='active' LIMIT 1"); $q->execute([':email'=>$email['value']]); $uid=$q->fetchColumn();
  if($uid) {
   $token=bin2hex(random_bytes(32)); $hash=hash('sha256',$token);
   db()->prepare('INSERT INTO password_reset_tokens(user_id,token_hash,expires_at) VALUES(:uid,:hash,DATE_ADD(UTC_TIMESTAMP(),INTERVAL 30 MINUTE))')->execute([':uid'=>$uid,':hash'=>$hash]);
   // No SMTP provider is configured; never expose the token in an API response.
   app_log('notice','Password reset requested; delivery is not configured',['user_id'=>(int)$uid]);
  }
 }
 api_success(['message'=>'If the account is eligible, password recovery instructions will be sent when email delivery is configured.']);
}
if ($action==='reset') {
 tg_rate_limit('reset',5,900); tg_require_csrf();
 $token=$data['token'] ?? ''; $password=$data['password'] ?? '';
 if(!is_string($token)||!preg_match('/^[a-f0-9]{64}$/D',$token)||!is_string($password)||strlen($password)<12) api_error('invalid_reset','The reset request is invalid or expired.',422);
 $pdo=db(); $q=$pdo->prepare('SELECT id,user_id FROM password_reset_tokens WHERE token_hash=:hash AND used_at IS NULL AND expires_at>UTC_TIMESTAMP() LIMIT 1'); $q->execute([':hash'=>hash('sha256',$token)]); $row=$q->fetch();
 if(!$row) api_error('invalid_reset','The reset request is invalid or expired.',400);
 db_transaction(function(PDO $pdo) use($row,$password) {
  $pdo->prepare('UPDATE users SET password_hash=:hash,session_version=session_version+1 WHERE id=:id')->execute([':hash'=>password_hash($password,PASSWORD_DEFAULT),':id'=>$row['user_id']]);
  $pdo->prepare('UPDATE password_reset_tokens SET used_at=UTC_TIMESTAMP() WHERE user_id=:id AND used_at IS NULL')->execute([':id'=>$row['user_id']]);
 });
 api_success(['password_updated'=>true]);
}
api_error('unknown_action','Unsupported authentication action.',400);
