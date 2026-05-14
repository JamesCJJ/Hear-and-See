<?php
function hsAssetVersion(string $relPath): string {
    $abs = WWW_ROOT . ltrim($relPath, '/');
    return file_exists($abs) ? '?v=' . filemtime($abs) : '';
}
?>
<?php
/**
 * @var \App\View\AppView $this
 *
 * Bare layout for content embedded in WP iframe slots. Drops nav and
 * footer from the default layout. Posts ResizeObserver-driven height
 * updates back to the parent so the iframe can grow with content.
 *
 * Activated via ?embed=1 (handled in AppController::beforeRender).
 * The slot id is passed via ?slot_id=<id> so the postMessage tags
 * the right slot when multiple iframes share a page.
 */

$pageTitle = $this->fetch('title') ?: 'Hear and See';
$slotId = (string)$this->request->getQuery('slot_id', '');
?>
<!DOCTYPE html>
<html lang="en-AU">
<head>
    <?= $this->Html->charset() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($pageTitle) ?></title>
    <?= $this->Html->meta('icon') ?>
    <link rel="stylesheet" href="<?= $this->Url->build("/css/normalize.min.css") . hsAssetVersion("css/normalize.min.css") ?>">
    <link rel="stylesheet" href="<?= $this->Url->build("/css/cinemaaccess.css") . hsAssetVersion("css/cinemaaccess.css") ?>">
    <?= $this->fetch('meta') ?>
    <?= $this->fetch('css') ?>
    <link rel="stylesheet" href="<?= $this->Url->build("/css/accessibility.css") . hsAssetVersion("css/accessibility.css") ?>">
    <?= $this->fetch('script') ?>
    <style>
        /* Embed mode: zero out body chrome since the parent (WP) supplies it. */
        html, body { margin: 0; padding: 0; background: transparent; }
        .ca-page { padding: 0; }
    </style>
</head>
<body class="ca-embed" data-embed-slot-id="<?= h($slotId) ?>">

<?= $this->Flash->render() ?>

<div class="ca-page">
    <?= $this->fetch('content') ?>
</div>

<script>
window.HS_EMBED_META = { count: <?= isset($embedResultCount) ? (int)$embedResultCount : 'null' ?> };
</script>
<script>
(function () {
    var slotId = document.body.getAttribute('data-embed-slot-id');
    if (!slotId || !window.parent || window.parent === window) return;

    var lastHeight = 0;
    function postHeight() {
        var h = Math.max(
            document.body.scrollHeight,
            document.documentElement.scrollHeight,
            document.body.offsetHeight,
            document.documentElement.offsetHeight
        );
        if (h === lastHeight) return;
        lastHeight = h;
        var meta = window.HS_EMBED_META || {};
        var msg = { type: 'hs-resize', id: slotId, height: h };
        if (typeof meta.count === 'number') msg.count = meta.count;
        window.parent.postMessage(msg, '*');
    }

    // Initial measure once layout settles, then on every resize / DOM mutation.
    window.addEventListener('load', postHeight);
    window.addEventListener('resize', postHeight);
    if (typeof ResizeObserver === 'function') {
        new ResizeObserver(postHeight).observe(document.documentElement);
    } else {
        setInterval(postHeight, 500);
    }
}());

// Intercept clicks on internal-app links so they navigate the WP shell
// (the top window), not the iframe. Anything that goes to a different
// origin or has target=_blank is left alone.
(function () {
    if (!window.parent || window.parent === window) return;
    document.addEventListener('click', function (ev) {
        var a = ev.target.closest && ev.target.closest('a[href]');
        if (!a) return;
        if (a.target && a.target !== '_self' && a.target !== '') return;
        var href = a.getAttribute('href');
        if (!href || href.charAt(0) === '#') return;
        // Only same-origin (relative or matching this host) links.
        var u;
        try { u = new URL(href, window.location.href); } catch (e) { return; }
        if (u.origin !== window.location.origin) return;
        // Admin + B2B pages live ONLY on the cake side (no WP mirror),
        // so let the iframe navigate naturally. Forwarding /admin/* to
        // the WP shell sends it to a fallback page (the legacy video
        // guide) which is not what we want.
        if (/^\/(admin|b2b)\//.test(u.pathname)) return;
        ev.preventDefault();
        window.parent.postMessage({ type: 'hs-navigate', path: u.pathname + u.search + u.hash }, '*');
    });
}());
</script>

<script src="<?= $this->Url->build("/js/cinemaaccess.js") . hsAssetVersion("js/cinemaaccess.js") ?>"></script>
</body>
</html>
