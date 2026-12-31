<?php
declare(strict_types=1);

/**
 * Local-only checker for the landing page photographs (assets/img/travel/).
 * Shows, for every slot: present or missing, pixel size, file size and how much
 * the frame will crop the photo. Same access rules as tests/db-test.php.
 */

require_once __DIR__ . '/../includes/bootstrap.php';

if (APP_ENV !== 'local' || !is_local_request()) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Not Found';
    exit;
}

header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');

// file => [slot description, frame ratio (width / height), recommended minimum width in px]
$slots = [
    'hero.jpg'        => ['Hero photograph (wide responsive frame)', 16 / 9, 1600],
    'tokyo.jpg'       => ['Tokyo destination card (wide landscape)', 16 / 9, 1600],
    'bali.jpg'        => ['Bali destination card (wide landscape)', 16 / 9, 1600],
    'london.jpg'      => ['London destination card (wide landscape)', 16 / 9, 1600],
    'singapore.jpg'   => ['Singapore destination card (wide landscape)', 16 / 9, 1600],
    'dubai.jpg'       => ['Dubai destination card (wide landscape)', 16 / 9, 1600],
    'travel-info.jpg' => ['Travel information editorial image', 3 / 2, 1000],
];

$dir     = BASE_PATH . '/assets/img/travel/';
$allowed = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];
$rows    = [];

foreach ($slots as $file => [$label, $ratio, $minWidth]) {
    $path  = $dir . $file;
    $notes = [];
    $ok    = true;
    $detail = 'Missing. The page will use the bundled local SVG fallback until this photo file is restored.';

    if (is_file($path)) {
        $info = @getimagesize($path);
        if ($info === false || !in_array($info[2], $allowed, true)) {
            $ok = false;
            $detail = 'File exists but is not a readable JPG, PNG or WebP image.';
        } else {
            [$w, $h] = $info;
            $kb      = (int) round(filesize($path) / 1024);
            $actual  = $w / max($h, 1);
            // Share of the photo that the frame cuts away (0 = none).
            $crop    = $actual > $ratio ? 1 - ($ratio / $actual) : 1 - ($actual / $ratio);
            $detail  = sprintf('%d x %d px, %d KB, ratio %.2f, frame crops about %d%% of the photo', $w, $h, $kb, $actual, (int) round($crop * 100));

            if ($w < $minWidth) {
                $notes[] = "Narrow for this slot (aim for at least {$minWidth}px wide); it may look soft on large screens.";
            }
            if ($kb > 400) {
                $notes[] = 'Large file (over 400 KB); compress it to keep the page fast.';
            }
            if ($crop > 0.35) {
                $notes[] = 'The frame will crop more than a third of this photo; adjust the CSS object-position or choose a closer aspect ratio.';
            }
        }
    } else {
        $ok = false;
    }

    $rows[] = ['file' => $file, 'label' => $label, 'ok' => $ok, 'detail' => $detail, 'notes' => $notes];
}

$present = count(array_filter($rows, static fn (array $r): bool => $r['ok']));

$pageTitle = 'Photo check';
$noIndex   = true;
require __DIR__ . '/../includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="section__head">
            <span class="eyebrow">Local diagnostics</span>
            <h1>Landing page photos</h1>
            <p>Checks the seven image slots in <code>assets/img/travel/</code>. Visible only on localhost while <code>APP_ENV=local</code>.</p>
        </div>

        <div class="glass status-panel">
            <div class="status-panel__top">
                <span class="pill <?= $present === count($rows) ? 'pill--ok' : 'pill--fail' ?>"><?= e($present) ?> of <?= e(count($rows)) ?> photos added</span>
                <a class="btn btn--ghost btn--sm" href="<?= e(url('tests/image-check.php')) ?>">Re-check</a>
            </div>

            <ul class="status-list">
<?php foreach ($rows as $r): ?>
                <li class="status-item <?= $r['ok'] ? 'is-ok' : 'is-fail' ?>">
                    <span class="status-item__dot"></span>
                    <div class="status-item__body">
                        <div class="status-item__label"><code><?= e($r['file']) ?></code> &middot; <?= e($r['label']) ?></div>
                        <div class="status-item__detail"><?= e($r['detail']) ?></div>
<?php foreach ($r['notes'] as $note): ?>
                        <div class="status-item__hint"><?= e($note) ?></div>
<?php endforeach; ?>
                    </div>
                    <span class="status-item__state"><?= $r['ok'] ? 'Added' : 'Missing' ?></span>
                </li>
<?php endforeach; ?>
            </ul>

            <p class="status-panel__foot">
                Checked at <?= e(gmdate('Y-m-d H:i:s')) ?> UTC. Delete the <code>tests/</code> folder before deploying.
            </p>
        </div>
    </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
