<?php
declare(strict_types=1);

/**
 * TRAVELGUARD - component library preview (Phase 2D).
 * A living style guide for the shared UI components. All content is sample content.
 * Behaviour comes from assets/js/components.js; styles from assets/css/components.css.
 */

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/icons.php';

$sections = [
    'buttons'   => 'Buttons',
    'badges'    => 'Badges',
    'alerts'    => 'Alerts',
    'forms'     => 'Forms',
    'cards'     => 'Cards',
    'dropdowns' => 'Dropdown menus',
    'modals'    => 'Modal dialogs',
    'toasts'    => 'Toast notifications',
    'tabs'      => 'Tabs',
    'tooltips'  => 'Tooltips',
    'states'    => 'Loading and empty states',
];

$variants = ['primary' => 'Primary', 'secondary' => 'Secondary', 'outline' => 'Outline', 'ghost' => 'Ghost', 'danger' => 'Danger'];

$filterItems = ['Tokyo, Japan', 'Bali, Indonesia', 'London, United Kingdom', 'Singapore', 'Dubai, United Arab Emirates', 'Paris, France'];

$pageTitle   = 'Component library';
$pageDescription = 'Reusable TravelGuard interface components: buttons, badges, alerts, forms, cards, menus, dialogs, toasts, tabs, tooltips and states.';
$noIndex     = true;
$activeNav   = '';
$pageStyles  = [asset('css/components-page.css')];

require __DIR__ . '/includes/header.php';
?>

<section class="cl-hero">
    <div class="container">
        <span class="eyebrow">Design system</span>
        <h1>Component library</h1>
        <p class="text-lead">The shared building blocks behind the TravelGuard landing page and dashboard. Every control on this page is live: try the keyboard, the menus, the dialogs and the forms.</p>
        <p class="notice cl-notice">
            <?= icon('info', 'icon icon--sm') ?>
            <span><strong>Sample content.</strong> Names, scores, alerts and messages shown here are demonstration data for the interface. Nothing is sent, saved or calculated.</span>
        </p>
    </div>
</section>

<div class="container cl">

    <aside class="cl-toc">
        <nav aria-label="On this page" data-toc>
            <p class="cl-toc__title">On this page</p>
            <ol>
<?php foreach ($sections as $id => $label): ?>
                <li><a href="#<?= e($id) ?>"><?= e($label) ?></a></li>
<?php endforeach; ?>
            </ol>
        </nav>
    </aside>

    <div class="cl-main">

        <!-- ======================= A. Buttons ======================= -->
        <section class="cl-section" id="buttons" aria-labelledby="buttons-title">
            <h2 id="buttons-title">Buttons</h2>
            <p class="cl-intro">Five variants in three sizes, plus disabled, loading and icon-only forms. Every state below is also available through the real :hover, :focus-visible and :active styles.</p>

            <div class="cl-specimen">
                <p class="cl-label">Variants</p>
                <div class="cl-row">
                    <button type="button" class="btn btn--primary">Primary</button>
                    <button type="button" class="btn btn--secondary">Secondary</button>
                    <button type="button" class="btn btn--outline">Outline</button>
                    <button type="button" class="btn btn--ghost">Ghost</button>
                    <button type="button" class="btn btn--danger">Danger</button>
                    <button type="button" class="btn btn--primary" disabled>Disabled</button>
                    <button type="button" class="btn btn--outline" data-demo-loading>
                        <span class="spinner" aria-hidden="true"></span><span class="btn__label">Save changes</span>
                    </button>
                    <button type="button" class="btn btn--icon" aria-label="Add destination" data-tooltip="Add destination"><?= icon('plus') ?></button>
                </div>

                <p class="cl-label">Sizes</p>
                <div class="cl-row">
                    <button type="button" class="btn btn--primary btn--sm">Small</button>
                    <button type="button" class="btn btn--primary">Medium</button>
                    <button type="button" class="btn btn--primary btn--lg">Large</button>
                    <button type="button" class="btn btn--outline btn--sm">Small</button>
                    <button type="button" class="btn btn--outline">Medium</button>
                    <button type="button" class="btn btn--outline btn--lg">Large</button>
                    <button type="button" class="btn btn--icon btn--sm" aria-label="Search" data-tooltip="Search"><?= icon('search') ?></button>
                    <button type="button" class="btn btn--icon" aria-label="Notifications" data-tooltip="Notifications"><?= icon('bell') ?></button>
                </div>

                <p class="cl-label">States</p>
                <div class="cl-scroll">
                    <table class="cl-table">
                        <caption class="sr-only">Button states: default, hover, focus, active and disabled, for each variant</caption>
                        <thead>
                            <tr><th scope="col">Variant</th><th scope="col">Default</th><th scope="col">Hover</th><th scope="col">Focus</th><th scope="col">Active</th><th scope="col">Disabled</th></tr>
                        </thead>
                        <tbody>
