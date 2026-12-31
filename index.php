<?php
declare(strict_types=1);

/**
 * TRAVELGUARD — premium public landing page.
 * Static presentation data only; no live risk feed or database reads.
 */
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/icons.php';

$riskConfig = require BASE_PATH . '/config/risk.php';
$destinations = require BASE_PATH . '/includes/public-data.php';

$levelFor = static function (int $score) use ($riskConfig): array {
    foreach ($riskConfig['levels'] as $level) {
        if ($score >= $level['min'] && $score <= $level['max']) return $level;
    }
    return $riskConfig['levels'][count($riskConfig['levels']) - 1];
};

$weights = [
    ['key' => 'weather', 'name' => 'Weather', 'value' => (int) round($riskConfig['weights']['weather'] * 100), 'copy' => 'Storms, extreme temperatures and seasonal conditions.'],
    ['key' => 'health', 'name' => 'Health', 'value' => (int) round($riskConfig['weights']['health'] * 100), 'copy' => 'Health advisories, disease notices and healthcare context.'],
    ['key' => 'political', 'name' => 'Political & security', 'value' => (int) round($riskConfig['weights']['political'] * 100), 'copy' => 'Official security notices and regional stability signals.'],
    ['key' => 'disaster', 'name' => 'Natural disasters', 'value' => (int) round($riskConfig['weights']['disaster'] * 100), 'copy' => 'Earthquakes, floods, storms and other natural hazards.'],
];

$pageTitle = 'Know Before You Go';
$pageDescription = 'Explore destinations, understand the four signals behind TravelGuard’s rule-based travel safety assessment, and prepare with clearer information.';
$activeNav = 'home';
$pageStyles = [asset('css/public.css')];
$pageScripts = [asset('js/vendor/gsap.min.js'), asset('js/vendor/ScrollTrigger.min.js'), asset('js/public-animations.js'), asset('js/public.js')];

require __DIR__ . '/includes/header.php';
?>

<section class="pub-hero" aria-labelledby="hero-title">
    <img class="pub-hero__image" src="<?= e(asset('img/travel/hero.jpg')) ?>" data-fallback-src="<?= e(asset('img/travel/fallback.svg')) ?>"
         alt="A traveller looking across an alpine lake toward a mountain range" fetchpriority="high" decoding="async">
    <div class="pub-hero__veil" aria-hidden="true"></div>
    <div class="container pub-hero__content">
        <div class="pub-hero__copy">
            <p class="pub-kicker"><span class="pub-kicker__dot"></span> Travel safety intelligence</p>
            <h1 id="hero-title">Know Before You Go.<br><span>Travel Smarter. Travel Safer.</span></h1>
            <p class="pub-hero__lead">A clearer way to understand destination safety. Explore the signals that matter, review transparent sample assessments and plan with better context.</p>
            <div class="pub-hero__actions">
                <a class="tg-button" href="<?= e(url('destinations.php')) ?>">Explore destinations <span aria-hidden="true">→</span></a>
                <a class="tg-button tg-button--glass" href="#how-it-works">How TravelGuard works</a>
            </div>
            <div class="pub-hero__proof" aria-label="TravelGuard principles">
                <span><?= icon('shield-check') ?> Transparent model</span>
                <span><?= icon('globe') ?> Destination context</span>
                <span><?= icon('compass') ?> Practical planning</span>
            </div>
        </div>
        <aside class="pub-hero-panel" aria-label="TravelGuard model summary">
            <div class="pub-hero-panel__top">
                <span class="pub-hero-panel__icon"><?= icon('shield-check') ?></span>
                <div>
                    <strong>One clear risk picture</strong>
                    <small>Four weighted signals</small>
                </div>
                <span class="pub-demo-tag">Model preview</span>
            </div>
            <div class="pub-hero-panel__score">
                <div class="pub-score-ring"><span>4</span><small>signals</small></div>
                <div class="pub-hero-panel__legend">
                    <?php foreach ($weights as $weight): ?>
                        <div><span><?= e($weight['name']) ?></span><strong><?= (int) $weight['value'] ?>%</strong></div>
                    <?php endforeach; ?>
                </div>
            </div>
            <p class="pub-hero-panel__note">This preview uses sample destination values to demonstrate a rule-based model. It does not display live conditions or make forecasts.</p>
        </aside>
    </div>
    <div class="pub-search-wrap">
        <form class="pub-search" action="<?= e(url('destinations.php')) ?>" method="get" role="search">
            <label class="sr-only" for="home-destination-search">Search destinations</label>
            <span class="pub-search__icon"><?= icon('search') ?></span>
            <input id="home-destination-search" name="q" type="search" placeholder="Where would you like to go?" autocomplete="off">
            <button class="tg-button" type="submit">Find a destination <span aria-hidden="true">→</span></button>
        </form>
        <div class="pub-popular">
            <span>Popular searches</span>
            <?php foreach ($destinations as $destination): ?>
                <a href="<?= e(url('destinations.php?q=' . rawurlencode($destination['name']))) ?>"><?= e($destination['name']) ?></a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="tg-section pub-section" aria-labelledby="signals-title">
    <div class="tg-container">
        <div class="pub-section-heading">
            <div>
                <p class="tg-eyebrow">A transparent model</p>
                <h2 class="tg-heading" id="signals-title">Four signals. One structured assessment.</h2>
            </div>
            <p class="tg-lead">TravelGuard combines the same four categories for every destination, using fixed weights that make the assessment easier to understand.</p>
        </div>
        <div class="pub-signal-grid">
            <?php foreach ($weights as $weight): ?>
                <article class="pub-signal pub-signal--<?= e($weight['key']) ?>">
                    <div class="pub-signal__top">
                        <span class="pub-signal__icon"><?= icon($weight['key'] === 'political' ? 'security' : ($weight['key'] === 'disaster' ? 'alert' : $weight['key'])) ?></span>
                        <strong><?= (int) $weight['value'] ?>%</strong>
                    </div>
                    <h3><?= e($weight['name']) ?></h3>
                    <p><?= e($weight['copy']) ?></p>
                    <span class="pub-signal__weight">Model weight</span>
                </article>
            <?php endforeach; ?>
        </div>
        <p class="pub-inline-note"><?= icon('info') ?> Weights are model configuration, not a statement about current danger at any destination.</p>
    </div>
