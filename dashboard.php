<?php
declare(strict_types=1);

/**
 * TRAVELGUARD - authenticated user dashboard.
 *
 * The page requires a signed-in user and reads available workspace records from
 * the database. Any fallback/example presentation remains illustrative and is
 * not a live provider feed or a newly calculated risk assessment.
 */

require_once __DIR__ . '/includes/bootstrap.php';
$user = tg_require_user();
require_once __DIR__ . '/includes/icons.php';

$riskConfig = require BASE_PATH . '/config/risk.php';
require_once BASE_PATH . '/includes/risk-engine.php';

/** Classification uses the same centralized score-band function as the engine. */
$levelFor = static function (float $score) use ($riskConfig): array {
    $key = tg_risk_level($score);
    foreach ($riskConfig['levels'] as $level) if ($level['key'] === $key) return $level;
    return $riskConfig['levels'][0];
};

/* ---------- Database-backed dashboard data -------------------------------- */
$today = new DateTimeImmutable('today');
$dbAvailable = false; $stats=[]; $markers=[]; $distribution=[]; $alerts=[]; $saved=[]; $trips=[]; $activity=[];
$levelLabels=[]; foreach($riskConfig['levels'] as $l)$levelLabels[$l['key']]=$l['label'];
try {
 $pdo=db(); $dbAvailable=true;
 $count=static function(string $sql,array $params=[])use($pdo):int{$q=$pdo->prepare($sql);$q->execute($params);return(int)$q->fetchColumn();};
 $stats=[
 ['icon'=>'globe','label'=>'Published Destinations','value'=>$count("SELECT COUNT(*) FROM destinations WHERE status='published'"),'pad'=>0,'note'=>'Published catalogue records'],
 ['icon'=>'alert','label'=>'Active Safety Alerts','value'=>$count("SELECT COUNT(*) FROM alerts WHERE alert_status='active' AND (valid_until IS NULL OR valid_until>UTC_TIMESTAMP())"),'pad'=>0,'note'=>'Verified active alert records'],
 ['icon'=>'bookmark','label'=>'Saved Destinations','value'=>$count('SELECT COUNT(*) FROM saved_destinations WHERE user_id=:uid',[':uid'=>$user['id']]),'pad'=>0,'note'=>'Your saved places'],
 ['icon'=>'briefcase','label'=>'Upcoming Trips','value'=>$count("SELECT COUNT(*) FROM trips WHERE user_id=:uid AND trip_status IN ('draft','planned') AND (end_date IS NULL OR end_date>=UTC_DATE())",[':uid'=>$user['id']]),'pad'=>0,'note'=>'Your upcoming trip records']];
 $m=$pdo->query("SELECT d.city AS name,d.country,d.latitude AS lat,d.longitude AS lng,a.overall_score AS score,a.risk_level AS level FROM destinations d JOIN risk_assessments a ON a.id=(SELECT a2.id FROM risk_assessments a2 JOIN risk_assessment_lifecycle l2 ON l2.risk_assessment_id=a2.id WHERE a2.destination_id=d.id AND a2.assessment_status='complete' AND l2.publication_status='published' AND (l2.valid_until IS NULL OR l2.valid_until>=UTC_TIMESTAMP()) ORDER BY a2.assessed_at DESC,a2.id DESC LIMIT 1) WHERE d.status='published' AND d.latitude IS NOT NULL AND d.longitude IS NOT NULL LIMIT 100");
 foreach($m->fetchAll() as $r){$r['label']=$levelLabels[$r['level']]??ucfirst((string)$r['level']);$markers[]=$r;}
 $dist=$pdo->query("SELECT a.risk_level,COUNT(*) AS total FROM destinations d JOIN risk_assessments a ON a.id=(SELECT a2.id FROM risk_assessments a2 JOIN risk_assessment_lifecycle l2 ON l2.risk_assessment_id=a2.id WHERE a2.destination_id=d.id AND a2.assessment_status='complete' AND l2.publication_status='published' AND (l2.valid_until IS NULL OR l2.valid_until>=UTC_TIMESTAMP()) ORDER BY a2.assessed_at DESC,a2.id DESC LIMIT 1) WHERE d.status='published' GROUP BY a.risk_level")->fetchAll();
 $distMap=[];$distTotal=0;foreach($dist as $r){$distMap[$r['risk_level']]=(int)$r['total'];$distTotal+=(int)$r['total'];}
 foreach($riskConfig['levels'] as $l){$n=$distMap[$l['key']]??0;$distribution[]=['key'=>$l['key'],'label'=>$l['label'].' Risk','pct'=>$distTotal?round($n*100/$distTotal):0,'count'=>$n];}
 $distSummary=$distTotal?implode(', ',array_map(static fn($d)=>$d['label'].' '.$d['count'],$distribution)):'No complete assessments available';
 $aq=$pdo->query("SELECT a.title,a.severity,a.created_at,d.city,d.country FROM alerts a JOIN destinations d ON d.id=a.destination_id WHERE a.alert_status='active' AND (a.valid_until IS NULL OR a.valid_until>UTC_TIMESTAMP()) ORDER BY a.created_at DESC LIMIT 8");
 foreach($aq->fetchAll() as $a)$alerts[]=['icon'=>'alert','title'=>$a['title'],'place'=>$a['city'].', '.$a['country'],'category'=>'Verified alert','time'=>date('j M Y H:i',strtotime($a['created_at'])),'level'=>$a['severity']];
 $sq=$pdo->prepare('SELECT d.city AS name,d.country,d.image_path FROM saved_destinations s JOIN destinations d ON d.id=s.destination_id WHERE s.user_id=:uid ORDER BY s.created_at DESC LIMIT 6');$sq->execute([':uid'=>$user['id']]);
 foreach($sq->fetchAll() as $d)$saved[]=['name'=>$d['name'],'country'=>$d['country'],'score'=>null,'photo'=>$d['image_path']?basename($d['image_path']):null];
 $tq=$pdo->prepare("SELECT t.name,t.start_date,t.end_date,t.trip_status,COALESCE(GROUP_CONCAT(CONCAT(d.city,', ',d.country) ORDER BY td.sort_order SEPARATOR ' · '),'No destinations added') AS country FROM trips t LEFT JOIN trip_destinations td ON td.trip_id=t.id LEFT JOIN destinations d ON d.id=td.destination_id WHERE t.user_id=:uid AND (t.end_date IS NULL OR t.end_date>=UTC_DATE()) GROUP BY t.id ORDER BY t.start_date ASC LIMIT 8");$tq->execute([':uid'=>$user['id']]);
 foreach($tq->fetchAll() as $t)$trips[]=['name'=>$t['name'],'country'=>$t['country'],'status'=>ucfirst($t['trip_status']),'badge'=>$t['trip_status']==='planned'?'active':'pending','dates'=>$t['start_date']?date('j M',strtotime($t['start_date'])).($t['end_date']?' – '.date('j M Y',strtotime($t['end_date'])):''):'Dates not set'];
 $uq=$pdo->prepare('SELECT activity_code,description,created_at FROM user_activity WHERE user_id=:uid ORDER BY created_at DESC LIMIT 6');$uq->execute([':uid'=>$user['id']]);$activity=$uq->fetchAll();
} catch(Throwable $e) {
 $dbAvailable=false; app_log('warning','Dashboard database data unavailable',['exception'=>get_class($e)]);
 $stats=[['icon'=>'globe','label'=>'Published Destinations','value'=>0,'pad'=>0,'note'=>'Database unavailable'],['icon'=>'alert','label'=>'Active Safety Alerts','value'=>0,'pad'=>0,'note'=>'Database unavailable'],['icon'=>'bookmark','label'=>'Saved Destinations','value'=>0,'pad'=>0,'note'=>'Database unavailable'],['icon'=>'briefcase','label'=>'Upcoming Trips','value'=>0,'pad'=>0,'note'=>'Database unavailable']];
 $distSummary='No complete assessments available';foreach($riskConfig['levels'] as $l)$distribution[]=['key'=>$l['key'],'label'=>$l['label'].' Risk','pct'=>0,'count'=>0];
}
$thumb=static function(?string $photo):string{
 if($photo!==null&&preg_match('/^[A-Za-z0-9._-]+$/D',$photo)===1&&is_file(BASE_PATH.'/assets/img/travel/'.$photo))return '<span class="db-thumb"><img src="'.e(asset('img/travel/'.$photo)).'" data-fallback-src="'.e(asset('img/travel/fallback.svg')).'" alt="" loading="lazy" decoding="async"></span>';
 return '<span class="db-thumb db-thumb--fallback" aria-hidden="true">'.icon('pin','icon icon--lg').'</span>';
};

