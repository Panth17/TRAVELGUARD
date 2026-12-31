<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/icons.php';

$riskConfig = require BASE_PATH . '/config/risk.php';
$weights = $riskConfig['weights'];
$categories = [
    ['key' => 'weather', 'label' => 'Weather', 'description' => 'Weather conditions and seasonal hazards that may affect activities, travel routes and plans.'],
    ['key' => 'health', 'label' => 'Health', 'description' => 'Relevant public-health notices, disease information and healthcare context.'],
    ['key' => 'political', 'label' => 'Political / Security', 'description' => 'Security-related information and official notices about regional conditions.'],
    ['key' => 'disaster', 'label' => 'Natural disaster', 'description' => 'Natural-hazard information, including earthquake, flood, storm and volcanic activity.'],
];
$plannedSources = [
    ['name' => 'OpenWeather / WeatherAPI', 'purpose' => 'Weather conditions and forecast context'],
    ['name' => 'NASA EONET / USGS', 'purpose' => 'Natural-event and geophysical information'],
    ['name' => 'WHO / public-health sources', 'purpose' => 'Health notices and public-health context'],
    ['name' => 'Official government advisories', 'purpose' => 'Government-issued security and travel guidance'],
];

$pageTitle = 'Risk Methodology & Data Sources';
$pageDescription = 'Understand TravelGuard risk weights, score bands, intended data sources and known limitations.';
$activeNav = '';
$pageStyles = [asset('css/public.css')];
$pageScripts = [asset('js/vendor/gsap.min.js'), asset('js/vendor/ScrollTrigger.min.js'), asset('js/public-animations.js')];
require __DIR__ . '/includes/header.php';
?>

<section class="pub-page-hero">
    <div class="tg-container">
        <p class="tg-eyebrow">Model transparency</p>
        <h1 class="tg-heading">Understand the score behind the signal.</h1>
        <p class="tg-lead">TravelGuard uses a rule-based weighted model to organise current-condition information. The model is a transparent, manually curated weighted score. It is not a future forecast and does not use machine learning.</p>
        <div class="pub-breadcrumb"><a href="<?= e(url()) ?>">Home</a><span>/</span><span>Methodology</span></div>
    </div>
</section>

<section class="tg-section pub-section">
    <div class="tg-container">
        <div class="pub-demo-banner"><?= icon('info') ?><span><strong>Implementation status:</strong> the weighted calculation engine is implemented for administrator-entered, source-attributed category assessments. No live provider data is automatically scored in this phase.</span></div>
        <div class="pub-methodology-grid">
            <div>
                <p class="tg-eyebrow">Scoring weights</p>
                <h2 class="tg-heading">Four fixed contributions.</h2>
                <p class="tg-lead">The configured model weights are displayed below. They are not current category scores for an individual destination.</p>
                <div class="pub-weight-list">
                    <?php foreach ($categories as $category): $percent = (int) round($weights[$category['key']] * 100); ?>
                    <div class="pub-weight-item">
                        <div><strong><?= e($category['label']) ?></strong><b><?= $percent ?>%</b></div>
                        <p><?= e($category['description']) ?></p>
                        <div class="pub-score-track"><span class="pub-score-track__fill pub-score-track__fill--low" style="width:<?= $percent ?>%"></span></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div>
                <p class="tg-eyebrow">Classification bands</p>
                <h2 class="tg-heading">Four levels, one scale.</h2>
                <p class="tg-lead">The thresholds below are read directly from the project's risk configuration.</p>
                <div class="pub-band-list">
                    <?php foreach ($riskConfig['levels'] as $level): ?>
                    <div class="pub-band pub-band--<?= e($level['key']) ?>"><span><?= e($level['label']) ?></span><strong><?= (int) $level['min'] ?>–<?= (int) $level['max'] ?></strong></div>
                    <?php endforeach; ?>
                </div>
                <p class="pub-small-note">Score range: 0 to 100. Risk band labels are intended to describe the model's calculated score, not a guarantee of safety or danger.</p>
            </div>
        </div>

        <section class="pub-source-section" id="sources" aria-labelledby="source-title">
            <p class="tg-eyebrow">Data source roadmap</p>
            <h2 class="tg-heading" id="source-title">Designed around traceable information.</h2>
            <p class="tg-lead">These are source categories listed in the project plan. They are not presented as connected feeds in this build.</p>
            <div class="pub-source-table-wrap">
                <table class="pub-source-table">
                    <thead><tr><th scope="col">Planned source group</th><th scope="col">Intended use</th><th scope="col">Current status</th></tr></thead>
                    <tbody><?php foreach ($plannedSources as $source): ?><tr><th scope="row"><?= e($source['name']) ?></th><td><?= e($source['purpose']) ?></td><td><span class="pub-status-neutral">Not connected</span></td></tr><?php endforeach; ?></tbody>
                </table>
            </div>
        </section>
        <section class="pub-limitations" aria-labelledby="limitations-title">
            <div><span><?= icon('alert') ?></span><h2 id="limitations-title">Limitations and responsible use</h2></div>
            <ul>
                <li>TravelGuard provides a rule-based view of current conditions, not a prediction of future events.</li>
                <li>Missing or stale information must be identified; it must never be interpreted as zero risk.</li>
                <li>Only assessments with all four valid, explained and sourced categories can be published. Missing or stale data prevents a complete score.</li>
                <li>Always review official government travel advice and local emergency guidance before travelling.</li>
            </ul>
        </section>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
