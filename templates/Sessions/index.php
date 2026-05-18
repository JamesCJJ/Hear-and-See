<?php
/**
 * @var \App\View\AppView $this
 * @var array  $sessionGroups
 * @var array  $dateOptions
 * @var string $dateFilter
 * @var array  $states
 * @var array  $cinemasList
 * @var string $q
 * @var string $stateFilter
 * @var string $cinemaFilter
 * @var array  $captionFilter
 */

$this->assign('title', 'CinemaAccess | All Sessions');
$this->assign('metaDescription', 'Browse accessible cinema sessions across all venues. Find open captions, closed captions, and audio description sessions.');

$sessionGroups = $sessionGroups ?? [];
$dateOptions   = $dateOptions ?? [];
$dateFilter    = $dateFilter ?? date('Y-m-d');
$states        = $states ?? [];
$cinemasList   = $cinemasList ?? [];
$q             = $q ?? '';
$stateFilter   = $stateFilter ?? '';
$cinemaFilter  = $cinemaFilter ?? '';
$captionFilter = $captionFilter ?? [];
// cinema + chain are arrays now (#14 multi-select). Old scalar callers
// still work because the controller normalises to an array even for
// ?cinema=42, so we always treat them as lists here.
$cinemaFilter  = is_array($cinemaFilter) ? $cinemaFilter : ((string)$cinemaFilter === '' ? [] : [$cinemaFilter]);

// Sign Language is dead — no scraper ever emitted it, Sharon never wanted it.
// Sensory Screening is the real fourth category (autism-friendly sessions).
$accessTypes = ['Open Captions', 'Closed Captions', 'Audio Description', 'Sensory Screening'];
$genres      = ['Action', 'Comedy', 'Drama', 'Horror', 'Thriller', 'Documentary', 'Family', 'Animation'];
$ratings     = ['G', 'PG', 'M', 'MA15+', 'R18+'];

$iconMovie = '<svg width="28" height="28" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="2" y="6" width="20" height="14" rx="2" stroke="currentColor" stroke-width="1.5"/><path d="M7 6V3M17 6V3M2 10h20" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>';

$movieCount   = count($sessionGroups);
$sessionCount = 0;
$gridonly = $this->request->getQuery('gridonly') === '1';
foreach ($sessionGroups as $g) {
    foreach ($g['cinemas'] as $c) {
        $sessionCount += count($c['slots']);
    }
}
// $totalMoviesAll / $totalSessionsAll cover everything the current filter
// matches (across pages). Fall back to the page-only counts for the
// non-paginated paths that don't compute them.
$totalMoviesAll   = $totalMoviesAll   ?? $movieCount;
$totalSessionsAll = $totalSessionsAll ?? $sessionCount;
$this->set('embedResultCount', $totalSessionsAll);
?>

