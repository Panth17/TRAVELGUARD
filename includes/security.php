<?php
declare(strict_types=1);

function tg_session_start(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_name('TRAVELGUARDSESSID');
    session_set_cookie_params([
        'lifetime' => 0, 'path' => APP_BASE_PATH !== '' ? APP_BASE_PATH . '/' : '/',
        'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax'
    ]);
    session_start();
}
function tg_csrf_token(): string {
    tg_session_start();
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}
function tg_require_csrf(): void {
    tg_session_start();
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['_csrf'] ?? '');
    if (!is_string($token) || !hash_equals((string)($_SESSION['csrf_token'] ?? ''), $token)) {
        api_error('csrf_invalid', 'Your session token is invalid. Refresh and try again.', 419);
    }
}
function tg_user(): ?array {
    tg_session_start();
    if (!isset($_SESSION['user']) || !is_array($_SESSION['user'])) return null;
    $last=(int)($_SESSION['last_activity'] ?? time());
    if (time()-$last > 1800) { $_SESSION=[]; session_regenerate_id(true); return null; }
    $_SESSION['last_activity']=time();
    return $_SESSION['user'];
}
function tg_require_user(): array {
    $user = tg_user();
    if (!$user) {
        if (str_contains((string)($_SERVER['REQUEST_URI'] ?? ''), '/api/')) api_error('authentication_required', 'Please sign in to continue.', 401);
        header('Location: '.url('login.php')); exit;
    }
    try {
        $q=db()->prepare("SELECT u.id,u.email,u.role,u.account_status,u.session_version,p.display_name FROM users u LEFT JOIN user_profiles p ON p.user_id=u.id WHERE u.id=:id LIMIT 1");
        $q->execute([':id'=>$user['id']]);$fresh=$q->fetch();
        if(!$fresh || $fresh['account_status']!=='active' || (int)($fresh['session_version']??1)!==(int)($_SESSION['session_version']??1)) {
            $_SESSION=[]; session_regenerate_id(true);
            if (str_contains((string)($_SERVER['REQUEST_URI'] ?? ''), '/api/')) api_error('authentication_required','Please sign in to continue.',401);
            header('Location: '.url('login.php')); exit;
        }
        $_SESSION['user']=['id'=>(int)$fresh['id'],'email'=>$fresh['email'],'role'=>$fresh['role'],'display_name'=>$fresh['display_name'] ?: $fresh['email']];
        $_SESSION['session_version']=(int)$fresh['session_version'];
        return $_SESSION['user'];
    } catch(DatabaseException $e) {
        if (str_contains((string)($_SERVER['REQUEST_URI'] ?? ''), '/api/')) api_error('database_unavailable','Account verification is temporarily unavailable.',503);
        http_response_code(503); exit('Account verification is temporarily unavailable. Check the database connection.');
    }
}
function tg_require_admin(): array {
    $user = tg_require_user();
    if (($user['role'] ?? '') !== 'admin') {
        if (str_contains((string)($_SERVER['REQUEST_URI'] ?? ''), '/api/')) api_error('forbidden', 'Administrator access is required.', 403);
        http_response_code(403); exit('Administrator access is required.');
    }
    return $user;
}
function tg_audit(string $action, ?string $entity = null, ?int $entityId = null, string $summary = ''): void {
    try {
        $user = tg_user();
        $stmt = db()->prepare('INSERT INTO admin_logs (actor_user_id,action_code,entity_type,entity_id,ip_address,user_agent,summary) VALUES (:uid,:action,:type,:id,:ip,:ua,:summary)');
        $stmt->execute([
            ':uid'=>$user['id'] ?? null, ':action'=>$action, ':type'=>$entity, ':id'=>$entityId,
            ':ip'=>substr((string)($_SERVER['REMOTE_ADDR'] ?? ''),0,45),
            ':ua'=>substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''),0,255), ':summary'=>substr($summary,0,500)
        ]);
    } catch (Throwable $e) { app_log('warning','Audit write failed',['exception'=>get_class($e)]); }
}

function tg_activity(int $userId,string $code,string $description,?string $entity=null,?int $entityId=null): void {
 try { $q=db()->prepare('INSERT INTO user_activity(user_id,activity_code,description,entity_type,entity_id) VALUES(:uid,:code,:description,:type,:id)');$q->execute([':uid'=>$userId,':code'=>$code,':description'=>substr($description,0,500),':type'=>$entity,':id'=>$entityId]); }
 catch(Throwable $e){app_log('warning','User activity write failed',['exception'=>get_class($e)]);}
}

function tg_json_input(): array {
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw)==='') return $_POST;
    try { $data=json_decode($raw,true,32,JSON_THROW_ON_ERROR); }
    catch (JsonException $e) { api_error('invalid_json','Request body must be valid JSON.',400); }
    if (!is_array($data)) api_error('invalid_json','Request body must be a JSON object.',400);
    return $data;
}
function tg_method(string ...$allowed): void {
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    if (!in_array($method,$allowed,true)) { header('Allow: '.implode(', ',$allowed)); api_error('method_not_allowed','Method not allowed.',405); }
}
function tg_rate_limit(string $bucket, int $limit=10, int $window=900): void {
    tg_session_start();
    $key = 'rl_' . hash('sha256',$bucket.'|'.($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    $now=time(); $state=$_SESSION[$key] ?? ['start'=>$now,'count'=>0];
    if (($now-(int)$state['start']) >= $window) $state=['start'=>$now,'count'=>0];
    $state['count']++;
    $_SESSION[$key]=$state;
    if ($state['count']>$limit) api_error('rate_limited','Too many attempts. Please wait and try again.',429);
}
