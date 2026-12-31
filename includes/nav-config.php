<?php
declare(strict_types=1);

/**
 * Navigation shared by header.php, footer.php and the app layout (app-sidebar.php).
 * 'href' => null marks a destination that does not exist yet; it renders as a
 * disabled link (data-soon) instead of a broken URL.
 *
 * Usage: $tgNav = require __DIR__ . '/nav-config.php';
 */
return [
    'main' => [
        'home'           => ['label' => 'Home',           'href' => url()],
        'destinations'   => ['label' => 'Destinations',   'href' => url('destinations.php')],
        'risk-map'       => ['label' => 'Risk Map',       'href' => url('risk-map.php')],
        'travel-plans'   => ['label' => 'Travel Plans',   'href' => url('travel-plans.php')],
        'safety-toolkit' => ['label' => 'Safety Toolkit', 'href' => url('safety-toolkit.php')],
        'about'          => ['label' => 'About',          'href' => url('about.php')],
    ],
    // Authenticated application sidebar (Phase 2C). 'href' => null = page not built yet.
    'app' => [
        'overview'     => ['label' => 'Overview',               'icon' => 'grid',      'href' => url('dashboard.php')],
        'explore'      => ['label' => 'Explore Destinations',   'icon' => 'compass',   'href' => url('app.php?view=explore')],
        'risk-map'     => ['label' => 'Global Risk Map',         'icon' => 'map',       'href' => url('app.php?view=risk-map')],
        'trips'        => ['label' => 'Trip Planner',           'icon' => 'briefcase', 'href' => url('trip-planner.php')],
        'saved'        => ['label' => 'Saved Destinations',     'icon' => 'bookmark',  'href' => url('profile.php#saved-title')],
        'alerts'       => ['label' => 'Alerts & Notifications', 'icon' => 'bell',      'href' => url('notifications.php')],
        'reports'      => ['label' => 'Travel Reports',         'icon' => 'file',      'href' => url('app.php?view=reports')],
        'settings'     => ['label' => 'Settings',               'icon' => 'sliders',   'href' => url('profile.php#preferences-title')],
    ],
    'auth' => [
        'login'    => ['label' => 'Login',   'href' => url('login.php')],
        'register' => ['label' => 'Sign Up', 'href' => url('register.php')],
    ],
    'footer' => [
        'Product' => [
            ['label' => 'Destinations',   'href' => url('destinations.php')],
            ['label' => 'Risk Map',       'href' => url('risk-map.php')],
            ['label' => 'Travel Plans',   'href' => url('travel-plans.php')],
            ['label' => 'Safety Toolkit', 'href' => url('safety-toolkit.php')],
        ],
        'Platform' => [
            ['label' => 'How it works',     'href' => url('#how-it-works')],
            ['label' => 'Risk methodology', 'href' => url('methodology.php')],
            ['label' => 'Data sources',     'href' => url('methodology.php#sources')],
            ['label' => 'About',            'href' => url('about.php')],
            ['label' => 'Dashboard preview', 'href' => url('dashboard.php')],
            ['label' => 'Component library', 'href' => url('components.php')],
        ],
        'Account' => [
            ['label' => 'Login',   'href' => url('login.php')],
            ['label' => 'Sign Up', 'href' => url('register.php')],
        ],
    ],
];