<?php if (!$gridonly): ?>
<div class="ca-container">
    <div class="ca-page-header">
        <h1>All Sessions</h1>
        <p>Cross-cinema session finder – find accessible sessions across all venues</p>
    </div>

    <div class="ca-layout-with-sidebar">
        <!-- Sidebar -->
        <aside class="ca-sidebar">
            <form method="get" action="<?= $this->Url->build('/sessions') ?>">
                <!-- Hidden date value (set by date-btn JS) -->
                <input type="hidden" name="date" value="<?= h($dateFilter) ?>">

                <div class="ca-sidebar-section">
                    <label class="ca-sidebar-label" for="sess-q">Search Movie</label>
                    <input
                        id="sess-q"
                        type="text"
                        name="q"
                        class="ca-sidebar-search"
                        placeholder="Type to search..."
                        value="<?= h($q) ?>"
                    >
                </div>

                <div class="ca-sidebar-section">
                    <label class="ca-sidebar-label" for="sess-cinema">Search Cinema</label>
                    <?php /* The WP-side hs-multi widget (#14) DOM-replaces
                             this <select> with a checkbox dropdown that
                             posts back as cinema[]. The select stays here
                             as the no-JS fallback. */ ?>
                    <select id="sess-cinema" name="cinema[]" class="ca-sidebar-search" multiple>
                        <?php foreach ($cinemasList as $id => $name): ?>
                            <option value="<?= h($id) ?>" <?= in_array((string)$id, array_map('strval', (array)$cinemaFilter), true) ? 'selected' : '' ?>>
                                <?= h($name) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="ca-sidebar-section">
                    <span class="ca-sidebar-label">Location</span>
                    <select name="state" class="ca-sidebar-search">
                        <option value="">All Locations</option>
                        <?php foreach ($states as $state): ?>
                            <option value="<?= h($state) ?>" <?= $stateFilter === $state ? 'selected' : '' ?>>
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
                                    <input type="checkbox" name="genre[]" value="<?= h($genre) ?>">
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
                                    <input type="checkbox" name="rating[]" value="<?= h($r) ?>">
                                    <?= h($r) ?>
                                </label>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div class="ca-sidebar-section">
                    <span class="ca-sidebar-label">Accessibility</span>
                    <?php /* Hidden marker so a form submission with zero ticks
                             still puts accessibility in the URL — the controller
                             needs to distinguish "fresh visit (default to OC)"
                             from "user unticked everything (show nothing)". */ ?>
                    <input type="hidden" name="accessibility[]" value="">
                    <ul class="ca-checkbox-list">
                        <?php foreach ($accessTypes as $a): ?>
                            <li>
                                <label class="ca-checkbox-item">
                                    <input type="checkbox" name="accessibility[]" value="<?= h($a) ?>"
                                        <?= in_array($a, $captionFilter, true) ? 'checked' : '' ?>>
                                    <?= h($a) ?>
                                </label>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div class="ca-sidebar-section">
                    <span class="ca-sidebar-label">Date</span>
                    <div class="ca-date-btn-list">
                        <?php foreach ($dateOptions as $val => $label): ?>
                            <button
                                type="button"
                                class="ca-date-btn<?= $dateFilter === $val ? ' active' : '' ?>"
                                data-ca-date-btn="<?= h($val) ?>"
                            ><?= h($label) ?></button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <button type="submit" class="ca-sidebar-apply">Apply Filters</button>
                <a href="<?= $this->Url->build('/sessions') ?>" class="ca-sidebar-clear-all" data-ca-clear-all>Clear All Filters</a>
            </form>
        </aside>

        <!-- Main -->
<?php endif; ?>
        <main class="ca-main-content">
            <?php
            // Active-filter chips. Visible discovery for filters that
            // come in via the URL (e.g. cinema_q from the hero search
            // doesn't have a sidebar input on /sessions/, so without
            // these the user has no feedback that their search even
            // landed). Each chip carries a link back to the same view
            // with that one param removed.
            $cinemaQActive = trim((string)$this->request->getQuery('cinema_q'));
            $activeChips = [];
            $currentQuery = $this->request->getQuery();
            $stripParam = function (string $key) use ($currentQuery) {
                $q = $currentQuery;
                unset($q[$key]);
                return '/sessions' . ($q ? '?' . http_build_query($q) : '');
            };
            if ($cinemaQActive !== '') {
                $activeChips[] = [
                    'label'  => 'Cinema search',
                    'value'  => $cinemaQActive,
                    'remove' => $stripParam('cinema_q'),
                ];
            }
            if (is_array($chainFilter ?? null) && !empty($chainFilter)) {
                $activeChips[] = [
                    'label'  => 'Chain' . (count($chainFilter) > 1 ? 's' : ''),
                    'value'  => implode(', ', $chainFilter),
                    'remove' => $stripParam('chain'),
                ];
            }
            if ($q !== '') {
                $activeChips[] = [
                    'label'  => 'Movie title',
                    'value'  => $q,
                    'remove' => $stripParam('q'),
                ];
            }
            ?>
            <?php if (!empty($activeChips)): ?>
                <div class="ca-active-filters" aria-label="Active filters">
                    <?php foreach ($activeChips as $chip): ?>
                        <span class="ca-active-filter-chip">
                            <span class="ca-active-filter-chip__label"><?= h($chip['label']) ?>:</span>
                            <span class="ca-active-filter-chip__value"><?= h($chip['value']) ?></span>
                            <a class="ca-active-filter-chip__remove"
                               href="<?= h($this->Url->build($chip['remove'])) ?>"
                               aria-label="Remove <?= h($chip['label']) ?> filter">×</a>
                        </span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
