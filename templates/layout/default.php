<?php
function hsAssetVersion(string $relPath): string {
    $abs = WWW_ROOT . ltrim($relPath, '/');
    return file_exists($abs) ? '?v=' . filemtime($abs) : '';
}
?>
<?php
/**
 * @var \App\View\AppView $this
 * @var array<string, mixed> $layoutPreferences
 */

$pageTitle = $this->fetch('title') ?: 'CinemaAccess';
$metaDescription = trim((string)$this->fetch('metaDescription'));
$currentPath = $this->request->getPath();
$liteViewUrl = 'https://hearandsee.com.au/';
$authUser = $this->request->getSession()->read('Auth.user');

$layoutPreferences = $layoutPreferences ?? [];
$initialViewPreference = (($layoutPreferences['view_preference'] ?? 'full') === 'lite') ? 'lite' : 'full';
$initialHighContrast = !empty($layoutPreferences['high_contrast']);
$isAuthenticated = !empty($authUser['id']);
$csrfToken = (string)($this->request->getAttribute('csrfToken') ?? '');

if ($metaDescription === '') {
    $metaDescription = 'Find accessible cinema sessions near you. Browse movies with open captions, closed captions, and audio description.';
}

$navLinks = [
    ['label' => 'Home',     'url' => '/'],
    ['label' => 'Movies',   'url' => '/movies'],
    ['label' => 'Cinemas',  'url' => '/cinemas'],
    ['label' => 'Sessions', 'url' => '/sessions'],
];
?>
<!DOCTYPE html>
<html lang="en-AU">
<head>
    <?= $this->Html->charset() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($pageTitle) ?></title>
    <meta name="description" content="<?= h($metaDescription) ?>">
    <meta name="csrfToken" content="<?= h($csrfToken) ?>">
    <script>
        (function () {
            try {
                var serverHighContrast = <?= $initialHighContrast ? 'true' : 'false' ?>;
                var localHighContrast = window.localStorage && window.localStorage.getItem('ca_high_contrast') === 'on';

                // Apply before CSS loads to avoid a flash on refresh.
                // Local storage is used for instant same-browser persistence; the JS below
                // syncs it back to user_preferences for logged-in users.
                if (serverHighContrast || localHighContrast) {
                    document.documentElement.classList.add('ca-high-contrast');
                }
            } catch (e) {}
        }());
    </script>
    <?= $this->Html->meta('icon') ?>

    <link rel="stylesheet" href="<?= $this->Url->build("/css/normalize.min.css") . hsAssetVersion("css/normalize.min.css") ?>">
    <link rel="stylesheet" href="<?= $this->Url->build("/css/cinemaaccess.css") . hsAssetVersion("css/cinemaaccess.css") ?>">

    <?= $this->fetch('meta') ?>
    <?= $this->fetch('css') ?>
    <link rel="stylesheet" href="<?= $this->Url->build("/css/accessibility.css") . hsAssetVersion("css/accessibility.css") ?>">
    <?= $this->fetch('script') ?>
</head>
<body
    data-ca-path="<?= h($currentPath) ?>"
    data-ca-authenticated="<?= $isAuthenticated ? '1' : '0' ?>"
    data-ca-initial-view="<?= h($initialViewPreference) ?>"
    data-ca-initial-high-contrast="<?= $initialHighContrast ? 'on' : 'off' ?>"
    data-ca-preference-sync-url="<?= $isAuthenticated ? h($this->Url->build('/dashboard/save-preferences')) : '' ?>"
    data-ca-csrf-token="<?= h($csrfToken) ?>"
>

