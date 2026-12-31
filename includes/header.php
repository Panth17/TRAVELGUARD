<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

/*
 * Optional variables a page can set BEFORE including this file:
 *   $pageTitle, $pageDescription, $bodyClass, $noIndex (bool), $pageStyles (array of URLs),
 *   $activeNav (key from nav-config.php, e.g. 'home'). Defaults to 'home' on the root index.php.
 *
 * Application layout (Phase 2C): set $appLayout = true to render the sidebar + topbar shell instead of
 * the public header. Extra variables for that layout:
 *   $activeApp   key from nav-config.php 'app' (e.g. 'overview')
 *   $appTitle    page title shown in the topbar
 *   $breadcrumbs list of [label, href|null]; the last item is the current page
 */
$pageTitle       = isset($pageTitle) ? (string) $pageTitle : '';
$pageDescription = isset($pageDescription) ? (string) $pageDescription
    : 'TravelGuard combines weather, health, security and natural-disaster information into a transparent destination risk score.';
$bodyClass       = isset($bodyClass) ? (string) $bodyClass : '';
$noIndex         = isset($noIndex) && $noIndex === true;
$pageStyles      = isset($pageStyles) && is_array($pageStyles) ? $pageStyles : [];
$appLayout       = isset($appLayout) && $appLayout === true;

$documentTitle = $pageTitle !== '' ? $pageTitle . ' | ' . APP_NAME : APP_NAME . ' | ' . APP_TAGLINE;

$tgNav = require __DIR__ . '/nav-config.php';

if (!isset($activeNav)) {
    $tgScript  = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $activeNav = $tgScript === APP_BASE_PATH . '/index.php' ? 'home' : '';
}
$tgActive = (string) $activeNav;

// Attributes for links whose destination does not exist yet (trusted constant string).
$tgSoon = ' data-soon aria-disabled="true" title="Available in a later phase"';

