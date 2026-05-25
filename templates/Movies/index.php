<?php
/**
 * @var \App\View\AppView $this
 * @var array  $movies
 * @var array  $states
 * @var array  $cinemasList
 * @var array  $dateOptions
 * @var string $q
 * @var string $sort
 * @var list<string> $currentUserSavedMovieSlugs
 */

$this->assign('title', 'CinemaAccess | All Movies');
$this->assign('metaDescription', 'Browse all accessible movies - filter by genre, rating, accessibility feature, date, and cinema.');

$movies      = $movies ?? [];
$states      = $states ?? [];
$cinemasList = $cinemasList ?? [];
$dateOptions = $dateOptions ?? [];
$q           = $q ?? '';
$sort        = $sort ?? '';

$iconMovie = '<svg width="36" height="36" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="2" y="6" width="20" height="14" rx="2" stroke="currentColor" stroke-width="1.5"/><path d="M7 6V3M17 6V3M2 10h20" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><rect x="6" y="14" width="3" height="3" rx=".5" fill="currentColor"/><rect x="10.5" y="14" width="3" height="3" rx=".5" fill="currentColor"/><rect x="15" y="14" width="3" height="3" rx=".5" fill="currentColor"/></svg>';

// Rating + genre lists expanded to cover what the scrapers actually emit.
// Hoyts uses "Animated" not "Animation"; CTC = "check the classification"
// (Australian temp rating); E = "exempt". Without these listed, ratings
// that don't fit the standard set fell through every filter and the movie
// disappeared from the grid.
$ratings     = ['G', 'PG', 'M', 'MA15+', 'R18+', 'CTC', 'E'];
$genres      = [
    'Action', 'Adventure', 'Animated', 'Biography', 'Comedy', 'Documentary',
    'Drama', 'Family', 'Fantasy', 'Horror', 'Romance', 'Thriller', 'Other',
];
// Sign Language is dead; SS (sensory) is the real fourth category.
// Hide CC / Audio Description / Sensory Screening per client (May 2026) -
// data still scraped, just not surfaced as toggles. See Sessions/index.php
// for the same change + rationale.
$accessTypes = [
    'Open Captions'     => 'Open Captions',
    'English Subtitles' => 'Subtitled',
];

// "Was this filter in the URL?" - the controller defaults captionFilter
// to ['Open Captions'] when absent, but rating + genre have no such
// controller-side default. Per Sharon: on a fresh visit every rating and
// genre is pre-ticked (visually); the user un-ticks to narrow. We detect
// "fresh visit" by the absence of the param in the query string and
// pre-tick everything in that case.
$activeRatings = $this->request->getQuery('rating') !== null
    ? (array)($ratingFilter ?? $this->request->getQuery('rating', []))
    : $ratings;
$activeGenres = $this->request->getQuery('genre') !== null
    ? (array)($genreFilter ?? $this->request->getQuery('genre', []))
    : $genres;
$activeAccess   = (array)($captionFilter ?? $this->request->getQuery('accessibility', []));
$activeCinema   = $cinemaFilter ?? $this->request->getQuery('cinema', '');
$activeState    = $stateFilter  ?? $this->request->getQuery('state', '');
$activeDate     = $dateFilter   ?? $this->request->getQuery('date', '');

$currentUserSavedMovieSlugs = $currentUserSavedMovieSlugs ?? [];
$movieSaveRedirect = $this->request->getRequestTarget();
?>

<?php
$gridonly = $this->request->getQuery('gridonly') === '1';
$viewMode = $this->request->getQuery('view') === 'list' ? 'list' : 'grid';
// Tell the embed layout the result count so it can postMessage it.
$this->set('embedResultCount', count($movies));
?>