<?php foreach ($variants as $key => $label): ?>
                            <tr>
                                <th scope="row"><?= e($label) ?></th>
                                <td><button type="button" class="btn btn--<?= e($key) ?> btn--sm"><?= e($label) ?></button></td>
                                <td><button type="button" class="btn btn--<?= e($key) ?> btn--sm is-hover" tabindex="-1"><?= e($label) ?></button></td>
                                <td><button type="button" class="btn btn--<?= e($key) ?> btn--sm is-focus" tabindex="-1"><?= e($label) ?></button></td>
                                <td><button type="button" class="btn btn--<?= e($key) ?> btn--sm is-active" tabindex="-1"><?= e($label) ?></button></td>
                                <td><button type="button" class="btn btn--<?= e($key) ?> btn--sm" disabled><?= e($label) ?></button></td>
                            </tr>
<?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p class="cl-note">Hover, focus and active columns are forced with helper classes for documentation. Real buttons use the same styles.</p>
            </div>
            <p class="cl-classes">Classes: <code>.btn</code> <code>.btn--primary|secondary|outline|ghost|danger|icon</code> <code>.btn--sm|lg|block</code> <code>.is-loading</code></p>
        </section>

        <!-- ======================= B. Badges ======================= -->
        <section class="cl-section" id="badges" aria-labelledby="badges-title">
            <h2 id="badges-title">Badges</h2>
            <p class="cl-intro">Risk badges use the four risk colours from <code>config/risk.php</code>. Hover or focus a risk badge to see its definition.</p>

            <div class="cl-specimen">
                <p class="cl-label">Risk levels</p>
                <div class="cl-row">
                    <span class="badge badge--low" tabindex="0" data-tooltip="Low risk: score 0 to 25">Low</span>
                    <span class="badge badge--moderate" tabindex="0" data-tooltip="Moderate risk: score 26 to 50">Moderate</span>
                    <span class="badge badge--high" tabindex="0" data-tooltip="High risk: score 51 to 75">High</span>
                    <span class="badge badge--critical" tabindex="0" data-tooltip="Critical risk: score 76 to 100">Critical</span>
                </div>
                <p class="cl-label">Status</p>
                <div class="cl-row">
                    <span class="badge badge--active">Active</span>
                    <span class="badge badge--inactive">Inactive</span>
                    <span class="badge badge--pending">Pending</span>
                    <span class="badge badge--verified badge--plain"><?= icon('shield-check') ?>Verified</span>
                    <span class="badge badge--demo">Demo data</span>
                    <span class="badge badge--soon">Soon</span>
                </div>
            </div>
            <p class="cl-classes">Classes: <code>.badge</code> <code>.badge--low|moderate|high|critical</code> <code>.badge--active|inactive|pending|verified|soon</code> <code>.badge--demo</code></p>
        </section>

        <!-- ======================= C. Alerts ======================= -->
        <section class="cl-section" id="alerts" aria-labelledby="alerts-title">
            <h2 id="alerts-title">Alerts</h2>
            <p class="cl-intro">Inline messages for information, success, warnings and errors. Dismissible alerts hand keyboard focus to the next control.</p>

            <div class="cl-specimen" data-alerts>
                <div class="stack-sm">
                    <div class="alert alert--info">
                        <?= icon('info', 'icon alert__icon') ?>
                        <div><p class="alert__title">Information</p><p class="alert__text">Scores on this site are sample values while the interface is being designed.</p></div>
                        <button type="button" class="alert__close" aria-label="Dismiss information alert" data-alert-dismiss><?= icon('x', 'icon icon--sm') ?></button>
                    </div>
                    <div class="alert alert--success">
                        <?= icon('check-circle', 'icon alert__icon') ?>
                        <div><p class="alert__title">Success</p><p class="alert__text">Your sample trip was added to the preview list.</p></div>
                        <button type="button" class="alert__close" aria-label="Dismiss success alert" data-alert-dismiss><?= icon('x', 'icon icon--sm') ?></button>
                    </div>
                    <div class="alert alert--warning">
                        <?= icon('alert', 'icon alert__icon') ?>
                        <div><p class="alert__title">Warning</p><p class="alert__text">Conditions at this sample destination may change. Check official advice before you travel.</p></div>
                        <button type="button" class="alert__close" aria-label="Dismiss warning alert" data-alert-dismiss><?= icon('x', 'icon icon--sm') ?></button>
                    </div>
                    <div class="alert alert--danger" role="alert">
                        <?= icon('x-circle', 'icon alert__icon') ?>
                        <div><p class="alert__title">Something went wrong</p><p class="alert__text">The sample data could not be refreshed. Try again in a moment.</p></div>
                        <button type="button" class="alert__close" aria-label="Dismiss error alert" data-alert-dismiss><?= icon('x', 'icon icon--sm') ?></button>
                    </div>
                </div>
                <p class="cl-row cl-row--end"><button type="button" class="btn btn--outline btn--sm" data-alerts-reset>Restore alerts</button></p>
            </div>
            <p class="cl-classes">Classes: <code>.alert</code> <code>.alert--info|success|warning|danger</code> <code>.alert__icon|title|text|close</code></p>
        </section>

        <!-- ======================= D. Forms ======================= -->
        <section class="cl-section" id="forms" aria-labelledby="forms-title">
            <h2 id="forms-title">Forms</h2>
            <p class="cl-intro">Every control has a visible label, helper text where it helps, and an error state announced to assistive technology.</p>

            <div class="cl-two">
                <div class="cl-specimen">
                    <p class="cl-label">Controls</p>
                    <div class="stack-form">
                        <div class="field">
                            <label class="label" for="f-name">Full name</label>
                            <input class="input" id="f-name" type="text" autocomplete="off" placeholder="Alex Morgan" aria-describedby="f-name-help">
                            <p class="help" id="f-name-help">Helper text explains what to enter.</p>
                        </div>
                        <div class="field">
                            <label class="label" for="f-email">Email</label>
                            <div class="input-group">
                                <?= icon('mail') ?>
                                <input class="input" id="f-email" type="email" autocomplete="off" placeholder="name@example.com">
                            </div>
                        </div>
                        <div class="field">
                            <label class="label" for="f-pass">Password</label>
                            <div class="input-group input-group--action">
                                <?= icon('lock') ?>
                                <input class="input" id="f-pass" type="password" autocomplete="off" value="sample-password">
                                <button type="button" class="input-action" aria-label="Show password" aria-pressed="false" data-toggle-password="f-pass"><?= icon('eye', 'icon') ?></button>
                            </div>
                        </div>
                        <div class="field">
                            <label class="label" for="f-search">Search</label>
                            <div class="input-group">
                                <?= icon('search') ?>
                                <input class="input" id="f-search" type="search" autocomplete="off" placeholder="Search destinations">
                            </div>
                        </div>
                        <div class="field">
                            <label class="label" for="f-select">Region</label>
                            <select class="select" id="f-select">
                                <option>Asia</option><option>Europe</option><option>Middle East</option><option>Oceania</option>
                            </select>
                        </div>
                        <div class="field">
                            <label class="label" for="f-notes">Notes</label>
                            <textarea class="textarea" id="f-notes" rows="3" placeholder="Anything to remember about this trip?"></textarea>
                        </div>
                        <div class="field">
                            <label class="label" for="f-disabled">Disabled input</label>
                            <input class="input" id="f-disabled" type="text" value="Not editable" disabled>
                        </div>
                        <div class="field field--error">
                            <label class="label" for="f-error">Email with an error</label>
                            <input class="input" id="f-error" type="email" value="alex@" aria-invalid="true" aria-describedby="f-error-msg">
                            <p class="field-error" id="f-error-msg">Enter a valid email address, for example name@example.com.</p>
                        </div>
                    </div>
                </div>

                <div class="stack-form">
                    <div class="cl-specimen">
                        <p class="cl-label">Choices</p>
                        <div class="stack-sm">
                            <label class="check"><input type="checkbox" checked><span>Email me about sample alerts</span></label>
                            <label class="check"><input type="checkbox"><span>Include natural disasters</span></label>
                            <label class="check"><input type="checkbox" disabled><span>Disabled option</span></label>
                        </div>
                        <fieldset class="fieldset cl-gap">
                            <legend class="label">Travel style</legend>
                            <div class="stack-sm">
                                <label class="check"><input type="radio" name="style" checked><span>City break</span></label>
                                <label class="check"><input type="radio" name="style"><span>Outdoor adventure</span></label>
                                <label class="check"><input type="radio" name="style"><span>Family trip</span></label>
                            </div>
                        </fieldset>
                        <div class="stack-sm cl-gap">
                            <label class="switch" for="sw-alerts"><input class="switch__input" type="checkbox" role="switch" id="sw-alerts" checked><span class="switch__track"></span><span>Alert notifications: <strong data-switch-output="sw-alerts"></strong></span></label>
                            <label class="switch" for="sw-weekly"><input class="switch__input" type="checkbox" role="switch" id="sw-weekly"><span class="switch__track"></span><span>Weekly summary: <strong data-switch-output="sw-weekly"></strong></span></label>
                            <label class="switch" for="sw-off"><input class="switch__input" type="checkbox" role="switch" id="sw-off" disabled><span class="switch__track"></span><span>Disabled switch</span></label>
                        </div>
                    </div>

                    <div class="cl-specimen">
                        <p class="cl-label">Validation demo <span class="badge badge--demo">Demo data</span></p>
                        <form class="stack-form" data-validate-form novalidate>
                            <div class="field">
                                <label class="label" for="v-email">Email</label>
                                <input class="input" id="v-email" type="email" autocomplete="off" data-rules="required email" aria-describedby="v-email-help v-email-err">
                                <p class="help" id="v-email-help">Try an invalid address, then correct it.</p>
                                <p class="field-error" id="v-email-err" aria-live="polite" hidden></p>
                            </div>
                            <div class="field">
                                <label class="label" for="v-pass">Password</label>
                                <div class="input-group input-group--action">
                                    <?= icon('lock') ?>
                                    <input class="input" id="v-pass" type="password" autocomplete="off" data-rules="required minlength" data-minlength="8" aria-describedby="v-pass-help v-pass-err">
                                    <button type="button" class="input-action" aria-label="Show password" aria-pressed="false" data-toggle-password="v-pass"><?= icon('eye', 'icon') ?></button>
                                </div>
                                <p class="help" id="v-pass-help">At least 8 characters.</p>
                                <p class="field-error" id="v-pass-err" aria-live="polite" hidden></p>
                            </div>
                            <div class="field">
                                <label class="check"><input id="v-consent" type="checkbox" data-rules="required" data-msg-required="Please confirm to continue." aria-describedby="v-consent-err"><span>I understand this is a demonstration form</span></label>
                                <p class="field-error" id="v-consent-err" aria-live="polite" hidden></p>
                            </div>
                            <div class="cl-row"><button type="submit" class="btn btn--primary">Validate form</button></div>
                            <p class="cl-note">Checked in your browser only. Nothing is sent or stored.</p>
                        </form>
                    </div>
                </div>
            </div>
            <p class="cl-classes">Classes: <code>.field</code> <code>.label</code> <code>.input</code> <code>.select</code> <code>.textarea</code> <code>.input-group</code> <code>.check</code> <code>.switch</code> <code>.help</code> <code>.field-error</code> <code>.field--error</code></p>
        </section>

        <!-- ======================= E. Cards ======================= -->
        <section class="cl-section" id="cards" aria-labelledby="cards-title">
            <h2 id="cards-title">Cards</h2>
            <p class="cl-intro">Six card patterns share the same surface, border and spacing. All values are sample data.</p>

            <div class="cl-grid">
                <article class="card stat-card">
                    <span class="stat-card__icon"><?= icon('alert', 'icon icon--lg') ?></span>
                    <div>
                        <p class="stat-card__label">Active Safety Alerts</p>
                        <p class="stat-card__value">08</p>
                        <p class="stat-card__note">Sample active alerts</p>
                    </div>
                </article>

                <article class="card dest-card">
                    <div class="dest-card__media" aria-hidden="true"><span class="demo-tag">Sample data</span><?= icon('pin', 'icon icon--lg') ?></div>
                    <div class="dest-card__body">
                        <div class="dest-card__head">
                            <div><h3>Singapore</h3><p class="dest-card__country"><?= icon('pin', 'icon icon--sm') ?>Singapore</p></div>
                            <span class="badge badge--low">Low risk</span>
                        </div>
                        <div class="meter" role="img" aria-label="Sample score 18 out of 100, low risk"><span class="meter__fill meter__fill--low" style="width:18%"></span></div>
                        <div class="dest-card__foot"><span>Sample score <strong>18</strong>/100</span><button type="button" class="btn btn--ghost btn--sm" data-toast="info" data-toast-title="Demo action" data-toast-message="Destination pages arrive in a later phase.">View details</button></div>
                    </div>
                </article>

                <article class="card risk-summary">
                    <div class="risk-summary__top">
                        <div>
                            <p class="cl-label">Risk summary <span class="badge badge--demo">Demo data</span></p>
                            <p class="risk-summary__score"><strong>36</strong>/100</p>
                        </div>
                        <span class="badge badge--moderate">Moderate</span>
                    </div>
                    <ul class="risk-summary__rows">
                        <li class="risk-summary__row"><div class="risk-summary__label"><span>Weather (30%)</span><span>42</span></div><div class="meter"><span class="meter__fill meter__fill--moderate" style="width:42%"></span></div></li>
                        <li class="risk-summary__row"><div class="risk-summary__label"><span>Health (25%)</span><span>28</span></div><div class="meter"><span class="meter__fill meter__fill--moderate" style="width:28%"></span></div></li>
                        <li class="risk-summary__row"><div class="risk-summary__label"><span>Security (25%)</span><span>35</span></div><div class="meter"><span class="meter__fill meter__fill--moderate" style="width:35%"></span></div></li>
                        <li class="risk-summary__row"><div class="risk-summary__label"><span>Natural disaster (20%)</span><span>40</span></div><div class="meter"><span class="meter__fill meter__fill--moderate" style="width:40%"></span></div></li>
                    </ul>
                </article>

                <article class="card alert-card">
                    <span class="alert-card__icon"><?= icon('weather') ?></span>
                    <div>
                        <p class="alert-card__title">Severe weather advisory</p>
                        <p class="alert-card__meta">Bali, Indonesia &middot; 18 min ago &middot; <span class="badge badge--demo">Demo data</span></p>
                    </div>
                    <span class="badge badge--high">High</span>
                    <p class="alert-card__text">Heavy rain is possible across the sample region. This is a fictional record for demonstration.</p>
                </article>

                <article class="card info-card">
                    <span class="card__icon"><?= icon('shield-check', 'icon icon--lg') ?></span>
                    <h3>How scores are built</h3>
                    <p>Four categories with fixed weights make up each destination score, so results are easy to compare.</p>
                    <a class="info-card__link" href="#tabs">See the categories <?= icon('arrow', 'icon icon--sm') ?></a>
                </article>

                <article class="card">
                    <div class="empty-state">
                        <span class="empty-state__icon"><?= icon('bookmark', 'icon icon--lg') ?></span>
                        <h3>Nothing saved yet</h3>
                        <p>Destinations you save will appear here.</p>
                    </div>
                </article>
            </div>
            <p class="cl-classes">Classes: <code>.card</code> <code>.stat-card</code> <code>.dest-card</code> <code>.risk-summary</code> <code>.alert-card</code> <code>.info-card</code> <code>.empty-state</code> <code>.meter</code></p>
        </section>

        <!-- ======================= F. Dropdowns ======================= -->
        <section class="cl-section" id="dropdowns" aria-labelledby="dropdowns-title">
            <h2 id="dropdowns-title">Dropdown menus</h2>
            <p class="cl-intro">Click or press Enter to open. Escape closes and returns focus to the button. The action menu also supports Arrow keys, Home and End.</p>

            <div class="cl-specimen cl-specimen--menus">
                <div class="cl-row">

                    <div class="dropdown" data-dropdown data-align="start">
                        <button type="button" class="btn btn--outline" aria-expanded="false" aria-controls="dd-user" data-dropdown-toggle>
                            <span class="avatar avatar--sm" aria-hidden="true">AM</span>Alex Morgan<?= icon('chevron-down', 'icon icon--sm') ?>
                        </button>
                        <div class="dropdown__panel" id="dd-user" role="region" aria-label="Account menu" data-dropdown-panel>
                            <div class="dropdown__head dropdown__head--stack"><strong>Alex Morgan</strong><small>Traveller &middot; Demo account</small></div>
                            <ul class="dropdown__list">
                                <li><a class="dropdown__link" href="#tabs"><?= icon('user', 'icon icon--sm') ?>Profile</a></li>
                                <li><a class="dropdown__link" href="#forms"><?= icon('sliders', 'icon icon--sm') ?>Account settings</a></li>
                                <li><button type="button" class="dropdown__link" data-toast="info" data-toast-title="Demo action" data-toast-message="Signing out is not available in the preview."><?= icon('logout', 'icon icon--sm') ?>Log out</button></li>
                            </ul>
                        </div>
                    </div>

                    <div class="dropdown" data-dropdown data-align="start">
                        <button type="button" class="btn btn--icon" aria-expanded="false" aria-controls="dd-notify" aria-label="Notifications, 3 sample notifications" data-dropdown-toggle>
                            <?= icon('bell') ?><span class="notif-dot" aria-hidden="true"></span>
                        </button>
                        <div class="dropdown__panel dropdown__panel--wide" id="dd-notify" role="region" aria-label="Notifications" data-dropdown-panel>
                            <div class="dropdown__head"><strong>Notifications</strong><span class="badge badge--demo">Demo data</span></div>
                            <ul class="dropdown__list">
                                <li class="dropdown__item"><span class="dropdown__icon"><?= icon('weather', 'icon icon--sm') ?></span><span class="dropdown__text">Severe weather advisory for Bali<small>18 min ago</small></span></li>
                                <li class="dropdown__item"><span class="dropdown__icon"><?= icon('health', 'icon icon--sm') ?></span><span class="dropdown__text">Regional health notice for Tokyo<small>2 hours ago</small></span></li>
                                <li class="dropdown__item"><span class="dropdown__icon"><?= icon('alert', 'icon icon--sm') ?></span><span class="dropdown__text">Earthquake activity update for Singapore<small>5 hours ago</small></span></li>
                            </ul>
                            <button type="button" class="dropdown__link dropdown__foot" data-toast="info" data-toast-title="Demo action" data-toast-message="The alerts page arrives in a later phase.">View all alerts</button>
                        </div>
                    </div>

                    <div class="dropdown" data-dropdown data-align="start">
                        <button type="button" class="btn btn--outline" aria-haspopup="menu" aria-expanded="false" aria-controls="dd-actions" data-dropdown-toggle>
                            <?= icon('more') ?>Actions
                        </button>
                        <div class="dropdown__panel" id="dd-actions" role="menu" aria-label="Trip actions" data-dropdown-panel>
                            <ul class="dropdown__list" role="none">
                                <li role="none"><button type="button" role="menuitem" class="dropdown__link" data-toast="info" data-toast-title="Edit" data-toast-message="Demo action: nothing was changed."><?= icon('edit', 'icon icon--sm') ?>Edit</button></li>
                                <li role="none"><button type="button" role="menuitem" class="dropdown__link" data-toast="info" data-toast-title="Duplicate" data-toast-message="Demo action: nothing was copied."><?= icon('copy', 'icon icon--sm') ?>Duplicate</button></li>
                                <li role="none"><button type="button" role="menuitem" class="dropdown__link" data-toast="warning" data-toast-title="Archive" data-toast-message="Demo action: nothing was archived."><?= icon('archive', 'icon icon--sm') ?>Archive</button></li>
                                <li role="none"><div class="dropdown__divider" role="separator"></div></li>
                                <li role="none"><button type="button" role="menuitem" class="dropdown__link dropdown__link--danger" data-toast="error" data-toast-title="Delete" data-toast-message="Demo action: nothing was deleted."><?= icon('trash', 'icon icon--sm') ?>Delete</button></li>
                            </ul>
                        </div>
                    </div>

                </div>
            </div>
            <p class="cl-classes">Markup: <code>[data-dropdown]</code> <code>[data-dropdown-toggle]</code> <code>[data-dropdown-panel]</code> &middot; Classes: <code>.dropdown__panel</code> <code>.dropdown__link</code> <code>.dropdown__list</code></p>
        </section>

        <!-- ======================= G. Modals ======================= -->
        <section class="cl-section" id="modals" aria-labelledby="modals-title">
            <h2 id="modals-title">Modal dialogs</h2>
            <p class="cl-intro">Built on the native dialog element: focus stays inside while open, Escape closes, and focus returns to the button that opened it. The information dialog also closes when you click outside it.</p>

            <div class="cl-specimen">
                <div class="cl-row">
                    <button type="button" class="btn btn--outline" data-modal-open="modal-info"><?= icon('info', 'icon icon--sm') ?>Information</button>
                    <button type="button" class="btn btn--primary" data-modal-open="modal-confirm"><?= icon('check-circle', 'icon icon--sm') ?>Confirmation</button>
                    <button type="button" class="btn btn--outline" data-modal-open="modal-warning"><?= icon('alert', 'icon icon--sm') ?>Warning</button>
                </div>
            </div>
            <p class="cl-classes">Markup: <code>&lt;dialog class="modal"&gt;</code> <code>[data-modal-open]</code> <code>[data-modal-close]</code> <code>data-dismissible="false"</code></p>
        </section>

        <!-- ======================= H. Toasts ======================= -->
        <section class="cl-section" id="toasts" aria-labelledby="toasts-title">
            <h2 id="toasts-title">Toast notifications</h2>
            <p class="cl-intro">Short messages that dismiss themselves after a few seconds. They pause while you hover or focus them and can be closed with the button.</p>

            <div class="cl-specimen">
                <div class="cl-row">
                    <button type="button" class="btn btn--primary" data-toast="success" data-toast-title="Saved" data-toast-message="Your sample preferences were updated (demo).">Success toast</button>
                    <button type="button" class="btn btn--danger" data-toast="error" data-toast-title="Something went wrong" data-toast-message="The sample request failed (demo).">Error toast</button>
                    <button type="button" class="btn btn--outline" data-toast="warning" data-toast-title="Check your details" data-toast-message="A sample warning with advice.">Warning toast</button>
                    <button type="button" class="btn btn--outline" data-toast="info" data-toast-title="Did you know?" data-toast-message="A sample information message.">Information toast</button>
                    <button type="button" class="btn btn--ghost" data-toast-clear>Clear all</button>
                </div>
            </div>
            <p class="cl-classes">Markup: <code>[data-toast="success|error|warning|info"]</code> &middot; Script: <code>TGComponents.toast({ type, title, message })</code></p>
        </section>

        <!-- ======================= I. Tabs ======================= -->
        <section class="cl-section" id="tabs" aria-labelledby="tabs-title">
            <h2 id="tabs-title">Tabs</h2>
            <p class="cl-intro">Switch panels without reloading. Use Left and Right Arrow, Home and End to move between tabs.</p>

            <div class="cl-specimen">
                <div class="tabs" data-tabs>
                    <div class="tabs__list" role="tablist" aria-label="Destination risk categories">
                        <button type="button" class="tabs__tab" role="tab" id="tab-overview" aria-controls="panel-overview" aria-selected="true">Overview</button>
                        <button type="button" class="tabs__tab" role="tab" id="tab-weather" aria-controls="panel-weather" aria-selected="false" tabindex="-1">Weather</button>
                        <button type="button" class="tabs__tab" role="tab" id="tab-health" aria-controls="panel-health" aria-selected="false" tabindex="-1">Health</button>
                        <button type="button" class="tabs__tab" role="tab" id="tab-security" aria-controls="panel-security" aria-selected="false" tabindex="-1">Security</button>
                        <button type="button" class="tabs__tab" role="tab" id="tab-disaster" aria-controls="panel-disaster" aria-selected="false" tabindex="-1">Natural Disaster</button>
                    </div>
                    <div class="tabs__panel" role="tabpanel" id="panel-overview" aria-labelledby="tab-overview" tabindex="0">
                        <p class="cl-label">Sample destination <span class="badge badge--demo">Demo data</span></p>
                        <p><strong>Overview.</strong> A sample destination with an overall score of 36, shown as <span class="badge badge--moderate">Moderate</span>. Each category below adds its weighted share.</p>
                    </div>
                    <div class="tabs__panel" role="tabpanel" id="panel-weather" aria-labelledby="tab-weather" tabindex="0">
                        <p class="cl-label">Weight 30% <span class="badge badge--demo">Demo data</span></p>
                        <p><strong>Weather.</strong> Sample conditions: seasonal rain and warm temperatures. Sample category score 42 <span class="badge badge--moderate">Moderate</span>.</p>
                    </div>
                    <div class="tabs__panel" role="tabpanel" id="panel-health" aria-labelledby="tab-health" tabindex="0">
                        <p class="cl-label">Weight 25% <span class="badge badge--demo">Demo data</span></p>
                        <p><strong>Health.</strong> Sample notes: routine vaccinations recommended, no outbreak notices. Sample category score 28 <span class="badge badge--moderate">Moderate</span>.</p>
                    </div>
                    <div class="tabs__panel" role="tabpanel" id="panel-security" aria-labelledby="tab-security" tabindex="0">
                        <p class="cl-label">Weight 25% <span class="badge badge--demo">Demo data</span></p>
                        <p><strong>Security.</strong> Sample notes: normal precautions advised. Sample category score 35 <span class="badge badge--moderate">Moderate</span>.</p>
                    </div>
                    <div class="tabs__panel" role="tabpanel" id="panel-disaster" aria-labelledby="tab-disaster" tabindex="0">
                        <p class="cl-label">Weight 20% <span class="badge badge--demo">Demo data</span></p>
                        <p><strong>Natural disaster.</strong> Sample notes: occasional minor seismic activity. Sample category score 40 <span class="badge badge--moderate">Moderate</span>.</p>
                    </div>
                </div>
            </div>
            <p class="cl-classes">Markup: <code>[data-tabs]</code> <code>role="tablist|tab|tabpanel"</code> &middot; Classes: <code>.tabs__list</code> <code>.tabs__tab</code> <code>.tabs__panel</code></p>
        </section>

        <!-- ======================= J. Tooltips ======================= -->
        <section class="cl-section" id="tooltips" aria-labelledby="tooltips-title">
            <h2 id="tooltips-title">Tooltips</h2>
            <p class="cl-intro">Short explanations for icons, buttons and labels. They appear on hover and on keyboard focus, flip when there is no room, and Escape hides them.</p>

            <div class="cl-specimen">
                <div class="cl-row">
                    <button type="button" class="btn btn--icon" aria-label="What is a risk score?" data-tooltip="A 0 to 100 sample score. Higher means higher risk."><?= icon('help') ?></button>
                    <button type="button" class="btn btn--outline" data-tooltip="Sample action: nothing is saved">Save destination</button>
                    <span class="badge badge--high" tabindex="0" data-tooltip="High risk: score 51 to 75">High</span>
                    <span class="tt-term" tabindex="0" data-tooltip="Illustrative values that are not live or verified">Sample score</span>
                </div>
            </div>
            <p class="cl-classes">Markup: <code>data-tooltip="Text"</code> on any focusable element (icon-only controls still need an <code>aria-label</code>).</p>
        </section>

        <!-- ======================= K. Loading and empty states ======================= -->
        <section class="cl-section" id="states" aria-labelledby="states-title">
            <h2 id="states-title">Loading and empty states</h2>
            <p class="cl-intro">Spinners and skeletons while content loads, and clear empty states when there is nothing to show.</p>

            <div class="cl-two">
                <div class="cl-specimen">
                    <p class="cl-label">Spinner</p>
                    <div class="cl-row" role="status">
                        <span class="spinner spinner--primary" aria-hidden="true"></span>
                        <span class="spinner spinner--primary spinner--lg" aria-hidden="true"></span>
                        <span class="text-2">Loading sample data&hellip;</span>
                    </div>
                    <p class="cl-label cl-gap">Skeleton card</p>
                    <div class="card" role="status" aria-label="Loading destination">
                        <span class="sr-only">Loading destination</span>
                        <span class="skeleton skeleton--block" aria-hidden="true"></span>
                        <div class="stack-sm cl-gap" aria-hidden="true">
                            <span class="skeleton skeleton--title"></span>
                            <span class="skeleton skeleton--text"></span>
                            <span class="skeleton skeleton--text skeleton--short"></span>
                        </div>
                    </div>
                </div>

                <div class="cl-specimen">
                    <p class="cl-label">Empty destination state</p>
                    <div class="card"><div class="empty-state">
                        <span class="empty-state__icon"><?= icon('globe', 'icon icon--lg') ?></span>
                        <h3>No destinations yet</h3>
                        <p>Search for a place to see its sample risk profile.</p>
                        <button type="button" class="btn btn--primary btn--sm" data-toast="info" data-toast-title="Demo action" data-toast-message="Destination search arrives in a later phase.">Explore destinations</button>
                    </div></div>
                    <p class="cl-label cl-gap">Empty alerts state</p>
                    <div class="card"><div class="empty-state">
                        <span class="empty-state__icon"><?= icon('bell', 'icon icon--lg') ?></span>
                        <h3>You&rsquo;re all caught up</h3>
                        <p>There are no active alerts for your saved places.</p>
                    </div></div>
                </div>
            </div>

            <div class="cl-specimen cl-gap-lg" data-filter>
                <p class="cl-label">No search results state (type to filter these sample destinations)</p>
                <div class="field cl-narrow">
                    <label class="label" for="filter-input">Filter sample destinations</label>
                    <div class="input-group">
                        <?= icon('search') ?>
                        <input class="input" id="filter-input" type="search" autocomplete="off" placeholder="Try &ldquo;bali&rdquo; or &ldquo;zzz&rdquo;" data-filter-input>
                    </div>
                </div>
                <p class="sr-only" role="status" data-filter-status></p>
                <ul class="cl-list" data-filter-list>
