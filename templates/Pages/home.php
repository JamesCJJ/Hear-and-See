<?php
/**
 * @var \App\View\AppView $this
 * @var array $featuredMovies
 * @var bool  $hasFeaturedMovies
 * @var list<string> $currentUserSavedMovieSlugs
 */

$this->assign('title', 'CinemaAccess | Movies with Open Captions');
$this->assign('metaDescription', 'Find accessible cinema sessions near you. Browse movies with open captions, closed captions, and audio description.');

$featuredMovies    = $featuredMovies ?? [];
$hasFeaturedMovies = $hasFeaturedMovies ?? !empty($featuredMovies);

$pageSize = 10;
$visible  = array_slice($featuredMovies, 0, $pageSize);
$hidden   = array_slice($featuredMovies, $pageSize);
$total    = count($featuredMovies);

/** Inline SVG icons */
$iconMovie  = '<svg width="40" height="40" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="2" y="6" width="20" height="14" rx="2" stroke="currentColor" stroke-width="1.5"/><path d="M7 6V3M17 6V3M2 10h20" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><rect x="6" y="14" width="3" height="3" rx=".5" fill="currentColor"/><rect x="10.5" y="14" width="3" height="3" rx=".5" fill="currentColor"/><rect x="15" y="14" width="3" height="3" rx=".5" fill="currentColor"/></svg>';

$currentUserSavedMovieSlugs = $currentUserSavedMovieSlugs ?? [];
$movieSaveRedirect = $this->request->getRequestTarget();
?>

<div class="ca-container">
    <div class="ca-page-header">
        <h1>Movies with Open Captions</h1>
        <p>Find accessible cinema sessions near you</p>
    </div>

    <div class="ca-toolbar">
        <span class="ca-toolbar-count" data-ca-movie-count>
            Showing <?= min($pageSize, $total) ?><?= $total > $pageSize ? ' of ' . $total : '' ?> movie<?= $total !== 1 ? 's' : '' ?>
        </span>
        <div class="ca-toolbar-right">
            <label for="ca-sort-home" class="sr-only">Sort by</label>
            <select id="ca-sort-home" class="ca-sort-select" data-ca-sort>
                <option value="">Sort by: Alphabetical</option>
                <option value="alpha-asc">A → Z</option>
                <option value="alpha-desc">Z → A</option>
            </select>
        </div>
    </div>

    <?php if ($hasFeaturedMovies): ?>

        <div class="ca-movie-grid" data-ca-movie-grid>
            <?php foreach ($featuredMovies as $i => $movie):
                $isHidden  = $i >= $pageSize;
                $movieUrl  = $this->Url->build('/movies/' . $movie['slug']);
                $isPoster  = !empty($movie['poster']) && !str_contains((string)$movie['poster'], 'placeholder');
                $rating    = $movie['rating'] ?? '';
                $runtime   = $movie['runtime'] ?? '';
                $year      = $movie['release_year'] ?? '';
                $metaParts = array_filter([$rating, $runtime, $year]);
                ?>
                <article
                    class="ca-movie-card<?= $isHidden ? ' ca-hidden' : '' ?>"
                    data-ca-movie-card
                    data-title="<?= h($movie['title']) ?>"
                    style="<?= $isHidden ? 'display:none' : '' ?>"
                >
                    <a href="<?= h($movieUrl) ?>" tabindex="-1" aria-hidden="true">
                        <div class="ca-movie-poster">
                            <?php if ($isPoster): ?>
                                <img
                                    src="<?= h($movie['poster']) ?>"
                                    alt="<?= h($movie['poster_alt'] ?? $movie['title']) ?>"
                                    loading="lazy"
                                >
                            <?php else: ?>
                                <div class="ca-movie-poster-placeholder">
                                    <?= $iconMovie ?>
                                    <span>Movie Poster</span>
                                </div>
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

                        <div class="ca-movie-card-actions">
                            <?php if (in_array((string)$movie['slug'], $currentUserSavedMovieSlugs, true)): ?>
                                <button type="button" class="ca-save-movie-btn is-saved" disabled aria-label="<?= h($movie['title']) ?> is already saved">
                                    ✓ Saved
                                </button>
                            <?php else: ?>
                                <?= $this->Form->create(null, [
                                    'url' => '/dashboard/save-movie',
                                    'class' => 'ca-save-movie-form',
                                ]) ?>
                                <?= $this->Form->hidden('slug', ['value' => (string)$movie['slug']]) ?>
                                <?= $this->Form->hidden('redirect', ['value' => $movieSaveRedirect]) ?>
                                <?= $this->Form->button('♡ Save movie', [
                                    'class' => 'ca-save-movie-btn',
                                    'type' => 'submit',
                                    'aria-label' => 'Save ' . (string)$movie['title'] . ' to saved movies',
                                ]) ?>
                                <?= $this->Form->end() ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <?php if (count($featuredMovies) > $pageSize): ?>
            <div class="ca-load-more-wrap">
                <button class="ca-btn ca-btn-primary" data-ca-load-more>
                    Load More Movies
                </button>
            </div>
        <?php endif; ?>

    <?php else: ?>
        <div class="ca-empty-state">
            <h3>No movies available right now</h3>
            <p>Once the scraper runs, newly imported movies will appear here automatically.</p>
        </div>
    <?php endif; ?>
</div>
