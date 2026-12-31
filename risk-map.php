<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/icons.php';
require_once BASE_PATH . '/includes/risk-public.php';
require_once BASE_PATH . '/includes/weather.php';

$points = [];
$dbError = false;
try {
    $rows = db()->query("SELECT id,slug,city,country,latitude,longitude FROM destinations WHERE status='published' AND latitude IS NOT NULL AND longitude IS NOT NULL ORDER BY city,country")->fetchAll();
    foreach ($rows as $row) {
        $overall = tg_public_current_assessment(db(), (int)$row['id']);
        try { $weather = tg_weather_latest_for_destination(db(), (int)$row['id']); } catch (Throwable $weatherError) { $weather = null; app_log('notice', 'Weather observations are not installed or currently unavailable on map', ['exception' => get_class($weatherError)]); }
        $overallScore = $overall ? (float)$overall['overall_score'] : null;
        $overallKey = $overall['risk_level'] ?? null;
        $weatherScore = $weather ? (float)$weather['weather_risk_score'] : null;
        $weatherKey = $weather['weather_risk_level'] ?? null;
        $points[] = [
            'name' => $row['city'], 'country' => $row['country'], 'slug' => $row['slug'],
            'lat' => (float)$row['latitude'], 'lng' => (float)$row['longitude'],
            'score' => $overallScore, 'level' => $overallKey, 'key' => $overallKey ?? $weatherKey ?? 'unavailable',
            'weather_score' => $weatherScore, 'weather_level' => $weatherKey,
            'weather_updated_at' => $weather['requested_at'] ?? null,
        ];
    }
} catch (Throwable $e) {
    $dbError = true;
    app_log('warning', 'Risk map data unavailable', ['exception' => get_class($e)]);
}
$pageTitle = 'Global Risk Map';
$pageDescription = 'Published destinations with currently published overall assessments and separate weather screening scores.';
$activeNav = 'risk-map';
$pageStyles = [asset('css/public.css'), asset('css/vendor/leaflet.css'), asset('css/risk-assessment.css')];
$pageScripts = [asset('js/vendor/leaflet.js'), asset('js/public-map.js')];
require __DIR__ . '/includes/header.php';
?>
<section class="pub-page-hero"><div class="tg-container"><p class="tg-eyebrow">Explore geographically</p><h1 class="tg-heading">Global destination risk map.</h1><p class="tg-lead">Published destination locations are shown with verified public assessment data where available. Weather screening remains separate from overall travel risk.</p><div class="pub-breadcrumb"><a href="<?=e(url())?>">Home</a><span>/</span><span>Risk Map</span></div></div></section>
<section class="tg-section pub-section"><div class="tg-container">
<?php if($dbError):?><div class="pub-demo-banner">The destination map is temporarily unavailable. Please try again later.</div><?php else:?>
<div class="pub-demo-banner"><?=icon('info')?><span><strong>Data transparency.</strong> A marker without a complete overall assessment is not assigned an overall score. A weather-only score, when available, is labelled separately.</span></div>
<div class="pub-map-layout"><div class="pub-map-panel"><div class="pub-map-panel__head"><div><p class="tg-eyebrow">Published destinations</p><h2>Destination overview</h2></div><span class="pub-live-label"><i></i> Database-backed data</span></div><div id="tg-public-map" class="pub-map" role="region" aria-label="Map showing published TravelGuard destinations"><p class="pub-map-fallback">The interactive map requires JavaScript and an internet connection. The destination list remains available beside it.</p></div><p class="pub-map-attribution">Map tiles © OpenStreetMap contributors. Weather data by Open-Meteo, CC BY 4.0.</p></div><aside class="pub-map-aside"><h2>Published destinations</h2><p>Overall scores are displayed only when a complete, published, unexpired assessment exists.</p><ul class="pub-map-list" id="tg-map-list"><?php foreach($points as $point):?><li><button type="button" data-map-slug="<?=e($point['slug'])?>"><span class="pub-map-dot pub-map-dot--<?=e($point['key'])?>"></span><span><strong><?=e($point['name'])?></strong><small><?=e($point['country'])?></small></span><b><?=$point['score']===null?'—':e(number_format($point['score'],1))?></b></button></li><?php endforeach;?></ul><?php if(!$points):?><p>No published destinations with coordinates are available.</p><?php endif;?><div class="pub-map-legend"><strong>Marker interpretation</strong><span>Overall risk: complete published assessment only</span><span>Weather risk: separate weather screening</span><span>Grey marker: no current risk data</span></div></aside></div>
<?php endif;?></div></section>
<script>window.TG_PUBLIC_MAP_POINTS=<?=json_encode($points,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_SLASHES)?>;window.TG_PUBLIC_BASE=<?=json_encode(url(),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>;</script>
<?php require __DIR__.'/includes/footer.php';?>