/* ---------- Page setup --------------------------------------------------- */

$pageTitle   = 'Dashboard';
$noIndex     = true;
$appLayout   = true;
$activeApp   = 'overview';
$appTitle    = 'Overview';
$breadcrumbs = [['Workspace', null], ['Overview', null]];
$pageStyles  = [
    asset('css/vendor/leaflet.css'),
    asset('css/app.css'),
    asset('css/dashboard.css'),
    asset('css/app-refresh.css'),
];
$pageScripts = [
    asset('js/vendor/chart.umd.min.js'),
    asset('js/vendor/leaflet.js'),
    asset('js/app-shell.js'),
    asset('js/dashboard.js'),
];

require __DIR__ . '/includes/header.php';
?>

<div class="db">

    <p class="notice db-notice">
        <?= icon('info', 'icon icon--sm') ?>
        <span><strong><?= $dbAvailable ? 'Account data.' : 'Database unavailable.' ?></strong> Counts and lists below come from your database. Only complete stored assessments appear on the risk map.</span>
    </p>

    <!-- ================= Welcome ================= -->
    <section class="db-welcome" aria-labelledby="welcome-title">
        <div>
            <h1 id="welcome-title"><span data-greeting>Good morning</span>, <?= e($user['display_name'] ?? $user['email']) ?></h1>
            <p>Here&rsquo;s your travel safety overview.</p>
        </div>
        <div class="db-welcome__meta">
            <span class="demo-tag"><?= $dbAvailable ? "Database" : "Unavailable" ?></span>
            <span class="db-date"><?= icon('calendar', 'icon icon--sm') ?><time datetime="<?= e($today->format('Y-m-d')) ?>" data-today><?= e($today->format('l, j F Y')) ?></time></span>
        </div>
    </section>

    <!-- ================= Statistics ================= -->
    <section aria-label="Summary statistics from your account and published records">
        <ul class="db-stats">