<?php if (!$gridonly): ?>            <!-- Date tabs (top of main) -->
            <?php if (!empty($dateOptions)): ?>
                <div class="ca-date-tabs">
                    <?php foreach ($dateOptions as $val => $label): ?>
                        <a
                            href="<?= $this->Url->build('/sessions?' . http_build_query(array_filter(['date' => $val, 'q' => $q, 'state' => $stateFilter, 'cinema' => $cinemaFilter], fn($v) => $v !== '' && $v !== []))) ?>"
                            class="ca-date-tab<?= $dateFilter === $val ? ' active' : '' ?>"
                        ><?= h($label) ?></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="ca-toolbar">
                <span class="ca-toolbar-count">
                    <?php if ($totalMoviesAll > $movieCount): ?>
                        Showing <?= $movieCount ?> of <?= $totalMoviesAll ?> movie<?= $totalMoviesAll !== 1 ? 's' : '' ?>
                        · <?= $totalSessionsAll ?> session<?= $totalSessionsAll !== 1 ? 's' : '' ?> in total
                    <?php else: ?>
                        Showing <?= $movieCount ?> movie<?= $movieCount !== 1 ? 's' : '' ?>
                        with <?= $totalSessionsAll ?> session<?= $totalSessionsAll !== 1 ? 's' : '' ?>
                    <?php endif; ?>
                </span>
                <div class="ca-toolbar-right">
                    <label for="sess-sort" class="sr-only">Sort movies by</label>
                    <select id="sess-sort" class="ca-sort-select">
                        <option>Sort movies by: Alphabetical</option>
                    </select>
                </div>
            </div>
