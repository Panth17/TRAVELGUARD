<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/icons.php';
$pageTitle = 'Create account';
$pageDescription = 'Create your TravelGuard account.';
$activeNav = '';
$noIndex = true;
$pageStyles = [asset('css/public.css'), asset('css/auth.css')];
require __DIR__ . '/includes/header.php';
?>
<section class="auth-section">
    <div class="auth-layout">
        <aside class="auth-visual">
            <img src="<?= e(asset('img/travel/hero.jpg')) ?>" data-fallback-src="<?= e(asset('img/travel/fallback.svg')) ?>" alt="" loading="lazy" decoding="async">
            <div class="auth-visual__copy"><p class="tg-eyebrow">TravelGuard</p><h2>A smarter way to prepare.</h2><p>Save destinations and organise trip preparation in a future TravelGuard workspace.</p></div>
        </aside>
        <div class="auth-card">
            <a class="auth-card__mark" href="<?= e(url()) ?>"><img src="<?= e(asset('img/logo-mark.svg')) ?>" alt=""><span>Travel<span>Guard</span></span></a>
            <p class="tg-eyebrow">Workspace access</p>
            <h1>Create account</h1>
            <p class="auth-card__lead">Create your TravelGuard account.</p>
            <div class="auth-preview-alert" id="auth-preview-note" role="status">Create an account to use your private workspace.</div>
            <form class="auth-fields" data-auth-form="register" autocomplete="on">
                <label>Full name<input class="tg-control" type="text" name="name" placeholder="Your full name" autocomplete="name" required minlength="2" maxlength="160"></label>
                <label>Email address<input class="tg-control" type="email" name="email" placeholder="you@example.com" autocomplete="email" required maxlength="254"></label>
                <label>Password<input class="tg-control" type="password" name="password" placeholder="At least 12 characters" autocomplete="new-password" required minlength="12"></label>
                <label>Confirm password<input class="tg-control" type="password" name="confirm_password" placeholder="Confirm your password" autocomplete="new-password" required minlength="12"></label>
                <div class="auth-form-row"><label><input type="checkbox" name="terms" required> I agree to the terms and privacy policy.</label></div>
                <button class="tg-button auth-submit" type="submit">Create account</button>
                <p data-auth-message role="alert" aria-live="polite"></p>
            </form>
            <p class="auth-switch">Already have an account? <a href="<?= e(url('login.php')) ?>">Log in</a></p>
            <a class="auth-back" href="<?= e(url()) ?>">← Back to TravelGuard</a>
            <p class="auth-footnote">Passwords are securely hashed. Use a unique password of at least 12 characters.</p>
        </div>
    </div>
</section>
<?php ?>
<script>window.TG_API_BASE = <?= json_encode(url('api')) ?>;</script>
<script src="<?= e(asset('js/auth.js')) ?>" defer></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
