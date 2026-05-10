<?php
/**
 * @var \App\View\AppView $this
 * @var array  $cinemas
 * @var array  $states
 * @var string $q
 * @var string $stateFilter
 * @var bool $isLoggedIn
 * @var array<int> $favouriteCinemaIds
 */

$this->assign('title', 'CinemaAccess | All Cinemas');
$this->assign('metaDescription', 'Find accessible cinemas near you. Browse cinemas with open captions, closed captions, and audio description.');

$cinemas = $cinemas ?? [];
$states = $states ?? [];
$q = $q ?? '';
$stateFilter = $stateFilter ?? '';
$isLoggedIn = !empty($isLoggedIn);
$favouriteCinemaIds = array_map('intval', $favouriteCinemaIds ?? []);
$redirectTarget = $this->request->getRequestTarget();

$gridonly = $this->request->getQuery('gridonly') === '1';
$this->set('embedResultCount', count($cinemas));

$iconBuilding = '<svg width="44" height="44" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="3" y="7" width="18" height="14" rx="1" stroke="currentColor" stroke-width="1.5"/><path d="M9 21V13h6v8" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M3 11V7a1 1 0 011-1h16a1 1 0 011 1v4" stroke="currentColor" stroke-width="1.5"/><path d="M12 3v4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M8 5l4-2 4 2" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/></svg>';
$iconPin = '<svg width="12" height="12" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M7 1a4 4 0 014 4c0 3-4 8-4 8S3 8 3 5a4 4 0 014-4z" stroke="currentColor" stroke-width="1.3"/><circle cx="7" cy="5" r="1.5" fill="currentColor"/></svg>';
?>

<?php if (!$gridonly): ?>
<div class="ca-container">
    <div class="ca-page-header">
        <h1>All Cinemas</h1>
        <p>Find accessible cinemas in your area and save favourites to your account.</p>
    </div>

    <!-- Search / filter bar -->
    <form method="get" action="<?= $this->Url->build('/cinemas') ?>" class="ca-cinema-search-bar">
        <input
            type="text"
            name="q"
            class="ca-cinema-search-input"
            placeholder="Search cinemas by name, suburb, or postcode..."
            value="<?= h($q) ?>"
            aria-label="Search cinemas"
        >

        <button type="button" class="ca-btn ca-btn-primary" id="ca-near-me-btn">
            <?= $iconPin ?> Near Me
        </button>

        <input
            type="text"
            name="postcode"
            class="ca-postcode-input"
            placeholder="Postcode"
            aria-label="Postcode"
            value="<?= h($this->request->getQuery('postcode', '')) ?>"
        >

        <select name="state" class="ca-location-select" aria-label="Filter by state">
            <option value="">All Locations</option>
            <?php foreach ($states as $state): ?>
                <option value="<?= h($state) ?>" <?= $stateFilter === $state ? 'selected' : '' ?>>
                    <?= h($state) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="ca-btn ca-btn-ghost">Search</button>
    </form>

    <div class="ca-toolbar">
        <span class="ca-toolbar-count">
            Showing <?= count($cinemas) ?> cinema<?= count($cinemas) !== 1 ? 's' : '' ?>
        </span>
        <?php if ($isLoggedIn): ?>
            <span class="ca-toolbar-count">
                <?= count($favouriteCinemaIds) ?> favourite<?= count($favouriteCinemaIds) !== 1 ? 's' : '' ?> saved
            </span>
        <?php endif; ?>
    </div>

