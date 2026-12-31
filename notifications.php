<?php
declare(strict_types=1);
require_once __DIR__.'/includes/bootstrap.php';$user=tg_require_user();
$pageTitle='Notifications';$noIndex=true;$appLayout=true;$activeApp='overview';$appTitle='Notifications';$breadcrumbs=[['Workspace',url('dashboard.php')],['Notifications',null]];
$pageStyles=[asset('css/app.css'),asset('css/profile.css'),asset('css/app-refresh.css')];$pageScripts=[asset('js/app-shell.js'),asset('js/notifications.js')];
require __DIR__.'/includes/header.php';
?>
<div class="pf-wrap"><header class="pf-heading"><div><p class="pf-eyebrow">ACCOUNT UPDATES</p><h1>Notifications</h1><p>Safety alerts associated with your account.</p></div><a class="btn btn--outline" href="<?= e(url('dashboard.php')) ?>">Back to dashboard</a></header>
<div class="pf-alert" id="nt-message" role="status" aria-live="polite" hidden></div>
<section class="card pf-card"><div class="pf-card-head"><div><h2>Your notifications</h2><p id="nt-count">Loading notifications…</p></div><button class="btn btn--outline" id="nt-all" type="button">Mark all as read</button></div><div class="pf-list" id="nt-list"><p class="text-muted">Loading…</p></div></section></div>
<?php require __DIR__.'/includes/footer.php'; ?>