<?php
declare(strict_types=1);
require_once __DIR__.'/includes/bootstrap.php';
tg_session_start();
if(strtoupper($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
 tg_require_csrf(); $_SESSION=[];
 if(ini_get('session.use_cookies')){$p=session_get_cookie_params();setcookie(session_name(),'',time()-42000,$p['path'],$p['domain']??'',$p['secure'],$p['httponly']);}
 session_destroy();header('Location: '.url('login.php'));exit;
}
$token=tg_csrf_token();
?><!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Sign out | TRAVELGUARD</title><body><form method="post"><input type="hidden" name="_csrf" value="<?= e($token) ?>"><p>Sign out of TRAVELGUARD?</p><button type="submit">Sign out</button><a href="<?= e(url('dashboard.php')) ?>">Cancel</a></form></body></html>
