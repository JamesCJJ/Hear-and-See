<?php
/**
 * @var \App\View\AppView $this
 * @var array  $cinemas
 * @var array  $states
 * @var string $q
 * @var string $stateFilter
 */

$this->assign('title', 'CinemaAccess | All Cinemas');
$this->assign('metaDescription', 'Find accessible cinemas near you. Browse cinemas with open captions, closed captions, and audio description.');

$cinemas     = $cinemas ?? [];
$states      = $states ?? [];
$q           = $q ?? '';
$stateFilter = $stateFilter ?? '';

$iconBuilding = '<svg width="44" height="44" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="3" y="7" width="18" height="14" rx="1" stroke="currentColor" stroke-width="1.5"/><path d="M9 21V13h6v8" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M3 11V7a1 1 0 011-1h16a1 1 0 011 1v4" stroke="currentColor" stroke-width="1.5"/><path d="M12 3v4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M8 5l4-2 4 2" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/></svg>';
$iconPin      = '<svg width="12" height="12" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M7 1a4 4 0 014 4c0 3-4 8-4 8S3 8 3 5a4 4 0 014-4z" stroke="currentColor" stroke-width="1.3"/><circle cx="7" cy="5" r="1.5" fill="currentColor"/></svg>';
?>

<div class="ca-container">
    <div class="ca-page-header">
        <h1>All Cinemas</h1>
        <p>Find accessible cinemas in your area</p>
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
    </div>

    <?php if (!empty($cinemas)): ?>
        <div class="ca-cinema-grid">
            <?php foreach ($cinemas as $cinema):
                $hasUrl     = !empty($cinema['url']);
                $location   = trim($cinema['address'] . ($cinema['state_code'] ? ', ' . $cinema['state_code'] : ''));
                $location   = $location ?: $cinema['state_code'];
            ?>
                <article class="ca-cinema-card">
                    <?php if ($hasUrl): ?>
                        <a href="<?= h($cinema['url']) ?>" target="_blank" rel="noopener">
                    <?php endif; ?>

                    <div class="ca-cinema-photo">
                        <div class="ca-cinema-photo-placeholder">
                            <?= $iconBuilding ?>
                            <span>Cinema Photo</span>
                        </div>
                    </div>

                    <div class="ca-cinema-card-body">
                        <div class="ca-cinema-card-name"><?= h($cinema['name']) ?></div>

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
                    </div>

                    <?php if ($hasUrl): ?>
                        </a>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="ca-empty-state">
            <h3>No cinemas found</h3>
            <p>Try adjusting your search or clearing the location filter.</p>
        </div>
    <?php endif; ?>
</div>

<script>
document.getElementById('ca-near-me-btn').addEventListener('click', function() {
    if (!navigator.geolocation) { return; }
    this.disabled = true;
    this.textContent = 'Locating...';
    var btn = this;
    navigator.geolocation.getCurrentPosition(function(pos) {
        btn.disabled = false;
        btn.innerHTML = '<?= $iconPin ?> Near Me';
    }, function() {
        btn.disabled = false;
        btn.innerHTML = '<?= $iconPin ?> Near Me';
    });
});
</script>