<!-- Navigation -->
<nav class="ca-nav" aria-label="Site navigation">
    <div class="ca-container ca-nav-inner">
        <a href="<?= $this->Url->build('/') ?>" class="ca-logo" aria-label="CinemaAccess home">
            <?= $this->Html->image('hearandsee_logo.png', ['alt' => 'CinemaAccess logo', 'class' => 'ca-logo-img']) ?>
            <span class="ca-logo-name">CinemaAccess</span>
        </a>

        <form class="ca-nav-search" action="<?= $this->Url->build('/movies') ?>" method="get"
              role="search" data-ca-nav-search="<?= $this->Url->build('/movies') ?>">
            <span class="ca-nav-search-icon" aria-hidden="true">
                <svg width="15" height="15" viewBox="0 0 15 15" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M10 6.5a3.5 3.5 0 11-7 0 3.5 3.5 0 017 0zm-.898 3.31a4.5 4.5 0 111.06-1.06l2.794 2.794a.75.75 0 11-1.06 1.06L9.102 9.81z" fill="currentColor" fill-rule="evenodd" clip-rule="evenodd"/>
                </svg>
            </span>
            <input
                type="search"
                name="q"
                class="ca-nav-search-input"
                placeholder="Search movies, cinemas..."
                aria-label="Search movies and cinemas"
                value="<?= h($this->request->getQuery('q', '')) ?>"
            >
        </form>

        <div class="ca-nav-preferences" aria-label="View and accessibility preferences">
            <button
                type="button"
                class="ca-pref-btn<?= $initialViewPreference === 'full' ? ' is-active' : '' ?>"
                data-ca-view-preference="full"
                aria-pressed="<?= $initialViewPreference === 'full' ? 'true' : 'false' ?>"
            >Full View</button>
            <a
                href="<?= h($liteViewUrl) ?>"
                class="ca-pref-btn ca-pref-btn-lite<?= $initialViewPreference === 'lite' ? ' is-active' : '' ?>"
                data-ca-view-preference="lite"
                aria-pressed="<?= $initialViewPreference === 'lite' ? 'true' : 'false' ?>"
            >Lite View</a>
            <button
                type="button"
                class="ca-contrast-toggle<?= $initialHighContrast ? ' is-active' : '' ?>"
                data-ca-high-contrast
                aria-pressed="<?= $initialHighContrast ? 'true' : 'false' ?>"
            ><?= $initialHighContrast ? 'Standard contrast' : 'High contrast' ?></button>
        </div>

        <nav class="ca-nav-links" aria-label="Primary navigation">
            <?php foreach ($navLinks as $link): ?>
                <?php
                $isActive = $currentPath === $link['url']
                    || ($link['url'] !== '/' && str_starts_with($currentPath, $link['url']));
                ?>
                <a href="<?= $this->Url->build($link['url']) ?>"
                   class="ca-nav-link<?= $isActive ? ' active' : '' ?>">
                    <?= h($link['label']) ?>
                </a>
            <?php endforeach; ?>

            <?php if ($authUser): ?>
                <?php if (($authUser['role'] ?? 'user') === 'admin'): ?>
                    <?= $this->Html->link('Admin', ['controller' => 'Users', 'action' => 'adminDashboard'], ['class' => 'ca-nav-link']) ?>
                <?php endif; ?>
                <?= $this->Html->link('Account', ['controller' => 'Users', 'action' => 'dashboard'], ['class' => 'ca-nav-link']) ?>
            <?php else: ?>
                <?= $this->Html->link('Admin Login', ['controller' => 'Users', 'action' => 'adminLogin'], ['class' => 'ca-nav-link']) ?>
                <?= $this->Html->link('Account', ['controller' => 'Users', 'action' => 'auth'], ['class' => 'ca-nav-link']) ?>
            <?php endif; ?>
        </nav>
    </div>
</nav>

<?= $this->Flash->render() ?>

<div class="ca-page">
    <?= $this->fetch('content') ?>
</div>

<!-- Footer -->
<footer class="ca-footer" aria-label="Site footer">
    <div class="ca-container">
        <div class="ca-footer-grid">
            <div class="ca-footer-col">
                <p class="ca-footer-col-heading">Navigation</p>
                <a href="<?= $this->Url->build('/') ?>">Home</a>
                <a href="<?= $this->Url->build('/movies') ?>">Movies</a>
                <a href="<?= $this->Url->build('/cinemas') ?>">Cinemas</a>
                <a href="<?= $this->Url->build('/sessions') ?>">Sessions</a>
            </div>

            <div class="ca-footer-col">
                <p class="ca-footer-col-heading">Information</p>
                <?= $this->Html->link('About Us', ['controller' => 'Pages', 'action' => 'display', 'about']) ?>
                <?= $this->Html->link('Contact', ['controller' => 'Contact', 'action' => 'index']) ?>
            </div>
        </div>
    </div>
</footer>

<script src="<?= $this->Url->build("/js/cinemaaccess.js") . hsAssetVersion("js/cinemaaccess.js") ?>"></script>
</body>
</html>
