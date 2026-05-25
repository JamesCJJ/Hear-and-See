<?php
/**
 * @var \App\View\AppView $this
 * @var array<string, mixed> $movie
 * @var array<int, array<string, mixed>> $upcomingSessions
 * @var array<string, string> $dateOptions
 * @var array<int, string>    $cinemasList
 * @var array<string>         $states
 * @var string $dateFilter
 * @var string $cinemaFilter
 * @var string $stateFilter
 * @var array  $accessFilter
 * @var list<string> $currentUserSavedMovieSlugs
 */

$this->assign('title', 'CinemaAccess | ' . $movie['title']);
$this->assign('metaDescription', (string)($movie['summary'] ?: $movie['title']));

$dateOptions   = $dateOptions   ?? [];
$cinemasList   = $cinemasList   ?? [];
$states        = $states        ?? [];
$dateFilter    = $dateFilter    ?? '';
$cinemaFilter  = $cinemaFilter  ?? '';
$stateFilter   = $stateFilter   ?? '';
$accessFilter  = $accessFilter  ?? [];

// Per client (May 2026): only Open Captions + Subtitled shown. Scraping
// + backend filters still accept CC / AD / SS for direct-URL access.
$accessTypes = [
    'Open Captions'     => 'Open Captions',
    'English Subtitles' => 'Subtitled',
];
$genres      = ['Action', 'Comedy', 'Drama', 'Horror', 'Thriller', 'Documentary', 'Family', 'Animation'];
$ratings     = ['G', 'PG', 'M', 'MA15+', 'R18+'];

// Group sessions by date → cinema
$sessionsByDate = [];
$dateLabels     = [];
foreach ($upcomingSessions as $s) {
    $d = (string)($s['session_date'] ?? '');
    if ($d === '') continue;
    $sessionsByDate[$d][] = $s;
    $dateLabels[$d] = (string)($s['date'] ?? $d);
}

// Active date: prefer query param → first available
$activeDate = $dateFilter;
if (!isset($sessionsByDate[$activeDate])) {
    $activeDate = array_key_first($sessionsByDate) ?? '';
}

$activeSessions = $sessionsByDate[$activeDate] ?? [];
$byCinema       = [];
foreach ($activeSessions as $s) {
    $byCinema[$s['cinema']][] = $s;
}

// Badge helpers
$badgeAbbr = function(string $c): string {
    $t = strtolower($c);
    if (str_contains($t, 'open'))   return 'OC';
    if (str_contains($t, 'closed')) return 'CC';
    if (str_contains($t, 'audio'))  return 'AD';
    if (str_contains($t, 'sign'))   return 'SS';
    return strtoupper(substr($c, 0, 3));
};
$badgeClass = function(string $c): string {
    $t = strtolower($c);
    if (str_contains($t, 'open'))   return 'ca-badge ca-badge-oc';
    if (str_contains($t, 'closed')) return 'ca-badge ca-badge-cc';
    if (str_contains($t, 'audio'))  return 'ca-badge ca-badge-ad';
    if (str_contains($t, 'sign'))   return 'ca-badge ca-badge-sub';
    return 'ca-badge ca-badge-default';
};

$isPoster   = !empty($movie['poster']) && !str_contains((string)$movie['poster'], 'placeholder');
$movieUrl   = $this->Url->build('/movies/' . $movie['slug']);
$currentUserSavedMovieSlugs = $currentUserSavedMovieSlugs ?? [];
$isMovieSaved = in_array((string)$movie['slug'], $currentUserSavedMovieSlugs, true);
$movieSaveRedirect = $this->request->getRequestTarget();
$baseParams = array_filter(['cinema' => $cinemaFilter, 'state' => $stateFilter]
    + array_reduce($accessFilter, fn($c, $v) => $c + ['accessibility[]' => $v], []));
?>

