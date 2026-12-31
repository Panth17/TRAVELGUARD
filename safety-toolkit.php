<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/icons.php';

$pageTitle = 'Safety Toolkit';
$pageDescription = 'A practical travel preparation checklist. Checklist progress is stored only in this browser when local storage is available.';
$activeNav = 'safety-toolkit';
$pageStyles = [asset('css/public.css')];
$pageScripts = [asset('js/vendor/gsap.min.js'), asset('js/vendor/ScrollTrigger.min.js'), asset('js/public-animations.js'), asset('js/public.js')];
require __DIR__ . '/includes/header.php';
?>

<section class="pub-page-hero">
    <div class="tg-container">
        <p class="tg-eyebrow">Practical preparation</p>
        <h1 class="tg-heading">Small checks. Better prepared journeys.</h1>
        <p class="tg-lead">Use this travel checklist as a starting point. It is general preparation guidance, not destination-specific or emergency advice.</p>
        <div class="pub-breadcrumb"><a href="<?= e(url()) ?>">Home</a><span>/</span><span>Safety Toolkit</span></div>
    </div>
</section>

<section class="tg-section pub-section">
    <div class="tg-container">
        <div class="pub-toolkit-intro">
            <div><p class="tg-eyebrow">Your checklist</p><h2 class="tg-heading">Prepare before you depart.</h2><p class="tg-lead">Tick off the items as you complete them. Your progress stays in this browser only; it is not sent to a TravelGuard account.</p></div>
            <div class="pub-progress-card"><strong id="toolkit-progress-count">0 of 12</strong><span>items complete</span><div class="pub-score-track"><span id="toolkit-progress-bar" class="pub-score-track__fill pub-score-track__fill--low" style="width:0%"></span></div><button type="button" class="pub-reset-link" data-toolkit-reset>Reset checklist</button></div>
        </div>

        <div class="pub-checklist-grid" data-toolkit>
            <section class="pub-checklist-group">
                <h2><?= icon('file') ?> Documents & essentials</h2>
                <?php foreach (['Check passport validity and visa or entry requirements.','Keep digital and physical copies of important documents.','Confirm travel insurance coverage and emergency assistance details.','Save accommodation and transport confirmations for offline access.'] as $i => $item): ?>
                <label class="pub-check-item"><input type="checkbox" data-toolkit-item="doc-<?= $i ?>"><span><?= e($item) ?></span></label>
                <?php endforeach; ?>
            </section>
            <section class="pub-checklist-group">
                <h2><?= icon('shield-check') ?> Health & wellbeing</h2>
                <?php foreach (['Review official health guidance relevant to your destination.','Pack prescribed medication in original packaging where practical.','Know how to contact local emergency and medical services.','Plan rest, hydration and suitable clothing for expected conditions.'] as $i => $item): ?>
                <label class="pub-check-item"><input type="checkbox" data-toolkit-item="health-<?= $i ?>"><span><?= e($item) ?></span></label>
                <?php endforeach; ?>
            </section>
            <section class="pub-checklist-group">
                <h2><?= icon('map') ?> Journey & communication</h2>
                <?php foreach (['Share your itinerary and an emergency contact with someone you trust.','Check transport routes and backup options for key transfers.','Review official travel advisories again close to departure.','Keep important contacts and addresses available offline.'] as $i => $item): ?>
                <label class="pub-check-item"><input type="checkbox" data-toolkit-item="journey-<?= $i ?>"><span><?= e($item) ?></span></label>
                <?php endforeach; ?>
            </section>
        </div>
        <p class="pub-local-storage-note"><?= icon('info') ?> Checklist progress is stored locally in your browser and can be cleared with “Reset checklist”. This tool does not provide real-time alerts.</p>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
