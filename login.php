<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/icons.php';
$pageTitle = 'Log in';
$pageDescription = 'Sign in to your TravelGuard workspace.';
$activeNav = '';
$noIndex = true;
$pageStyles = [asset('css/public.css'), asset('css/auth.css')];
require __DIR__ . '/includes/header.php';
?>
<section class="auth-section">
    <div class="auth-layout">
        <aside class="auth-visual">
            <img src="<?= e(asset('img/travel/hero.jpg')) ?>" data-fallback-src="<?= e(asset('img/travel/fallback.svg')) ?>" alt="" loading="lazy" decoding="async">
            <div class="auth-visual__copy"><p class="tg-eyebrow">TravelGuard</p><h2>Your next journey starts with clarity.</h2><p>Review the information that matters before you leave, and keep your travel planning organised in one place.</p></div>
        </aside>
        <div class="auth-card">
            <a class="auth-card__mark" href="<?= e(url()) ?>"><img src="<?= e(asset('img/logo-mark.svg')) ?>" alt=""><span>Travel<span>Guard</span></span></a>
            <p class="tg-eyebrow">Workspace access</p>
            <h1>Log in</h1>
            <p class="auth-card__lead">Sign in to your TravelGuard workspace.</p>
            <div class="auth-preview-alert" id="auth-preview-note" role="status">Sign in with your TravelGuard account.</div>
            <form class="auth-fields" data-auth-form="login" autocomplete="on">
                <label>Email address<input class="tg-control" type="email" name="email" placeholder="you@example.com" autocomplete="email" required maxlength="254"></label>
                <label>Password<input class="tg-control" type="password" name="password" placeholder="Enter your password" autocomplete="current-password" required></label>
                <div class="auth-form-row"><span></span><a href="<?= e(url('forgot-password.php')) ?>">Forgot password?</a></div>
                <button class="tg-button auth-submit" type="submit">Log in</button>
                <p data-auth-message role="alert" aria-live="polite"></p>
            </form>
            <p class="auth-switch">New to TravelGuard? <a href="<?= e(url('register.php')) ?>">Create an account</a></p>
            <a class="auth-back" href="<?= e(url()) ?>">← Back to TravelGuard</a>
            <p class="auth-footnote">Your session is protected by server-side authentication and CSRF validation.</p>
        </div>
    </div>
</section>
<?php ?>
<script>window.TG_API_BASE = <?= json_encode(url('api')) ?>;</script>
<script src="<?= e(asset('js/auth.js')) ?>" defer></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