<?php foreach ($stats as $s): ?>
            <li class="card stat-card">
                <span class="stat-card__icon"><?= icon($s['icon'], 'icon icon--lg') ?></span>
                <div>
                    <p class="stat-card__label"><?= e($s['label']) ?></p>
                    <p class="stat-card__value"><span data-count="<?= (int) $s['value'] ?>" data-pad="<?= (int) $s['pad'] ?>"><?= e($s['pad'] > 0 ? str_pad((string) $s['value'], (int) $s['pad'], '0', STR_PAD_LEFT) : (string) $s['value']) ?></span></p>
                    <p class="stat-card__note"><?= e($s['note']) ?></p>
                </div>
            </li>
<?php endforeach; ?>
        </ul>
    </section>

    <div class="db-grid">

        <!-- ================= Global risk map ================= -->
        <section class="card db-card db-col-8" aria-labelledby="map-title">
            <div class="db-card__head">
                <div>
                    <h2 id="map-title">Global Risk Overview</h2>
                    <p>Latest complete assessments only</p>
                </div>
                <span class="demo-tag"><?= $dbAvailable ? "Database" : "Unavailable" ?></span>
            </div>

            <div class="db-map" id="risk-map" role="region" aria-label="Interactive map of destinations with complete assessments"
                 data-markers="<?= e(json_encode($markers, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>"
                 data-land="<?= e(asset('data/world-land.geojson')) ?>"
                 data-tiles="https://tile.openstreetmap.org/{z}/{x}/{y}.png"></div>
            <p class="db-fallback" data-map-fallback>The interactive map could not be loaded. No complete destination assessments are currently available.</p>

            <ul class="db-legend" aria-label="Map legend">