<?php endif; ?>

            <?php if (!empty($sessionGroups)): ?>
                <?php foreach ($sessionGroups as $group):
                    $movieUrl  = $this->Url->build('/movies/' . $group['slug']);
                    // Real URL → use as-is. Relative posters/* path → SVG
                    // placeholder shipped under webroot/img/.
                    $posterPath = (string)($group['poster'] ?? '');
                    $isAbsolute = preg_match('#^https?://#', $posterPath) === 1;
                    $posterSrc  = $isAbsolute ? $posterPath : ($posterPath !== '' ? '/img/' . ltrim($posterPath, '/') : '');
                    $isPoster   = $posterSrc !== '';
                    $metaParts  = array_filter([$group['rating'], $group['runtime'], $group['release_year']]);
                ?>
                    <div class="ca-session-group">
                        <!-- Movie header -->
                        <div class="ca-session-movie-header">
                            <div class="ca-session-movie-poster">
                                <?php if ($isPoster): ?>
                                    <img src="<?= h($posterSrc) ?>" alt="Poster for <?= h($group['title']) ?>" loading="lazy">
                                <?php else: ?>
                                    <div class="ca-session-movie-poster-ph">
                                        <?= $iconMovie ?>
                                        <span>Poster</span>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="ca-session-movie-info">
                                <div class="ca-session-movie-title">
                                    <a href="<?= h($movieUrl) ?>"><?= h($group['title']) ?></a>
                                </div>
                                <?php if (!empty($metaParts)): ?>
                                    <div class="ca-session-movie-meta">
                                        <?php $first = true; ?>
                                        <?php foreach ($metaParts as $part): ?>
                                            <?php if (!$first): ?><span>|</span><?php endif; ?>
                                            <span><?= h($part) ?></span>
                                            <?php $first = false; ?>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Cinema blocks: show top 3 inline, rest behind a
                             <details> toggle so long lists don't dominate the page. -->
                        <?php
                        $INITIAL_CINEMAS = 3;
                        $cinemaBlocks    = $group['cinemas'];
                        $initialBlocks   = array_slice($cinemaBlocks, 0, $INITIAL_CINEMAS);
                        $hiddenBlocks    = array_slice($cinemaBlocks, $INITIAL_CINEMAS);
                        ?>
                        <?php foreach ($initialBlocks as $cinemaBlock): ?>
                            <div class="ca-session-cinema-block">
                                <div class="ca-session-cinema-name">
                                    <?= h($cinemaBlock['name']) ?>
                                    <?php if (!empty($cinemaBlock['location'])): ?>
                                        <span class="ca-session-cinema-distance">(<?= h($cinemaBlock['location']) ?>)</span>
                                    <?php endif; ?>
                                </div>

                                <div class="ca-session-time-slots">
                                    <?php foreach ($cinemaBlock['slots'] as $slot):
                                        $wrapper = !empty($slot['booking_url'])
                                            ? '<a href="' . h($slot['booking_url']) . '" target="_blank" rel="noopener" class="ca-session-slot">'
                                            : '<div class="ca-session-slot">';
                                        $wrapperClose = !empty($slot['booking_url']) ? '</a>' : '</div>';
                                    ?>
                                        <?= $wrapper ?>
                                            <span class="ca-session-slot-time"><?= h($slot['time']) ?></span>
                                            <?php if (!empty($slot['date_label'])): ?><span class="ca-session-slot-date"><?= h($slot['date_label']) ?></span><?php endif; ?>
                                            <span class="ca-session-slot-badges">
                                                <span class="<?= h($slot['badge_class']) ?>"><?= h($slot['abbr']) ?></span>
                                            </span>
                                        <?= $wrapperClose ?>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <?php if (!empty($hiddenBlocks)): ?>
                            <details class="ca-session-more">
                                <summary>Show <?= count($hiddenBlocks) ?> more cinema<?= count($hiddenBlocks) !== 1 ? 's' : '' ?></summary>
                                <?php foreach ($hiddenBlocks as $cinemaBlock): ?>
                                    <div class="ca-session-cinema-block">
                                        <div class="ca-session-cinema-name">
                                            <?= h($cinemaBlock['name']) ?>
                                            <?php if (!empty($cinemaBlock['location'])): ?>
                                                <span class="ca-session-cinema-distance">(<?= h($cinemaBlock['location']) ?>)</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="ca-session-time-slots">
                                            <?php foreach ($cinemaBlock['slots'] as $slot):
                                                $wrapper = !empty($slot['booking_url'])
                                                    ? '<a href="' . h($slot['booking_url']) . '" target="_blank" rel="noopener" class="ca-session-slot">'
                                                    : '<div class="ca-session-slot">';
                                                $wrapperClose = !empty($slot['booking_url']) ? '</a>' : '</div>';
                                            ?>
                                                <?= $wrapper ?>
                                                    <span class="ca-session-slot-time"><?= h($slot['time']) ?></span>
                                            <?php if (!empty($slot['date_label'])): ?><span class="ca-session-slot-date"><?= h($slot['date_label']) ?></span><?php endif; ?>
                                                    <span class="ca-session-slot-badges">
                                                        <span class="<?= h($slot['badge_class']) ?>"><?= h($slot['abbr']) ?></span>
                                                    </span>
                                                <?= $wrapperClose ?>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </details>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="ca-empty-state">
                    <h3>No sessions found</h3>
                    <p>There are no accessible sessions available for the selected date. Try selecting a different date or clearing your filters.</p>
                </div>
            <?php endif; ?>

            <?php if (!empty($hasMore)):
                // Build the next-page URL preserving every active filter.
                // gridonly=1 makes the response chrome-less so we can splat
                // the returned movie-group divs straight into the grid.
                $nextParams = array_filter([
                    'date'          => $dateFilter,
                    'q'             => $q,
                    'state'         => $stateFilter,
                    'cinema'        => $cinemaFilter,
                    'chain'         => $chainFilter ?? null,
                    'accessibility' => $captionFilter,
                    'sort'          => $sort ?? null,
                    'per_page'      => $perPage,
                    'page'          => $currentPage + 1,
                    'gridonly'      => 1,
                ], fn($v) => $v !== null && $v !== '' && $v !== []);
                $nextUrl = $this->Url->build('/sessions?' . http_build_query($nextParams));
                // Cake-side total knows the real movie count across all pages.
                $remaining = max(0, $totalMoviesAll - ($currentPage * $perPage));
                $nextChunk = min($perPage, $remaining);
            ?>
                <div class="ca-load-more-row" data-ca-load-more-row>
                    <button type="button"
                            class="ca-load-more-btn"
                            data-ca-load-more
                            data-next-url="<?= h($nextUrl) ?>">
                        Show <?= $nextChunk ?> more <?= ($nextChunk === 1) ? 'movie' : 'movies' ?>
                        <?php if ($remaining > $nextChunk): ?>
                            <span class="ca-load-more-btn__rest">(<?= $remaining - $nextChunk ?> more after that)</span>
                        <?php endif; ?>
                    </button>
                </div>
            <?php endif; ?>
        </main>