<?php foreach ($filterItems as $item): ?>
                    <li><?= icon('pin', 'icon icon--sm') ?><?= e($item) ?></li>
<?php endforeach; ?>
                </ul>
                <div class="card" data-filter-empty hidden><div class="empty-state">
                    <span class="empty-state__icon"><?= icon('search', 'icon icon--lg') ?></span>
                    <h3>No results for &ldquo;<span data-filter-term></span>&rdquo;</h3>
                    <p>Check the spelling or try a different destination.</p>
                    <button type="button" class="btn btn--outline btn--sm" data-filter-clear>Clear search</button>
                </div></div>
            </div>
            <p class="cl-classes">Classes: <code>.spinner</code> <code>.skeleton</code> <code>.empty-state</code></p>
        </section>

    </div>
</div>

<!-- ======================= Dialogs ======================= -->
<dialog class="modal" id="modal-info" aria-labelledby="modal-info-title" aria-describedby="modal-info-desc">
    <div class="modal__head">
        <span class="modal__icon"><?= icon('info', 'icon icon--lg') ?></span>
        <h2 class="modal__title" id="modal-info-title">About sample scores</h2>
        <button type="button" class="btn btn--icon btn--sm modal__close" aria-label="Close dialog" data-modal-close><?= icon('x', 'icon icon--sm') ?></button>
    </div>
    <div class="modal__body" id="modal-info-desc">
        <p>Scores and labels in this preview are illustrative. They are not live, verified or calculated from real data.</p>
        <p>You can close this dialog with the button, the Escape key, or by clicking outside it.</p>
    </div>
    <div class="modal__foot"><button type="button" class="btn btn--primary" data-modal-close autofocus>Got it</button></div>