</section>

<section class="tg-section pub-section pub-section--tint" id="how-it-works" aria-labelledby="how-title">
    <div class="tg-container">
        <div class="pub-section-heading pub-section-heading--center">
            <p class="tg-eyebrow">Simple by design</p>
            <h2 class="tg-heading" id="how-title">From destination search to a more informed journey.</h2>
            <p class="tg-lead">A consistent process helps you understand what the score means, what it does not mean, and what to check next.</p>
        </div>
        <ol class="pub-steps">
            <li><span class="pub-step__number">01</span><span class="pub-step__icon"><?= icon('search') ?></span><h3>Choose a destination</h3><p>Start with a city or country and explore the available destination overview.</p></li>
            <li><span class="pub-step__number">02</span><span class="pub-step__icon"><?= icon('compass') ?></span><h3>Understand the signals</h3><p>Review the model categories, weights, risk bands and data limitations.</p></li>
            <li><span class="pub-step__number">03</span><span class="pub-step__icon"><?= icon('compass') ?></span><h3>Plan with context</h3><p>Use the information as one input alongside official advisories and local guidance.</p></li>
        </ol>
    </div>
</section>

<section class="tg-section pub-section" id="destinations" aria-labelledby="destinations-title">
    <div class="tg-container">
        <div class="pub-section-heading">
            <div>
                <p class="tg-eyebrow">Explore the catalogue</p>
                <h2 class="tg-heading" id="destinations-title">A few places to start your research.</h2>
            </div>
            <a class="pub-text-link" href="<?= e(url('destinations.php')) ?>">View all destinations <span aria-hidden="true">→</span></a>
        </div>
        <div class="pub-demo-banner"><?= icon('info') ?><span><strong>Demo data:</strong> all destination scores and risk labels shown here are illustrative interface examples. They are not live or verified assessments.</span></div>
        <div class="pub-destination-grid pub-destination-grid--featured">
            <?php foreach ($destinations as $destination):
                $level = $levelFor((int) $destination['score']);
                require BASE_PATH . '/includes/destination-card.php';
            endforeach; ?>
        </div>
    </div>
</section>

<section class="tg-section pub-section pub-section--soft">
    <div class="tg-container pub-editorial">
        <div class="pub-editorial__image">
            <img src="<?= e(asset('img/travel/travel-info.jpg')) ?>" data-fallback-src="<?= e(asset('img/travel/fallback.svg')) ?>" alt="Illustrative traveller overlooking a coastal landscape" loading="lazy" decoding="async">
            <span class="pub-editorial__caption">Know the context before the itinerary.</span>
        </div>
        <div class="pub-editorial__copy">
            <p class="tg-eyebrow">Why TravelGuard</p>
            <h2 class="tg-heading">Good travel decisions start with clearer information.</h2>
            <p class="tg-lead">Travel plans are shaped by more than flights and hotels. Conditions can change, different sources can tell different parts of the story, and a single score should never hide its assumptions.</p>
            <ul class="pub-check-list">
                <li><?= icon('check-circle') ?><span>See how weather, health, security and natural hazards are weighted.</span></li>
                <li><?= icon('check-circle') ?><span>Distinguish model configuration from current destination data.</span></li>
                <li><?= icon('check-circle') ?><span>Understand data gaps rather than treating missing information as zero risk.</span></li>
            </ul>
            <a class="tg-button tg-button--secondary" href="<?= e(url('methodology.php')) ?>">Explore the methodology <span aria-hidden="true">→</span></a>
        </div>
    </div>
</section>

<section class="tg-section pub-section" aria-labelledby="trust-title">
    <div class="tg-container">
        <div class="pub-method-panel">
            <div class="pub-method-panel__intro">
                <p class="tg-eyebrow">Trust through transparency</p>
                <h2 class="tg-heading" id="trust-title">A score should explain itself.</h2>
                <p class="tg-lead">TravelGuard is designed around a clear rule-based model. It is intended to organise current-condition signals, not predict the future or replace official advice.</p>
                <a class="pub-text-link" href="<?= e(url('methodology.php')) ?>">See the model and limitations <span aria-hidden="true">→</span></a>
            </div>
            <div class="pub-method-points">
                <div><span><?= icon('compass') ?></span><strong>Fixed weights</strong><small>30 / 25 / 25 / 20 percent</small></div>
                <div><span><?= icon('grid') ?></span><strong>Clear risk bands</strong><small>Four named classification ranges</small></div>
                <div><span><?= icon('file') ?></span><strong>Source-aware design</strong><small>Data provenance and freshness matter</small></div>
                <div><span><?= icon('alert') ?></span><strong>Visible limitations</strong><small>Missing data is never zero risk</small></div>
            </div>
        </div>
    </div>
</section>

<section class="pub-final-cta">
    <div class="tg-container pub-final-cta__inner">
        <div><p class="tg-eyebrow">Your journey, better informed</p><h2>Know more before you go.</h2><p>Explore destination context and understand the model behind the assessment.</p></div>
        <a class="tg-button" href="<?= e(url('destinations.php')) ?>">Explore destinations <span aria-hidden="true">→</span></a>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