<?php foreach ($riskConfig['levels'] as $l): ?>
                <li><span class="db-swatch db-swatch--<?= e($l['key']) ?>"></span><?= e($l['label']) ?> risk <span class="text-muted">(<?= (int) $l['min'] ?>&ndash;<?= (int) $l['max'] ?>)</span></li>
<?php endforeach; ?>
            </ul>
            <p class="db-map__note">Only destinations with a complete stored assessment are shown. Map tiles &copy; OpenStreetMap contributors.</p>

            <details class="db-details">
                <summary>Show assessed destinations as a list</summary>
                <ul>
<?php foreach ($markers as $m): ?>
                    <li><?= e($m['name']) ?>, <?= e($m['country']) ?> &middot; stored score <?= (int) $m['score'] ?> (<?= e($m['label']) ?>)</li>
<?php endforeach; ?>
                </ul>
            </details>
        </section>

        <!-- ================= Risk distribution ================= -->
        <section class="card db-card db-col-4" aria-labelledby="dist-title">
            <div class="db-card__head">
                <div>
                    <h2 id="dist-title">Risk Distribution</h2>
                    <p>Share of destinations with a complete assessment</p>
                </div>
                <span class="demo-tag"><?= $dbAvailable ? "Database" : "Unavailable" ?></span>
            </div>

            <div class="db-donut-layout">
                <div class="db-donut">
                    <canvas class="db-donut__canvas" id="risk-chart" role="img"
                            aria-label="Donut chart of sample risk distribution: <?= e($distSummary) ?>"
                            data-values="<?= e(json_encode(array_column($distribution, 'pct'))) ?>"
                            data-labels="<?= e(json_encode(array_column($distribution, 'label'))) ?>"></canvas>
                    <div class="db-donut__center"><strong><?= (int)array_sum(array_column($distribution, "count")) ?></strong><span>Assessed</span></div>
                </div>
                <ul class="db-dist">
<?php foreach ($distribution as $d): ?>
                    <li><span class="db-swatch db-swatch--<?= e($d['key']) ?>"></span><span class="db-dist__name"><?= e($d['label']) ?></span><span class="db-dist__pct"><?= (int) $d['pct'] ?>%</span></li>
<?php endforeach; ?>
                </ul>
            </div>
            <p class="db-fallback" data-chart-fallback>The chart could not be loaded. Sample distribution: <?= e($distSummary) ?>.</p>
        </section>

        <!-- ================= Recent alerts ================= -->
        <section class="card db-card db-col-8" aria-labelledby="alerts-title">
            <div class="db-card__head">
                <div>
                    <h2 id="alerts-title">Recent Safety Alerts</h2>
                    <p>Verified assessment-linked alerts</p>
                </div>
                <span class="demo-tag"><?= $dbAvailable ? "Database" : "Unavailable" ?></span>
            </div>
            <ul class="db-alerts">
<?php foreach ($alerts as $a): ?>
                <li class="db-alert">
                    <span class="db-alert__icon"><?= icon($a['icon']) ?></span>
                    <div>
                        <p class="db-alert__title"><?= e($a['title']) ?></p>
                        <p class="db-alert__meta"><span><?= icon('pin', 'icon') ?> <?= e($a['place']) ?></span><span><?= e($a['category']) ?></span></p>
                    </div>
                    <span class="badge badge--<?= e($a['level']) ?>"><?= e($levelLabels[$a['level']] ?? ucfirst($a['level'])) ?></span>
                    <span class="db-alert__time"><?= e($a['time']) ?></span>
                </li>
<?php endforeach; ?>
            </ul>
        </section>

        <!-- ================= Saved destinations ================= -->
        <section class="card db-card db-col-4" aria-labelledby="saved-title">
            <div class="db-card__head">
                <div>
                    <h2 id="saved-title">Saved Destinations</h2>
                    <p>Saved from your account</p>
                </div>
                <span class="demo-tag"><?= $dbAvailable ? "Database" : "Unavailable" ?></span>
            </div>
            <ul class="db-saved">
