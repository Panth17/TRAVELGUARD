<?php
declare(strict_types=1);

/**
 * Application topbar (Phase 2C). Included by header.php when $appLayout is true.
 * Uses: $appTitle, $breadcrumbs ([label, href|null] pairs), $tgSoon.
 * Notifications and the user menu show DEMO content until those features exist.
 */
$tgTitle = isset($appTitle) ? (string) $appTitle : 'Overview';
$tgCurrentUser = tg_user() ?? [];
$tgCrumbs = isset($breadcrumbs) && is_array($breadcrumbs) && $breadcrumbs !== []
    ? $breadcrumbs
    : [['Home', url()], [$tgTitle, null]];

$tgDemoNotifications = [];
?>
<header class="app-topbar">
    <button type="button" class="btn btn--icon app-topbar__menu" aria-label="Open menu"
            aria-controls="app-sidebar" aria-expanded="false" data-sidebar-open data-tooltip="Menu">
        <?= icon('menu') ?>
    </button>

    <div class="app-topbar__heading">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <ol>
<?php foreach ($tgCrumbs as $i => $crumb):
    $crumb = is_array($crumb) ? $crumb : ['label' => (string) $crumb, 'href' => null];
    $label = (string) ($crumb['label'] ?? $crumb[0] ?? '');
    $href = $crumb['href'] ?? $crumb[1] ?? null;
    $last = $i === array_key_last($tgCrumbs);
?>
                <li><?php if (!$last && $href !== null): ?><a href="<?= e($href) ?>"><?= e($label) ?></a><?php else: ?><span<?= $last ? ' aria-current="page"' : '' ?>><?= e($label) ?></span><?php endif; ?></li>
<?php endforeach; ?>
            </ol>
        </nav>
        <p class="app-topbar__title"><?= e($tgTitle) ?></p>
    </div>

    <form class="app-search" role="search" action="<?= e(url('destinations.php')) ?>" method="get">
        <label class="sr-only" for="app-search-input">Search destinations</label>
        <div class="input-group">
            <?= icon('search') ?>
            <input class="input" id="app-search-input" type="search" name="q" autocomplete="off" placeholder="Search destinations">
        </div>
    </form>

    <div class="app-topbar__actions">
        <div class="dropdown" data-dropdown>
            <button type="button" class="btn btn--icon" aria-expanded="false" aria-controls="notif-panel"
                    aria-label="Notifications" data-dropdown-toggle data-tooltip="Notifications">
                <?= icon('bell') ?>
                
            </button>
            <div class="dropdown__panel dropdown__panel--wide" id="notif-panel" role="region" aria-label="Notifications" data-dropdown-panel>
                <div class="dropdown__head">
                    <strong>Notifications</strong>
                    
                </div>
                <ul class="dropdown__list">
                    <li class="dropdown__item"><span class="dropdown__text">Open Alerts &amp; Notifications to view your account records.</span></li>
                </ul>
                <a class="dropdown__foot" href="<?= e(url('app.php?view=alerts')) ?>">View all alerts</a>
            </div>
        </div>

        <div class="dropdown" data-dropdown>
            <button type="button" class="app-user-btn" aria-expanded="false" aria-controls="user-panel" data-dropdown-toggle>
                <span class="avatar avatar--sm" aria-hidden="true"><?= e(strtoupper(substr((string)($tgCurrentUser['display_name'] ?? $tgCurrentUser['email'] ?? 'U'),0,1))) ?></span>
                <span class="app-user-btn__name"><?= e($tgCurrentUser['display_name'] ?? $tgCurrentUser['email'] ?? 'Account') ?></span>
                <?= icon('chevron-down', 'icon icon--sm') ?>
                <span class="sr-only">Account menu</span>
            </button>
            <div class="dropdown__panel" id="user-panel" role="region" aria-label="Account menu" data-dropdown-panel>
                <div class="dropdown__head dropdown__head--stack">
                    <strong><?= e($tgCurrentUser['display_name'] ?? $tgCurrentUser['email'] ?? 'Account') ?></strong>
                    <small><?= e(ucfirst((string)($tgCurrentUser['role'] ?? 'user'))) ?></small>
                </div>
                <ul class="dropdown__list">
                    <li><a class="dropdown__link" href="#"<?= $tgSoon ?>><?= icon('user', 'icon icon--sm') ?>Profile</a></li>
                    <li><a class="dropdown__link" href="<?= e(url('app.php?view=settings')) ?>"><?= icon('sliders', 'icon icon--sm') ?>Account settings</a></li>
                    <li><a class="dropdown__link" href="<?= e(url('logout.php')) ?>"><?= icon('logout', 'icon icon--sm') ?>Log out</a></li>
                </ul>
            </div>
        </div>
    </div>
</header>
