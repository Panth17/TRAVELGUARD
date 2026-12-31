<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/icons.php';

$pageTitle = 'About TravelGuard';
$pageDescription = 'Learn about TravelGuard, its purpose, rule-based approach and the limitations of the current academic project preview.';
$activeNav = 'about';
$pageStyles = [asset('css/public.css')];
$pageScripts = [asset('js/vendor/gsap.min.js'), asset('js/vendor/ScrollTrigger.min.js'), asset('js/public-animations.js')];
require __DIR__ . '/includes/header.php';
?>

<section class="pub-page-hero">
    <div class="tg-container">
        <p class="tg-eyebrow">About the platform</p>
        <h1 class="tg-heading">Travel with curiosity. Prepare with context.</h1>
        <p class="tg-lead">TravelGuard is a travel-safety intelligence project designed to bring several destination risk signals into one explainable view.</p>
        <div class="pub-breadcrumb"><a href="<?= e(url()) ?>">Home</a><span>/</span><span>About</span></div>
    </div>
</section>

<section class="tg-section pub-section">
    <div class="tg-container pub-about-intro">
        <div class="pub-about-photo"><img src="<?= e(asset('img/travel/travel-info.jpg')) ?>" data-fallback-src="<?= e(asset('img/travel/fallback.svg')) ?>" alt="Illustrative traveller looking toward a coastal landscape" loading="lazy" decoding="async"></div>
        <div>
            <p class="tg-eyebrow">Our purpose</p>
            <h2 class="tg-heading">Make complex information easier to review.</h2>
            <p class="tg-lead">A journey can be affected by weather, health notices, regional security and natural hazards. TravelGuard is intended to help organise these different signals into a transparent, rule-based assessment that users can inspect rather than simply accept.</p>
            <p>It is an information-support concept. It does not guarantee safety, predict future events or replace advice from official authorities, local professionals or emergency services.</p>
        </div>
    </div>
</section>

<section class="tg-section pub-section pub-section--tint">
    <div class="tg-container">
        <div class="pub-section-heading pub-section-heading--center"><p class="tg-eyebrow">Product principles</p><h2 class="tg-heading">Useful information should be clear about its limits.</h2></div>
        <div class="pub-feature-grid">
            <article class="pub-feature-card"><span><?= icon('compass') ?></span><h2>Explainable</h2><p>Use fixed weights and published risk bands so the scoring structure can be understood.</p></article>
            <article class="pub-feature-card"><span><?= icon('eye') ?></span><h2>Transparent</h2><p>Show where data is missing, stale or not yet connected instead of hiding those gaps.</p></article>
            <article class="pub-feature-card"><span><?= icon('compass') ?></span><h2>Practical</h2><p>Support better questions and preparation, while leaving final travel decisions to the traveller.</p></article>
        </div>
    </div>
</section>

<section class="tg-section pub-section">
    <div class="tg-container pub-about-close">
        <div><p class="tg-eyebrow">Current project status</p><h2 class="tg-heading">A design preview, not a live safety service.</h2><p class="tg-lead">This version includes a static destination catalogue, an illustrative map, and a local travel checklist. Live data integrations, user accounts, saved plans and alerts are not connected.</p></div>
        <div class="pub-about-actions"><a class="tg-button" href="<?= e(url('methodology.php')) ?>">Review methodology <span aria-hidden="true">→</span></a><a class="tg-button tg-button--secondary" href="<?= e(url('destinations.php')) ?>">Explore destinations</a></div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
