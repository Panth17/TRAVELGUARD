<?php
declare(strict_types=1);

/**
 * Application sidebar (Phase 2C). Included by header.php when $appLayout is true.
 * Uses: $tgNav['app'], $activeApp, $tgSidebarCollapsed, $tgSoon.
 * The user shown here (Alex Morgan) is DEMO content until authentication exists.
 */
$tgActiveApp = isset($activeApp) ? (string) $activeApp : '';
$tgCurrentUser = tg_user() ?? [];
?>
<aside class="app-sidebar" id="app-sidebar" data-app-sidebar>
    <div class="app-sidebar__head">
        <a class="brand" href="<?= e(url()) ?>" aria-label="<?= e(APP_NAME) ?> home">
            <img class="brand__mark" src="<?= e(asset('img/logo-mark.svg')) ?>" alt="" width="34" height="34">
            <span class="brand__name app-collapsible">Travel<span>Guard</span></span>
        </a>
        <button type="button" class="btn btn--icon btn--sm app-sidebar__close" aria-label="Close menu" data-sidebar-close>
            <?= icon('x') ?>
        </button>
    </div>

    <button type="button" class="app-sidebar__collapse" aria-label="Toggle sidebar width"
            aria-controls="app-sidebar" aria-expanded="<?= $tgSidebarCollapsed ? 'false' : 'true' ?>" data-sidebar-collapse data-tooltip="Collapse or expand sidebar">
        <?= icon('chevrons-left', 'icon icon--sm') ?>
    </button>

    <nav class="app-sidebar__nav" aria-label="Application">
        <ul class="app-nav">
<?php foreach ($tgNav['app'] as $key => $item):
    $href = $item['href'];
    $attrs = ($key === $tgActiveApp ? ' aria-current="page"' : '') . ($href === null ? $tgSoon : '');
?>
            <li>
                <a class="app-nav__link" href="<?= $href !== null ? e($href) : '#' ?>"<?= $attrs ?> data-label="<?= e($item['label']) ?>"<?= $tgSidebarCollapsed && $href !== null ? ' title="' . e($item['label']) . '"' : '' ?>>
                    <?= icon($item['icon']) ?>
                    <span class="app-nav__label app-collapsible"><?= e($item['label']) ?></span>
<?php if ($href === null): ?>
                    <span class="badge badge--soon app-collapsible"><span class="sr-only">Coming </span>Soon</span>
<?php endif; ?>
                </a>
            </li>
<?php endforeach; ?>
<?php if (($tgCurrentUser['role'] ?? '') === 'admin'): ?>
            <li><a class="app-nav__link" href="<?= e(url('admin.php')) ?>"<?= $tgActiveApp === 'admin' ? ' aria-current="page"' : '' ?>><?= icon('shield') ?><span class="app-nav__label app-collapsible">Administration</span></a></li>
<?php endif; ?>
        </ul>
    </nav>

    <div class="app-sidebar__foot">
        <div class="dropdown dropdown--up" data-dropdown>
            <button type="button" class="app-user app-user--btn" aria-expanded="false" aria-controls="sidebar-user-panel" data-dropdown-toggle>
                <span class="avatar" aria-hidden="true"><?= e(strtoupper(substr((string)($tgCurrentUser['display_name'] ?? $tgCurrentUser['email'] ?? 'U'),0,1))) ?></span>
                <span class="app-user__text app-collapsible">
                    <strong><?= e($tgCurrentUser['display_name'] ?? $tgCurrentUser['email'] ?? 'Account') ?></strong>
                    <small><?= e(ucfirst((string)($tgCurrentUser['role'] ?? 'user'))) ?></small>
                </span>
                <?= icon('chevron-down', 'icon icon--sm app-user__chevron app-collapsible') ?>
                <span class="sr-only">Profile menu</span>
            </button>
            <div class="dropdown__panel" id="sidebar-user-panel" role="region" aria-label="Profile menu" data-dropdown-panel>
                <ul class="dropdown__list">
                    <li><a class="dropdown__link" href="<?= e(url('profile.php')) ?>"><?= icon('user', 'icon icon--sm') ?>Profile</a></li>
                    <li><a class="dropdown__link" href="<?= e(url('profile.php#preferences-title')) ?>"><?= icon('sliders', 'icon icon--sm') ?>Account settings</a></li>
                    <li><a class="dropdown__link" href="<?= e(url('logout.php')) ?>"><?= icon('logout', 'icon icon--sm') ?>Log out</a></li>
                </ul>
            </div>
        </div>
    </div>
</aside>
