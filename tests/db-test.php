<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/diagnostics.php';

// Diagnostics are for local development only.
if (APP_ENV !== 'local' || !is_local_request()) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Not Found';
    exit;
}

header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');

$checks = run_diagnostics();
$allOk  = diagnostics_all_ok($checks);

$pageTitle = 'Diagnostics';
$noIndex   = true;
require __DIR__ . '/../includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="section__head">
            <span class="eyebrow">Local diagnostics</span>
            <h1>Environment &amp; database test</h1>
            <p>Apache, PHP, PDO and MySQL checks for this installation. Visible only on localhost while <code>APP_ENV=local</code>.</p>
        </div>

        <div class="glass status-panel">
            <div class="status-panel__top">
                <span class="pill <?= $allOk ? 'pill--ok' : 'pill--fail' ?>"><?= $allOk ? 'All checks passed' : 'Some checks failed' ?></span>
                <a class="btn btn--ghost btn--sm" href="<?= e(url('tests/db-test.php')) ?>">Re-run</a>
            </div>

            <ul class="status-list">
                <?php foreach ($checks as $check): ?>
                    <li class="status-item <?= $check['ok'] ? 'is-ok' : 'is-fail' ?>">
                        <span class="status-item__dot"></span>
                        <div class="status-item__body">
                            <div class="status-item__label"><?= e($check['label']) ?></div>
                            <?php if ($check['detail'] !== ''): ?>
                                <div class="status-item__detail"><?= e($check['detail']) ?></div>
                            <?php endif; ?>
                            <?php if ($check['hint'] !== ''): ?>
                                <div class="status-item__hint">Fix: <?= e($check['hint']) ?></div>
                            <?php endif; ?>
                        </div>
                        <span class="status-item__state"><?= $check['ok'] ? 'Pass' : 'Fail' ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>

            <p class="status-panel__foot">
                Checked at <?= e(gmdate('Y-m-d H:i:s')) ?> UTC. Credentials are never displayed. Delete the <code>tests/</code> folder before deploying.
            </p>
        </div>
    </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>