<?php foreach ($saved as $d):
    $level = $levelFor($d['score']);
?>
                <li>
                    <?= $thumb($d['photo']) ?>
                    <div class="db-saved__body">
                        <p class="db-saved__name"><?= e($d['name']) ?></p>
                        <p class="db-saved__country"><?= e($d['country']) ?></p>
                    </div>
                    <div class="db-saved__score"><span>No complete assessment available.</span></div>
                </li>
<?php endforeach; ?>
            </ul>
        </section>

        <!-- ================= Upcoming trips ================= -->
        <section class="card db-card db-col-12" aria-labelledby="trips-title">
            <div class="db-card__head">
                <div>
                    <h2 id="trips-title">Upcoming Trips</h2>
                    <p>Trips from your account</p>
                </div>
                <span class="demo-tag"><?= $dbAvailable ? "Database" : "Unavailable" ?></span>
            </div>
            <ul class="db-trips">
<?php foreach ($trips as $t): ?>
                <li class="db-trip">
                    <div class="db-trip__top">
                        <div>
                            <h3><?= e($t['name']) ?></h3>
                            <p class="db-trip__country"><?= e($t['country']) ?></p>
                        </div>
                        <span class="badge badge--<?= e($t['badge']) ?>"><?= e($t['status']) ?></span>
                    </div>
                    <p class="db-trip__date"><?= icon('calendar', 'icon icon--sm') ?><?= e($t['dates']) ?></p>
                </li>
<?php endforeach; ?>
            </ul>
        </section>

        <!-- ================= Recent activity ================= -->
        <section class="card db-card db-col-8" aria-labelledby="activity-title">
            <div class="db-card__head">
                <div>
                    <h2 id="activity-title">Recent Activity</h2>
                    <p>Recent account activity</p>
                </div>
                <span class="demo-tag"><?= $dbAvailable ? "Database" : "Unavailable" ?></span>
            </div>
            <ol class="db-activity-list">
<?php if ($activity): foreach ($activity as $item): ?>
                <li><span class="db-activity__icon"><?= icon('activity') ?></span><div><strong><?= e($item['description']) ?></strong><small><?= e($item['activity_code']) ?></small></div><time><?= e(date('j M Y', strtotime($item['created_at']))) ?></time></li>
<?php endforeach; else: ?><li>No recorded account activity yet.</li><?php endif; ?>
            </ol>
        </section>

        <!-- ================= Workspace shortcuts ================= -->
        <section class="card db-card db-col-4" aria-labelledby="shortcuts-title">
            <div class="db-card__head">
                <div>
                    <h2 id="shortcuts-title">Quick Actions</h2>
                    <p>Manage your account and travel plans</p>
                </div>
                <span class="demo-tag">Workspace</span>
            </div>
            <div class="db-shortcuts">
                <a href="<?= e(url('profile.php')) ?>"><?= icon('user') ?><span><strong>Edit your profile</strong><small>Account details and preferences</small></span><?= icon('chevron-right') ?></a>
                <a href="<?= e(url('profile.php#saved-title')) ?>"><?= icon('bookmark') ?><span><strong>Saved destinations</strong><small>Manage your saved places</small></span><?= icon('chevron-right') ?></a>
                <a href="<?= e(url('notifications.php')) ?>"><?= icon('bell') ?><span><strong>Notifications</strong><small>Review and mark alerts as read</small></span><?= icon('chevron-right') ?></a>
            </div>
        </section>
    </div>

    <footer class="db-footer">
        <span>TravelGuard &middot; Account dashboard &middot; &copy; <?= e(date('Y')) ?></span>
        <ul>
            <li><a href="#" data-soon aria-disabled="true" title="Available in a later phase">Privacy</a></li>
            <li><a href="<?= e(url('safety-toolkit.php')) ?>">Safety toolkit</a></li>
        </ul>
    </footer>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