<?php if (!$gridonly): ?>
<div class="ca-container">
    <div class="ca-page-header">
        <h1>All Movies</h1>
    </div>

    <div class="ca-layout-with-sidebar">
        <!-- Sidebar -->
        <aside class="ca-sidebar">
            <form method="get" action="<?= $this->Url->build('/movies') ?>">
                <div class="ca-sidebar-section">
                    <label class="ca-sidebar-label" for="mov-search">Search Movie</label>
                    <input
                        id="mov-search"
                        type="text"
                        name="q"
                        class="ca-sidebar-search"
                        placeholder="Type to search..."
                        value="<?= h($q) ?>"
                    >
                </div>

                <div class="ca-sidebar-section">
                    <label class="ca-sidebar-label" for="mov-cinema">Search Cinema</label>
                    <select id="mov-cinema" name="cinema" class="ca-sidebar-search">
                        <option value="">Select cinemas...</option>
                        <?php foreach ($cinemasList as $id => $name): ?>
                            <option value="<?= h($id) ?>" <?= (string)$activeCinema === (string)$id ? 'selected' : '' ?>>
                                <?= h($name) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($activeCinema || $activeState || $q || $activeRatings || $activeGenres || $activeAccess || $activeDate): ?>
                        <a class="ca-sidebar-clear" href="<?= $this->Url->build('/movies') ?>">Clear All</a>
                    <?php endif; ?>
                </div>

                <div class="ca-sidebar-section">
                    <span class="ca-sidebar-label">Location</span>
                    <select name="state" class="ca-sidebar-search">
                        <option value="">All Locations</option>
                        <?php foreach ($states as $state): ?>
                            <option value="<?= h($state) ?>" <?= $activeState === $state ? 'selected' : '' ?>>
                                <?= h($state) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="ca-sidebar-section">
                    <span class="ca-sidebar-label">Genre</span>
                    <ul class="ca-checkbox-list">
                        <?php foreach ($genres as $genre): ?>
                            <li>
                                <label class="ca-checkbox-item">
                                    <input type="checkbox" name="genre[]" value="<?= h($genre) ?>"
                                        <?= in_array($genre, $activeGenres, true) ? 'checked' : '' ?>>
                                    <?= h($genre) ?>
                                </label>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div class="ca-sidebar-section">
                    <span class="ca-sidebar-label">Rating</span>
                    <ul class="ca-checkbox-list">
                        <?php foreach ($ratings as $r): ?>
                            <li>
                                <label class="ca-checkbox-item">
                                    <input type="checkbox" name="rating[]" value="<?= h($r) ?>"
                                        <?= in_array($r, $activeRatings, true) ? 'checked' : '' ?>>
                                    <?= h($r) ?>
                                </label>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div class="ca-sidebar-section">
                    <span class="ca-sidebar-label">Accessibility</span>
                    <?php /* Hidden marker so an empty submission lands as an
                             empty array - see SessionsController docblock. */ ?>
                    <input type="hidden" name="accessibility[]" value="">
                    <ul class="ca-checkbox-list">
                        <?php foreach ($accessTypes as $value => $label): ?>
                            <li>
                                <label class="ca-checkbox-item">
                                    <input type="checkbox" name="accessibility[]" value="<?= h($value) ?>"
                                        <?= in_array($value, $activeAccess, true) ? 'checked' : '' ?>>
                                    <?= h($label) ?>
                                </label>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div class="ca-sidebar-section">
                    <span class="ca-sidebar-label">Date</span>
                    <input type="hidden" name="date" value="<?= h($activeDate) ?>">
                    <div class="ca-date-btn-list">
                        <?php foreach ($dateOptions as $val => $label): ?>
                            <button
                                type="button"
                                class="ca-date-btn<?= $activeDate === $val ? ' active' : '' ?>"
                                data-ca-date-btn="<?= h($val) ?>"
                            ><?= h($label) ?></button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <button type="submit" class="ca-sidebar-apply">Apply Filters</button>
                <a href="<?= $this->Url->build('/movies') ?>" class="ca-sidebar-clear-all" data-ca-clear-all>Clear All Filters</a>
            </form>
        </aside>

        <!-- Main -->
<?php endif; ?>
        <main class="ca-main-content">
<?php if (!$gridonly): ?>            <div class="ca-toolbar">
                <span class="ca-toolbar-count">
                    Showing <?= count($movies) ?> movie<?= count($movies) !== 1 ? 's' : '' ?>
                </span>
                <div class="ca-toolbar-right">
                    <div class="ca-view-toggle">
                        <button class="ca-view-btn active" data-ca-view-btn="grid" title="Grid view" type="button">
                            <svg width="14" height="14" viewBox="0 0 14 14" fill="none"><rect x="1" y="1" width="5" height="5" rx="1" fill="currentColor"/><rect x="8" y="1" width="5" height="5" rx="1" fill="currentColor"/><rect x="1" y="8" width="5" height="5" rx="1" fill="currentColor"/><rect x="8" y="8" width="5" height="5" rx="1" fill="currentColor"/></svg>
                        </button>
                        <button class="ca-view-btn" data-ca-view-btn="list" title="List view" type="button">
                            <svg width="14" height="14" viewBox="0 0 14 14" fill="none"><rect x="1" y="2" width="12" height="2" rx="1" fill="currentColor"/><rect x="1" y="6" width="12" height="2" rx="1" fill="currentColor"/><rect x="1" y="10" width="12" height="2" rx="1" fill="currentColor"/></svg>
                        </button>
                    </div>
                    <label for="ca-sort-movies" class="sr-only">Sort by</label>
                    <select id="ca-sort-movies" class="ca-sort-select" data-ca-sort>
                        <option value="alpha" <?= $sort === 'alpha' ? 'selected' : '' ?>>Sort by: Alphabetical</option>
                        <option value="alpha-asc"  <?= $sort === 'alpha-asc'  ? 'selected' : '' ?>>A → Z</option>
                        <option value="alpha-desc" <?= $sort === 'alpha-desc' ? 'selected' : '' ?>>Z → A</option>
                    </select>
                </div>
            </div>
