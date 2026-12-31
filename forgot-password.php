<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/icons.php';
$pageTitle = 'Reset password';
$pageDescription = 'Request password recovery.';
$activeNav = '';
$noIndex = true;
$pageStyles = [asset('css/public.css'), asset('css/auth.css')];
require __DIR__ . '/includes/header.php';
?>
<section class="auth-section">
    <div class="auth-layout">
        <aside class="auth-visual">
            <img src="<?= e(asset('img/travel/hero.jpg')) ?>" data-fallback-src="<?= e(asset('img/travel/fallback.svg')) ?>" alt="" loading="lazy" decoding="async">
            <div class="auth-visual__copy"><p class="tg-eyebrow">TravelGuard</p><h2>Get back to planning.</h2><p>Recover access to your TravelGuard account.</p></div>
        </aside>
        <div class="auth-card">
            <a class="auth-card__mark" href="<?= e(url()) ?>"><img src="<?= e(asset('img/logo-mark.svg')) ?>" alt=""><span>Travel<span>Guard</span></span></a>
            <p class="tg-eyebrow">Workspace access</p>
            <h1>Reset password</h1>
            <p class="auth-card__lead">Request password recovery.</p>
            <div class="auth-preview-alert" id="auth-preview-note" role="status">Enter your account email. Recovery instructions can be delivered after SMTP is configured.</div>
            <form class="auth-fields" data-auth-form="forgot" autocomplete="on">
                <label>Email address<input class="tg-control" type="email" name="email" placeholder="Enter your account email" autocomplete="email" required maxlength="254"></label>
                <button class="tg-button auth-submit" type="submit">Request reset</button>
                <p data-auth-message role="status" aria-live="polite"></p>
            </form>
            <p class="auth-switch">Remembered your password? <a href="<?= e(url('login.php')) ?>">Back to login</a></p>
            <a class="auth-back" href="<?= e(url()) ?>">← Back to TravelGuard</a>
            <p class="auth-footnote">Email delivery is not configured in this package; recovery requests are safely accepted but no email is sent yet.</p>
        </div>
    </div>
</section>
<?php ?>
<script>window.TG_API_BASE = <?= json_encode(url('api')) ?>;</script>
<script src="<?= e(asset('js/auth.js')) ?>" defer></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