<!-- Dark hero -->
<div class="mv-hero">
    <div class="ca-container mv-hero-inner">
        <div class="mv-poster-wrap">
            <?php if ($isPoster): ?>
                <img src="<?= h($movie['poster']) ?>" alt="<?= h($movie['poster_alt']) ?>" class="mv-poster-img">
            <?php else: ?>
                <div class="mv-poster-placeholder">
                    <svg width="40" height="40" viewBox="0 0 24 24" fill="none"><rect x="2" y="6" width="20" height="14" rx="2" stroke="currentColor" stroke-width="1.5"/><path d="M7 6V3M17 6V3M2 10h20" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
                    <span>Movie Poster</span>
                </div>
            <?php endif; ?>
        </div>

        <div class="mv-info">
            <div class="mv-rating-row">
                <?php if (!empty($movie['rating'])): ?>
                    <span class="mv-rating-badge"><?= h($movie['rating']) ?></span>
                <?php else: ?>
                    <?php /* Some scrapers (Moving Stories, festival cuts)
                              hand us movies with no AU classification at
                              all and TMDB has no fallback either - show
                              an explicit "not rated" pill so users don't
                              read the absence as an oversight. */ ?>
                    <span class="mv-rating-badge mv-rating-badge--unrated"
                          title="No classification provided by the cinema or TMDB. Treat with caution and check the booking page for content warnings.">
                        Not rated
                    </span>
                <?php endif; ?>
                <?php if (!empty($movie['content_warning'])): ?>
                    <span class="mv-content-warning"><?= h($movie['content_warning']) ?></span>
                <?php endif; ?>
            </div>

            <h1 class="mv-title"><?= h($movie['title']) ?></h1>

            <div class="mv-meta-row">
                <?php if (!empty($movie['runtime'])): ?><span><?= h($movie['runtime']) ?></span><?php endif; ?>
                <?php if (!empty($movie['release_date'])): ?>
                    <span class="mv-meta-sep">·</span>
                    <span>Released <?= h($movie['release_date']) ?></span>
                <?php elseif (!empty($movie['release_year'])): ?>
                    <span class="mv-meta-sep">·</span>
                    <span><?= h($movie['release_year']) ?></span>
                <?php endif; ?>
            </div>

            <?php if (!empty($movie['genres'])): ?>
                <div class="mv-genre-tags">
                    <?php foreach ($movie['genres'] as $g): ?>
                        <span class="ca-genre-tag"><?= h($g) ?></span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php /* Synopsis lives next to the poster now (client feedback:
                     the previous full-width row under the hero wasted space).
                     Falls back to the short summary if no full synopsis is
                     available, same precedence as the old mv-body block. */ ?>
            <?php if (!empty($movie['synopsis'])): ?>
                <p class="mv-synopsis mv-synopsis--hero"><?= h($movie['synopsis']) ?></p>
            <?php elseif (!empty($movie['summary'])): ?>
                <p class="mv-synopsis mv-synopsis--hero"><?= h($movie['summary']) ?></p>
            <?php endif; ?>

            <div class="mv-actions">
                <?php if ($isMovieSaved): ?>
                    <button type="button" class="mv-btn mv-btn-save is-saved" disabled aria-label="<?= h($movie['title']) ?> is already saved">
                        ✓ Saved movie
                    </button>
                <?php else: ?>
                    <?= $this->Form->create(null, [
                        'url' => '/dashboard/save-movie',
                        'class' => 'mv-save-movie-form',
                    ]) ?>
                    <?= $this->Form->hidden('slug', ['value' => (string)$movie['slug']]) ?>
                    <?= $this->Form->hidden('redirect', ['value' => $movieSaveRedirect]) ?>
                    <?= $this->Form->button('♡ Save movie', [
                        'class' => 'mv-btn mv-btn-save',
                        'type' => 'submit',
                        'aria-label' => 'Save ' . (string)$movie['title'] . ' to saved movies',
                    ]) ?>
                    <?= $this->Form->end() ?>
                <?php endif; ?>

                <?php if (!empty($movie['trailer_url'])): ?>
                    <a href="<?= h($movie['trailer_url']) ?>" target="_blank" rel="noopener" class="mv-btn mv-btn-trailer">
                        <svg width="13" height="13" viewBox="0 0 14 14"><polygon points="3,1 13,7 3,13" fill="currentColor"/></svg>
                        Watch Trailer
                    </a>
                <?php endif; ?>
                <a href="https://www.imdb.com/find?q=<?= urlencode($movie['title']) ?>" target="_blank" rel="noopener" class="mv-btn mv-btn-dark">
                    IMDb
                </a>
                <button type="button" class="mv-btn mv-btn-dark"
                        onclick="if(navigator.share){navigator.share({title:'<?= addslashes(h($movie['title'])) ?>',url:location.href})}else{navigator.clipboard.writeText(location.href)}">
                    Share
                </button>
            </div>
        </div>
    </div>