<?php endif; ?>

            <?php if (!empty($movies)): ?>
                <div class="ca-movie-grid<?= $viewMode === "list" ? " list-view" : "" ?>" data-ca-movie-grid data-view="<?= h($viewMode) ?>">
                    <?php
                    // Carry the current filter state into every movie
                    // detail link. The "Back to movies" link on the
                    // detail page reads the same query string to round-
                    // trip the user back into the filtered grid - without
                    // this the back link drops to bare /movies and shows
                    // all titles regardless of what was filtered on the
                    // way in.
                    //
                    // Iframe-only params get stripped because the click
                    // is forwarded to the WP top frame (via hs-navigate
                    // postMessage), and `embed=1` on the WP host means
                    // "render me as oEmbed" - which serves the stripped
                    // post excerpt instead of the actual movie page.
                    // gridonly / slot_id / limit are also Cake-iframe-
                    // internal and don't belong on the top-frame URL.
                    $listingQs = $this->request->getQueryParams();
                    $iframeOnly = ['embed', 'gridonly', 'slot_id', 'limit'];
                    foreach ($iframeOnly as $k) { unset($listingQs[$k]); }
                    $listingQsString = $listingQs ? '?' . http_build_query($listingQs) : '';
                    ?>
                    <?php foreach ($movies as $movie):
                        $movieUrl  = $this->Url->build('/movies/' . $movie['slug']) . $listingQsString;
                        // Real URL → use as-is. Relative posters/* path → SVG
                        // placeholder shipped under webroot/img/ (festival, live
                        // broadcast, generic missing).
                        $posterPath = (string)($movie['poster'] ?? '');
                        $isAbsolute = preg_match('#^https?://#', $posterPath) === 1;
                        $posterSrc  = $isAbsolute ? $posterPath : ($posterPath !== '' ? '/img/' . ltrim($posterPath, '/') : '');
                        $isPoster   = $posterSrc !== '';
                        // Replace blank rating with an explicit "Not rated"
                        // chip so the absence is visible (rather than the
                        // meta row silently dropping the field). Same
                        // rationale as the movie view page.
                        $ratingDisplay = trim((string)($movie['rating'] ?? '')) !== ''
                            ? (string)$movie['rating']
                            : 'Not rated';
                        $metaParts  = array_filter([$ratingDisplay, $movie['runtime'] ?? '', $movie['release_year'] ?? '']);
                        ?>
                        <article
                            class="ca-movie-card"
                            data-ca-movie-card
                            data-title="<?= h($movie['title']) ?>"
                        >
                            <a href="<?= h($movieUrl) ?>" tabindex="-1" aria-hidden="true">
                                <div class="ca-movie-poster">
                                    <?php if ($isPoster): ?>
                                        <img src="<?= h($posterSrc) ?>" alt="<?= h($movie['poster_alt'] ?? $movie['title']) ?>" loading="lazy">
                                    <?php else: ?>
                                        <div class="ca-movie-poster-placeholder">
                                            <?= $iconMovie ?>
                                            <span>Movie Poster</span>
                                        </div>
                                    <?php endif; ?>
                                    <?php
                                    $sc = (int)($movie['session_count'] ?? 0);
                                    if ($sc > 0): ?>
                                        <span class="ca-movie-session-count" aria-label="<?= $sc ?> upcoming <?= $sc === 1 ? 'session' : 'sessions' ?>">
                                            <?= $sc ?>
                                            <span class="ca-movie-session-count__label">
                                                <?= $sc === 1 ? 'session' : 'sessions' ?>
                                            </span>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </a>
                            <div class="ca-movie-card-body">
                                <div class="ca-movie-card-title">
                                    <a href="<?= h($movieUrl) ?>"><?= h($movie['title']) ?></a>
                                </div>
                                <?php if (!empty($metaParts)): ?>
                                    <div class="ca-movie-card-meta">
                                        <?php $first = true; ?>
                                        <?php foreach ($metaParts as $part): ?>
                                            <?php if (!$first): ?><span class="ca-movie-card-meta-sep">|</span><?php endif; ?>
                                            <span><?= h($part) ?></span>
                                            <?php $first = false; ?>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <?php $isSaved = in_array((string)$movie['slug'], $currentUserSavedMovieSlugs, true); ?>
                                <div class="ca-movie-card-actions">
                                    <!-- JS button: hits /api/customer/save-movie via fetch (cookie auth).
                                         Works the same whether served direct or inside the WP iframe.
                                         Click handler lives in cinemaaccess.js. -->
                                    <button type="button"
                                            class="ca-save-movie-btn<?= $isSaved ? ' is-saved' : '' ?>"
                                            data-action="toggle-movie-card"
                                            data-movie-slug="<?= h($movie['slug']) ?>"
                                            data-saved="<?= $isSaved ? '1' : '0' ?>"
                                            aria-pressed="<?= $isSaved ? 'true' : 'false' ?>"
                                            aria-label="<?= h($movie['title']) ?>">
                                        <span class="ca-save-movie-btn__label"><?= $isSaved ? '✓ Saved' : '♡ Save movie' ?></span>
                                    </button>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="ca-empty-state">
                    <h3>No movies found</h3>
                    <p>Try adjusting your filters or clearing your search.</p>
                </div>
            <?php endif; ?>
        </main>
<?php if (!$gridonly): ?>
    </div>
</div>
<?php endif; ?>