<?php if (!$gridonly): ?>
    </div>
</div>
<?php endif; ?>

<?php /* Load-more script must run inside the iframe's document too —
        the iframe loads with gridonly=1, so it has its own button to
        wire. The script must NOT be gated by !$gridonly. */ ?>
<script>
(function () {
    function wireLoadMore() {
        var btn = document.querySelector('[data-ca-load-more]');
        if (!btn || btn.dataset.caLoadMoreWired === '1') return;
        btn.dataset.caLoadMoreWired = '1';

        btn.addEventListener('click', function () {
            var url = btn.getAttribute('data-next-url');
            if (!url) return;
            btn.disabled = true;
            btn.textContent = 'Loading…';
            fetch(url, { credentials: 'same-origin' })
                .then(function (r) { return r.ok ? r.text() : Promise.reject('HTTP ' + r.status); })
                .then(function (html) {
                    var parser = new DOMParser();
                    var doc    = parser.parseFromString(html, 'text/html');
                    // Anchor: prefer <main>, fall back to whatever holds
                    // .ca-session-group (the iframe template doesn't
                    // always wrap in <main> depending on gridonly).
                    var main = document.querySelector('main.ca-main-content');
                    if (!main) {
                        var any = document.querySelector('.ca-session-group');
                        main = any ? any.parentElement : document.body;
                    }
                    var row = btn.closest('[data-ca-load-more-row]');

                    var groups = doc.querySelectorAll('.ca-session-group');
                    var nextRow = doc.querySelector('[data-ca-load-more-row]');

                    // Insert new groups right before the current button row
                    // so visual order stays sensible. Then replace the row
                    // with the next-page row (or drop it if we're done).
                    groups.forEach(function (g) {
                        if (row && row.parentElement) {
                            row.parentElement.insertBefore(g, row);
                        } else {
                            main.appendChild(g);
                        }
                    });
                    if (row) row.remove();
                    if (nextRow) {
                        main.appendChild(nextRow);
                        wireLoadMore();
                    }

                    // Tell the iframe-resize parent that we got taller.
                    if (window.parent && window.parent.postMessage) {
                        window.parent.postMessage({ type: 'hs:iframe-resize' }, '*');
                    }
                })
                .catch(function (err) {
                    console.warn('[sessions] load-more failed:', err);
                    btn.disabled = false;
                    btn.textContent = 'Show more (retry)';
                });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', wireLoadMore);
    } else {
        wireLoadMore();
    }
})();
</script>