</dialog>

<dialog class="modal" id="modal-confirm" data-dismissible="false" aria-labelledby="modal-confirm-title" aria-describedby="modal-confirm-desc">
    <div class="modal__head">
        <span class="modal__icon"><?= icon('check-circle', 'icon icon--lg') ?></span>
        <h2 class="modal__title" id="modal-confirm-title">Save this sample trip?</h2>
        <button type="button" class="btn btn--icon btn--sm modal__close" aria-label="Close dialog" data-modal-close><?= icon('x', 'icon icon--sm') ?></button>
    </div>
    <div class="modal__body" id="modal-confirm-desc"><p>This is a demonstration. Confirming shows a message but nothing is saved. Clicking outside does not close this dialog.</p></div>
    <div class="modal__foot">
        <button type="button" class="btn btn--outline" data-modal-close autofocus>Cancel</button>
        <button type="button" class="btn btn--primary" data-modal-close data-modal-confirm data-toast-type="success" data-toast-title="Trip confirmed (demo)" data-toast-message="Nothing was saved.">Confirm</button>
    </div>
</dialog>

<dialog class="modal" id="modal-warning" data-dismissible="false" aria-labelledby="modal-warning-title" aria-describedby="modal-warning-desc">
    <div class="modal__head">
        <span class="modal__icon modal__icon--warning"><?= icon('alert', 'icon icon--lg') ?></span>
        <h2 class="modal__title" id="modal-warning-title">Conditions may have changed</h2>
        <button type="button" class="btn btn--icon btn--sm modal__close" aria-label="Close dialog" data-modal-close><?= icon('x', 'icon icon--sm') ?></button>
    </div>
    <div class="modal__body" id="modal-warning-desc"><p>A sample warning: the destination you selected has a sample High risk label. Review the details before you continue.</p></div>
    <div class="modal__foot">
        <button type="button" class="btn btn--outline" data-modal-close>Go back</button>
        <button type="button" class="btn btn--danger" data-modal-close data-modal-confirm data-toast-type="warning" data-toast-title="Warning acknowledged (demo)" data-toast-message="No changes were made.">I understand</button>
    </div>
</dialog>

<?php require __DIR__ . '/includes/footer.php'; ?>