<?php endif; ?>
    <?php if (!empty($cinemas)): ?>
        <div class="ca-cinema-grid">
            <?php foreach ($cinemas as $cinema):
                $cinemaId = (int)$cinema['id'];
                $hasUrl = !empty($cinema['url']);
                $isFavourite = in_array($cinemaId, $favouriteCinemaIds, true);
                $location = trim($cinema['address'] . ($cinema['state_code'] ? ', ' . $cinema['state_code'] : ''));
                $location = $location ?: $cinema['state_code'];
                ?>
                <article class="ca-cinema-card<?= $isFavourite ? ' ca-cinema-card--favourite' : '' ?>">
                    <div class="ca-cinema-photo">
                        <?php if ($hasUrl): ?>
                        <a href="<?= h($cinema['url']) ?>" target="_blank" rel="noopener" aria-label="Open <?= h($cinema['name']) ?> website">
                            <?php endif; ?>
                            <?php
                                // Chain badge: brand-coloured tile + wordmark.
                                // Real per-cinema photos / official chain logos
                                // can replace this when sourced (see memory).
                                $chainSlug = strtolower(preg_replace('/[^a-z0-9]/i', '', (string)$cinema['chain']));
                                $chainSlug = $chainSlug ?: 'unknown';
                            ?>
                            <?php
                                // First match wins. Real upload (png/jpg/etc)
                                // takes priority over our fallback svg.
                                $logoExt = null;
                                foreach (['png', 'avif', 'webp', 'jpg', 'jpeg', 'svg'] as $ext) {
                                    if ($chainSlug !== 'unknown' && file_exists(WWW_ROOT . 'img/chain/' . $chainSlug . '.' . $ext)) {
                                        $logoExt = $ext;
                                        break;
                                    }
                                }
                            ?>
                            <div class="ca-cinema-photo-placeholder ca-cinema-chain ca-cinema-chain--<?= h($chainSlug) ?><?= $logoExt ? ' ca-cinema-chain--has-logo' : '' ?>">
                                <?php if ($logoExt): ?>
                                    <img class="ca-cinema-chain__logo" src="<?= $this->Url->image('chain/' . $chainSlug . '.' . $logoExt) ?>" alt="<?= h($cinema['chain']) ?>">
                                <?php else: ?>
                                    <span class="ca-cinema-chain__mark"><?= h($cinema['chain'] ?: 'Cinema') ?></span>
                                <?php endif; ?>
                            </div>
                            <?php if ($hasUrl): ?>
                        </a>
                    <?php endif; ?>
                    </div>

                    <div class="ca-cinema-card-body">
                        <div class="ca-cinema-card-name"><?= h($cinema['name']) ?></div>
                        <?php if (!empty($cinema['chain'])): ?>
                            <div class="ca-cinema-card-chain"><?= h($cinema['chain']) ?></div>
                        <?php endif; ?>

                        <?php if (!empty($location)): ?>
                            <div class="ca-cinema-card-location">
                                <?= $iconPin ?>
                                <?= h($location) ?>
                            </div>
                        <?php endif; ?>

                        <div class="ca-cinema-card-icons">
                            <span class="ca-cinema-icon" title="Open Captions">OC</span>
                            <span class="ca-cinema-icon" title="Wheelchair Access">♿</span>
                            <span class="ca-cinema-icon" title="Closed Captions">CC</span>
                        </div>

                        <div class="ca-cinema-card-actions">
                            <?php if ($isLoggedIn): ?>
                                <?= $this->Form->create(null, [
                                    'url' => $isFavourite
                                        ? ['controller' => 'Users', 'action' => 'removeCinema']
                                        : ['controller' => 'Users', 'action' => 'saveCinema'],
                                    'class' => 'ca-cinema-favourite-form',
                                ]) ?>
                                <?= $this->Form->hidden('cinema_source_id', ['value' => $cinemaId]) ?>
                                <?= $this->Form->hidden('redirect', ['value' => $redirectTarget]) ?>
                                <?= $this->Form->button($isFavourite ? '♥ Favourite' : '♡ Add favourite', [
                                    'type' => 'submit',
                                    'class' => 'ca-cinema-fav-btn' . ($isFavourite ? ' is-saved' : ''),
                                    'aria-pressed' => $isFavourite ? 'true' : 'false',
                                ]) ?>
                                <?= $this->Form->end() ?>
                            <?php else: ?>
                                <?= $this->Html->link('Log in to save', ['controller' => 'Users', 'action' => 'auth', '?' => ['mode' => 'login']], ['class' => 'ca-cinema-fav-btn']) ?>
                            <?php endif; ?>

                            <?php if ($hasUrl): ?>
                                <a href="<?= h($cinema['url']) ?>" target="_blank" rel="noopener" class="ca-cinema-site-link">Website</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="ca-empty-state">
            <h3>No cinemas found</h3>
            <p>Try adjusting your search or clearing the location filter.</p>
        </div>
    <?php endif; ?>
<?php if (!$gridonly): ?>
</div>
<?php endif; ?>

<script>
    var nearMeBtn = document.getElementById('ca-near-me-btn');
    if (nearMeBtn) {
        nearMeBtn.addEventListener('click', function() {
            if (!navigator.geolocation) { return; }
            this.disabled = true;
            this.textContent = 'Locating...';
            var btn = this;
            navigator.geolocation.getCurrentPosition(function() {
                btn.disabled = false;
                btn.innerHTML = '<?= $iconPin ?> Near Me';
            }, function() {
                btn.disabled = false;
                btn.innerHTML = '<?= $iconPin ?> Near Me';
            });
        });
    }
</script>
