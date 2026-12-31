<?php
declare(strict_types=1);
require_once __DIR__.'/includes/bootstrap.php';
require_once __DIR__.'/includes/icons.php';
$token=(string)($_GET['token']??'');
$pageTitle='Choose a new password';$pageDescription='Reset your TRAVELGUARD password.';$activeNav='';$noIndex=true;
$pageStyles=[asset('css/public.css'),asset('css/auth.css')];
require __DIR__.'/includes/header.php';
?>
<section class="auth-section"><div class="auth-layout"><aside class="auth-visual"><img src="<?= e(asset('img/travel/hero.jpg')) ?>" alt="" loading="lazy"><div class="auth-visual__copy"><p class="tg-eyebrow">TravelGuard</p><h2>Secure your account.</h2><p>Choose a new password for your workspace.</p></div></aside><div class="auth-card">
<a class="auth-card__mark" href="<?= e(url()) ?>"><img src="<?= e(asset('img/logo-mark.svg')) ?>" alt=""><span>Travel<span>Guard</span></span></a>
<p class="tg-eyebrow">Account recovery</p><h1>Choose a new password</h1>
<form class="auth-fields" data-auth-form="reset" autocomplete="off">
<input type="hidden" name="token" value="<?= e($token) ?>">
<label>New password<input class="tg-control" type="password" name="password" minlength="12" required autocomplete="new-password"></label>
<label>Confirm password<input class="tg-control" type="password" name="confirm_password" minlength="12" required autocomplete="new-password"></label>
<button class="tg-button auth-submit" type="submit">Update password</button><p data-auth-message role="alert" aria-live="polite"></p>
</form><a class="auth-back" href="<?= e(url('login.php')) ?>">Back to login</a></div></div></section>
<script>window.TG_API_BASE=<?= json_encode(url('api')) ?>;</script><script src="<?= e(asset('js/auth.js')) ?>" defer></script>
<?php require __DIR__.'/includes/footer.php'; ?>
