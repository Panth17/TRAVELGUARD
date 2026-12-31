<?php
declare(strict_types=1);

/* Optional: $pageScripts (array of script URLs) set by the page before including this file. */
$pageScripts = isset($pageScripts) && is_array($pageScripts) ? $pageScripts : [];

$tgNav  = require __DIR__ . '/nav-config.php';
$tgSoon = ' data-soon aria-disabled="true" title="Available in a later phase"';
$appLayout = isset($appLayout) && $appLayout === true;   // set by header.php
?>
<?php if ($appLayout): ?>
</main>
</div><!-- .app-content -->
</div><!-- .app-shell -->
<?php else: ?>
</main>

<footer class="site-footer">
    <div class="container">
        <div class="footer__top">
            <div class="footer__brand">
                <a class="brand" href="<?= e(url()) ?>" aria-label="TravelGuard Travel Safety Intelligence, home">
                    <img class="brand__mark" src="<?= e(asset('img/logo-mark.svg')) ?>" alt="" width="36" height="36">
                    <span class="brand__text">
                        <span class="brand__name">Travel<span>Guard</span></span>
                        <span class="brand__tagline">Travel Safety Intelligence</span>
                    </span>
                </a>
                <p class="footer__about"><?= e(APP_TAGLINE) ?></p>
            </div>

<?php foreach ($tgNav['footer'] as $groupTitle => $links): ?>
            <nav aria-label="<?= e($groupTitle) ?>">
                <h2 class="footer__title"><?= e($groupTitle) ?></h2>
                <ul class="footer__list">
<?php foreach ($links as $link): ?>
                    <li><a href="<?= $link['href'] !== null ? e($link['href']) : '#' ?>"<?= $link['href'] === null ? $tgSoon : '' ?>><?= e($link['label']) ?></a></li>
<?php endforeach; ?>
                </ul>
            </nav>
<?php endforeach; ?>
        </div>

        <p class="footer__disclaimer">
            Risk assessments are displayed only when a complete, sufficiently covered record exists. External feeds may be unavailable and this service does not replace official government advice.
            Always check current official travel advisories before you travel.
        </p>

        <div class="footer__bottom">
            <span>&copy; <?= e(date('Y')) ?> TravelGuard. Academic project.</span>
            <span>v<?= e(APP_VERSION) ?></span>
        </div>
    </div>
</footer>

<?php endif; ?>

<div class="sr-only" role="status" aria-live="polite" data-live-region></div>

<?php $tgFooterUser = tg_user(); ?>
<?php if ($tgFooterUser): ?><script>window.TG_API_BASE=<?= json_encode(url('api')) ?>;window.TG_AUTHENTICATED=true;window.TG_CSRF=<?= json_encode(tg_csrf_token()) ?>;</script><?php endif; ?>
<script src="<?= e(asset('js/main.js')) ?>" defer></script>
<script src="<?= e(asset('js/image-fallback.js')) ?>" defer></script>
<script src="<?= e(asset('js/components.js')) ?>" defer></script>
<?php foreach ($pageScripts as $script): ?>
<script src="<?= e($script) ?>" defer></script>
<?php endforeach; ?>
</body>
</html>
