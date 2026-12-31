<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/icons.php';

$pageTitle = 'Travel Plans';
$pageDescription = 'Learn how TravelGuard is designed to support safer trip planning. Saved trip management is not yet available.';
$activeNav = 'travel-plans';
$pageStyles = [asset('css/public.css')];
$pageScripts = [asset('js/vendor/gsap.min.js'), asset('js/vendor/ScrollTrigger.min.js'), asset('js/public-animations.js')];
require __DIR__ . '/includes/header.php';
?>

<section class="pub-page-hero">
    <div class="tg-container">
        <p class="tg-eyebrow">Plan with better context</p>
        <h1 class="tg-heading">Make room for a safer journey.</h1>
        <p class="tg-lead">A thoughtful trip plan brings destination research, practical preparation and up-to-date official guidance together.</p>
        <div class="pub-breadcrumb"><a href="<?= e(url()) ?>">Home</a><span>/</span><span>Travel Plans</span></div>
    </div>
</section>

<section class="tg-section pub-section">
    <div class="tg-container">
        <div class="pub-feature-grid">
            <article class="pub-feature-card"><span><?= icon('map') ?></span><p class="tg-eyebrow">01 · Research</p><h2>Understand the destination</h2><p>Start with the destination profile, identify the areas you expect to visit and note the questions you still need to verify.</p></article>
            <article class="pub-feature-card"><span><?= icon('calendar') ?></span><p class="tg-eyebrow">02 · Prepare</p><h2>Build a flexible itinerary</h2><p>Group activities by area, allow time for transfers and keep a practical alternative for weather or disruption.</p></article>
            <article class="pub-feature-card"><span><?= icon('shield-check') ?></span><p class="tg-eyebrow">03 · Recheck</p><h2>Review before departure</h2><p>Check official government advice, entry requirements, local alerts and travel insurance close to departure.</p></article>
        </div>

        <div class="pub-coming-panel">
            <div class="pub-coming-panel__icon"><?= icon('briefcase') ?></div>
            <div><p class="tg-eyebrow">Workspace capability</p><h2>Saved trip management is planned, not active yet.</h2><p>Creating trips, saving itineraries, syncing alerts and account-based trip management are not connected in this version. No trip information is being saved or transmitted.</p><a class="tg-button tg-button--secondary" href="<?= e(url('destinations.php')) ?>">Start with a destination <span aria-hidden="true">→</span></a></div>
        </div>

        <div class="pub-planning-check">
            <h2>A useful pre-trip review</h2>
            <div class="pub-planning-check__grid">
                <p><?= icon('check-circle') ?> Verify passport validity and visa requirements.</p>
                <p><?= icon('check-circle') ?> Review official travel advice for each stop.</p>
                <p><?= icon('check-circle') ?> Confirm insurance and emergency contacts.</p>
                <p><?= icon('check-circle') ?> Check weather and transport closer to travel.</p>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