</div>

<?php /* Credits-only band. Synopsis moved into the hero next to the
         poster (above), so .mv-body only renders if we actually have
         director / cast to show - otherwise the empty white strip
         used to sit between the dark hero and the sessions area. */ ?>
<?php if (!empty($movie['director']) || !empty($movie['main_cast'])): ?>
<div class="mv-body">
    <div class="ca-container">
        <div class="mv-credits">
            <?php if (!empty($movie['director'])): ?>
                <div class="mv-credit-item">
                    <span class="mv-credit-label">Director</span>
                    <span class="mv-credit-value"><?= h($movie['director']) ?></span>
                </div>
            <?php endif; ?>
            <?php if (!empty($movie['main_cast'])): ?>
                <div class="mv-credit-item">
                    <span class="mv-credit-label">Stars</span>
                    <span class="mv-credit-value"><?= h($movie['main_cast']) ?></span>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Session Times (sidebar layout) -->
<div class="mv-sessions">
    <div class="ca-container">
        <h2 class="mv-sessions-heading">Session Times</h2>

        <div class="ca-layout-with-sidebar">

            <!-- Filter Sidebar -->
            <aside class="ca-sidebar">
                <form method="get" action="<?= h($movieUrl) ?>">
                    <input type="hidden" name="date" value="<?= h($activeDate) ?>">

                    <div class="ca-sidebar-section">
                        <label class="ca-sidebar-label" for="mv-cinema">Search Cinema</label>
                        <select id="mv-cinema" name="cinema" class="ca-sidebar-search">
                            <option value="">Select cinemas...</option>
                            <?php foreach ($cinemasList as $id => $name): ?>
                                <option value="<?= h($id) ?>" <?= (string)$cinemaFilter === (string)$id ? 'selected' : '' ?>>
                                    <?= h($name) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($cinemaFilter || $stateFilter || $accessFilter): ?>
                            <a class="ca-sidebar-clear" href="<?= h($movieUrl) ?>">Clear All</a>
                        <?php endif; ?>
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
                            <?php foreach ($genres as $g): ?>
                                <li><label class="ca-checkbox-item">
                                        <input type="checkbox" name="genre[]" value="<?= h($g) ?>">
                                        <?= h($g) ?>
                                    </label></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                    <div class="ca-sidebar-section">
                        <span class="ca-sidebar-label">Rating</span>
                        <ul class="ca-checkbox-list">
                            <?php foreach ($ratings as $r): ?>
                                <li><label class="ca-checkbox-item">
                                        <input type="checkbox" name="rating[]" value="<?= h($r) ?>">
                                        <?= h($r) ?>
                                    </label></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                    <div class="ca-sidebar-section">
                        <span class="ca-sidebar-label">Accessibility</span>
                        <ul class="ca-checkbox-list">
                            <?php foreach ($accessTypes as $value => $label): ?>
                                <li><label class="ca-checkbox-item">
                                        <input type="checkbox" name="accessibility[]" value="<?= h($value) ?>"
                                            <?= in_array($value, $accessFilter, true) ? 'checked' : '' ?>>
                                        <?= h($label) ?>
                                    </label></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                    <div class="ca-sidebar-section">
                        <span class="ca-sidebar-label">Date</span>
                        <div class="ca-date-btn-list">
                            <?php foreach ($dateOptions as $d => $label): ?>
                                <button type="button"
                                        class="ca-date-btn<?= $d === $activeDate ? ' active' : '' ?>"
                                        data-ca-date-btn="<?= h($d) ?>">
                                    <?= h($label) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <button type="submit" class="ca-sidebar-apply">Apply Filters</button>
                    <a href="<?= h($movieUrl) ?>" class="ca-sidebar-clear-all" data-ca-clear-all>Clear All Filters</a>
                </form>
            </aside>

            <!-- Session results -->
            <main class="ca-main-content">
                <?php if (!empty($dateOptions)): ?>
                    <div class="ca-date-tabs" style="margin-bottom:20px;">
                        <?php foreach ($dateOptions as $d => $label): ?>
                            <?php
                            $params = array_filter([
                                'date'   => $d,
                                'cinema' => $cinemaFilter,
                                'state'  => $stateFilter,
                            ]);
                            foreach ($accessFilter as $a) {
                                $params['accessibility[]'] = $a;
                            }
                            ?>
                            <a href="<?= h($movieUrl . '?' . http_build_query($params)) ?>"
                               class="ca-date-tab<?= $d === $activeDate ? ' active' : '' ?>">
                                <?= h($label) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($byCinema)): ?>

                    <div class="ca-toolbar" style="margin-bottom:16px;">
                        <span class="ca-toolbar-count">
                            Showing <?= count($activeSessions) ?> session<?= count($activeSessions) !== 1 ? 's' : '' ?>
                            at <?= count($byCinema) ?> cinema<?= count($byCinema) !== 1 ? 's' : '' ?>
                        </span>
                    </div>

                    <?php foreach ($byCinema as $cinemaName => $slots): ?>
                        <div class="mv-cinema-block">
                            <div class="mv-cinema-name">
                                <?= h($cinemaName) ?>
                                <?php if (!empty($slots[0]['suburb'])): ?>
                                    <span class="mv-cinema-location"><?= h($slots[0]['suburb']) ?></span>
                                <?php endif; ?>
                            </div>

                            <div class="ca-session-time-slots">
                                <?php foreach ($slots as $slot):
                                    $bookUrl = !empty($slot['booking_url']) ? $slot['booking_url'] : ($movie['booking_url'] ?? '#');
                                    $abbr    = $badgeAbbr((string)($slot['caption'] ?? ''));
                                    $cls     = $badgeClass((string)($slot['caption'] ?? ''));
                                    ?>
                                    <a href="<?= h($bookUrl) ?>" target="_blank" rel="noopener" class="ca-session-slot">
                                        <span class="ca-session-slot-time"><?= h($slot['time']) ?></span>
                                        <span class="ca-session-slot-badges">
                                            <span class="<?= h($cls) ?>"><?= h($abbr) ?></span>
                                        </span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>

                <?php else: ?>
                    <div class="ca-empty-state" style="padding:40px 0;">
                        <h3>No sessions found</h3>
                        <p>Try selecting a different date or clearing your filters.</p>
                        <?php if (!empty($movie['booking_url'])): ?>
                            <a href="<?= h($movie['booking_url']) ?>" target="_blank" rel="noopener"
                               class="ca-btn ca-btn-primary" style="display:inline-flex;margin-top:16px;">
                                Check cinema website
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </main>
        </div><!-- end sidebar layout -->
    </div>
</div>

<?php
// Back link round-trips the filter state. Movies/index.php propagates
// the query string into the detail URL when the user clicks a poster,
// so by the time we land here the request already carries cinema /
// state / accessibility / etc. Just echo them back onto /movies and
// the grid lands with the same filters applied.
$backQs = $this->request->getQueryParams();
$backUrl = $this->Url->build('/movies') . ($backQs ? '?' . http_build_query($backQs) : '');
?>
<div class="ca-container" style="padding: 20px 0 48px;">
    <a href="<?= h($backUrl) ?>" class="mv-back-link">← Back to movies</a>
</div>