if ($appLayout) {
    require_once __DIR__ . '/icons.php';
    // Sidebar state is remembered in a cookie (set by app-shell.js) so the page renders without a layout jump.
    $tgSidebarCollapsed = ($_COOKIE['tg_sidebar'] ?? '') === 'collapsed';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($documentTitle) ?></title>
    <meta name="description" content="<?= e($pageDescription) ?>">
    <meta name="theme-color" content="#F7FAFC">
    <meta name="color-scheme" content="light">
<?php if ($noIndex): ?>
    <meta name="robots" content="noindex, nofollow">
<?php endif; ?>
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= e($documentTitle) ?>">
    <meta property="og:description" content="<?= e($pageDescription) ?>">

    <link rel="icon" type="image/svg+xml" href="<?= e(asset('img/logo-mark.svg')) ?>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&amp;display=swap">
    <!-- Shared cascade: tokens -> components -> site chrome -> UI foundation -> page styles. -->
    <link rel="stylesheet" href="<?= e(asset('css/design-system.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/components.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/main.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/foundation.css')) ?>">
<?php foreach ($pageStyles as $style): ?>
    <link rel="stylesheet" href="<?= e($style) ?>">
<?php endforeach; ?>

    <script>document.documentElement.classList.add('js');</script>
</head>
<body class="<?= e(trim($bodyClass . ($appLayout ? ' app-body' : ''))) ?>" data-base-path="<?= e(APP_BASE_PATH) ?>">
<a class="skip-link" href="#main-content">Skip to content</a>

<?php if (!$appLayout): ?>
<header class="site-header" data-header>
    <div class="container site-header__inner">
        <a class="brand" href="<?= e(url()) ?>" aria-label="TravelGuard Travel Safety Intelligence, home">
            <img class="brand__mark" src="<?= e(asset('img/logo-mark.svg')) ?>" alt="" width="36" height="36">
            <span class="brand__text">
                <span class="brand__name">Travel<span>Guard</span></span>
                <span class="brand__tagline">Travel Safety Intelligence</span>
            </span>
        </a>

        <nav id="primary-nav" class="primary-nav" aria-label="Primary">
            <ul>
<?php foreach ($tgNav['main'] as $key => $item): ?>
                <li><a class="nav-link" href="<?= $item['href'] !== null ? e($item['href']) : '#' ?>"<?= $key === $tgActive ? ' aria-current="page"' : '' ?><?= $item['href'] === null ? $tgSoon : '' ?>><?= e($item['label']) ?></a></li>
<?php endforeach; ?>
            </ul>
        </nav>

        <div class="site-header__actions">
            <button type="button" class="btn btn--icon" aria-label="Notifications (available in a later phase)" data-soon title="Notifications arrive in a later phase">
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
                <span class="notif-dot" aria-hidden="true"></span>
            </button>
            <a class="btn btn--outline btn--sm" href="<?= $tgNav['auth']['login']['href'] !== null ? e($tgNav['auth']['login']['href']) : '#' ?>"<?= $tgNav['auth']['login']['href'] === null ? $tgSoon : '' ?>><?= e($tgNav['auth']['login']['label']) ?></a>
            <a class="btn btn--primary btn--sm" href="<?= $tgNav['auth']['register']['href'] !== null ? e($tgNav['auth']['register']['href']) : '#' ?>"<?= $tgNav['auth']['register']['href'] === null ? $tgSoon : '' ?>><?= e($tgNav['auth']['register']['label']) ?></a>
            <button class="btn btn--icon nav-toggle" type="button" aria-expanded="false" aria-controls="mobile-drawer" data-nav-toggle>
                <span class="sr-only">Menu</span>
                <span class="nav-toggle__bars" aria-hidden="true"></span>
            </button>
        </div>
    </div>
</header>

<div class="drawer-overlay" data-drawer-overlay aria-hidden="true"></div>
<aside id="mobile-drawer" class="drawer" data-drawer role="dialog" aria-modal="true" aria-label="Site menu" inert>
    <div class="drawer__head">
        <a class="brand" href="<?= e(url()) ?>" aria-label="<?= e(APP_NAME) ?> home">
            <img class="brand__mark" src="<?= e(asset('img/logo-mark.svg')) ?>" alt="" width="32" height="32">
            <span class="brand__name">Travel<span>Guard</span></span>
        </a>
        <button type="button" class="btn btn--icon btn--sm" aria-label="Close menu" data-drawer-close>
            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
        </button>
    </div>
    <nav class="drawer__nav" aria-label="Mobile">
        <ul>
<?php foreach ($tgNav['main'] as $key => $item): ?>
            <li><a class="nav-link" href="<?= $item['href'] !== null ? e($item['href']) : '#' ?>"<?= $key === $tgActive ? ' aria-current="page"' : '' ?><?= $item['href'] === null ? $tgSoon : '' ?>><?= e($item['label']) ?></a></li>
<?php endforeach; ?>
        </ul>
    </nav>
    <div class="drawer__actions">
        <a class="btn btn--outline" href="<?= $tgNav['auth']['login']['href'] !== null ? e($tgNav['auth']['login']['href']) : '#' ?>"<?= $tgNav['auth']['login']['href'] === null ? $tgSoon : '' ?>><?= e($tgNav['auth']['login']['label']) ?></a>
        <a class="btn btn--primary" href="<?= $tgNav['auth']['register']['href'] !== null ? e($tgNav['auth']['register']['href']) : '#' ?>"<?= $tgNav['auth']['register']['href'] === null ? $tgSoon : '' ?>><?= e($tgNav['auth']['register']['label']) ?></a>
    </div>
    <p class="drawer__note"><?= e(APP_TAGLINE) ?></p>
</aside>

<main id="main-content">
<?php else: ?>
<div class="app-shell<?= $tgSidebarCollapsed ? ' is-collapsed' : '' ?>" data-app-shell>
<?php require __DIR__ . '/app-sidebar.php'; ?>
<div class="app-overlay" data-app-overlay aria-hidden="true"></div>
<div class="app-content">
<?php require __DIR__ . '/app-topbar.php'; ?>
<main id="main-content" class="app-main">
<?php endif; ?>
