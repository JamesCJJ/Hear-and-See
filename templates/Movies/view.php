<?php
/**
 * @var \App\View\AppView $this
 * @var array<string, mixed> $movie
 */

$this->assign('title', 'Hear and See | ' . $movie['title']);
$this->assign('metaDescription', (string)$movie['summary']);

$liteUrl = 'https://hearandsee.com.au/';

/**
 * Demo session data to make the detail page feel more like a real product page.
 * In a real app, this would come from the database or an external feed.
 */
$sessionCards = [
    [
        'date' => 'Today',
        'time' => '8:10 PM',
        'cinema' => 'HOYTS Highpoint',
        'suburb' => 'Maribyrnong',
        'caption' => 'Open Captions',
    ],
    [
        'date' => 'Tomorrow',
        'time' => '6:35 PM',
        'cinema' => 'Village Century City',
        'suburb' => 'Glen Waverley',
        'caption' => 'Subtitles',
    ],
    [
        'date' => 'Saturday',
        'time' => '7:45 PM',
        'cinema' => 'HOYTS Highpoint',
        'suburb' => 'Maribyrnong',
        'caption' => 'Open Captions',
    ],
];

$similarTitles = [
    [
        'title' => 'Wicked',
        'slug' => 'wicked',
        'caption' => 'Open Captions',
    ],
    [
        'title' => 'Parasite',
        'slug' => 'parasite',
        'caption' => 'Subtitles',
    ],
    [
        'title' => 'Spirited Away',
        'slug' => 'spirited-away',
        'caption' => 'Subtitles',
    ],
];
?>

<main id="main-content" class="movie-detail-page">
    <header class="site-header" data-smart-header>
        <div class="container header-inner">
            <a href="<?= $this->Url->build('/') ?>" class="brand" aria-label="Hear and See home">
                <?= $this->Html->image('hearandsee_logo.png', [
                    'alt' => 'Hear and See logo',
                    'class' => 'brand-logo',
                ]) ?>
                <div class="brand-text">
                    <span class="brand-name">HEAR AND SEE</span>
                    <span class="brand-tag">Has Captions</span>
                </div>
            </a>

            <button
                class="nav-toggle"
                type="button"
                aria-expanded="false"
                aria-controls="site-nav"
                aria-label="Open navigation"
            >
                <span class="nav-toggle-line"></span>
                <span class="nav-toggle-line"></span>
                <span class="nav-toggle-line"></span>
            </button>

            <div class="nav-shell" id="nav-shell">
                <nav class="site-nav" id="site-nav" aria-label="Primary navigation">
                    <div class="site-nav-primary">
                        <a href="<?= $this->Url->build('/') ?>#now-showing">Now showing</a>
                        <a href="<?= $this->Url->build('/') ?>#sessions">Sessions</a>
                        <a href="<?= $this->Url->build('/') ?>#cinemas">Cinemas</a>
                        <a href="<?= $this->Url->build('/') ?>#alerts">Alerts</a>
                    </div>

                    <span class="site-nav-sep" aria-hidden="true"></span>

                    <div class="site-nav-utility">
                        <?= $this->Html->link('Help', ['controller' => 'Contact', 'action' => 'index']) ?>
                    </div>
                </nav>
            </div>

            <div class="header-actions">
                <a class="button button-secondary button-header" href="<?= h($liteUrl) ?>" target="_blank" rel="noopener">
                    Current site
                </a>
                <a class="button button-primary button-header" href="<?= $this->Url->build('/') ?>#sessions">
                    Browse sessions
                </a>
                <?= $this->Html->link('Account', ['controller' => 'Users', 'action' => 'auth'], ['class' => 'header-account-link']) ?>
            </div>
        </div>

        <div class="header-progress" aria-hidden="true">
            <span class="header-progress-bar"></span>
        </div>
    </header>

    <div class="nav-scrim" aria-hidden="true"></div>

    <section class="movie-detail-hero section">
        <div class="container">
            <div class="movie-detail-top">
                <a class="detail-back-link" href="<?= $this->Url->build('/') ?>#now-showing">← Back to movies</a>
            </div>

            <div class="movie-detail-layout">
                <div class="movie-detail-poster">
                    <?= $this->Html->image((string)$movie['poster'], [
                        'alt' => (string)$movie['poster_alt'],
                        'class' => 'movie-detail-image',
                    ]) ?>
                </div>

                <article class="movie-detail-content">
                    <p class="eyebrow">Movie details</p>
                    <h1><?= h((string)$movie['title']) ?></h1>

                    <div class="movie-badges" aria-label="Caption types">
                        <?php foreach ((array)$movie['caption_types'] as $type): ?>
                            <span class="caption-badge"><?= h((string)$type) ?></span>
                        <?php endforeach; ?>
                    </div>

                    <p class="section-text movie-detail-summary">
                        <?= h((string)$movie['summary']) ?>
                    </p>

                    <div class="movie-meta-list" aria-label="Movie information">
                        <div class="movie-meta-item">
                            <span class="movie-meta-label">Language</span>
                            <span class="movie-meta-value"><?= h((string)$movie['language']) ?></span>
                        </div>

                        <div class="movie-meta-item">
                            <span class="movie-meta-label">Runtime</span>
                            <span class="movie-meta-value"><?= h((string)$movie['runtime']) ?></span>
                        </div>

                        <div class="movie-meta-item">
                            <span class="movie-meta-label">Caption format</span>
                            <span class="movie-meta-value"><?= h(implode(', ', (array)$movie['caption_types'])) ?></span>
                        </div>
                    </div>

                    <div class="hs-detail-actions">
                        <a class="button button-primary" href="#session-list">View sessions</a>
                        <a class="button button-secondary" href="<?= h((string)$movie['booking_url']) ?>" target="_blank" rel="noopener">
                            Check current listings
                        </a>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <section id="session-list" class="section hs-content-section hs-sessions-section">
        <div class="container">
            <div class="section-heading">
                <p class="eyebrow">Available sessions</p>
                <h2>Next available screenings</h2>
                <p class="section-text">
                    A real product detail page should help users move from title discovery into practical next actions.
                </p>
            </div>

            <div class="hs-session-grid" aria-label="Available sessions">
                <?php foreach ($sessionCards as $session): ?>
                    <article class="hs-session-card">
                        <div class="hs-session-top">
                            <span class="hs-session-date"><?= h($session['date']) ?></span>
                            <span class="caption-badge"><?= h($session['caption']) ?></span>
                        </div>

                        <h3><?= h((string)$movie['title']) ?></h3>

                        <div class="hs-session-meta">
                            <span><?= h($session['time']) ?></span>
                            <span><?= h($session['cinema']) ?></span>
                            <span><?= h($session['suburb']) ?></span>
                        </div>

                        <div class="hs-session-actions">
                            <a class="button button-secondary hs-session-button" href="<?= h((string)$movie['booking_url']) ?>" target="_blank" rel="noopener">
                                Go to listing
                            </a>
                            <span class="hs-session-inline-link">Save alert</span>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="section hs-content-section">
        <div class="container">
            <div class="movie-detail-info-grid">
                <section class="movie-info-card">
                    <h2>Synopsis</h2>
                    <p><?= h((string)$movie['synopsis']) ?></p>
                </section>

                <section class="movie-info-card">
                    <h2>Available at</h2>
                    <ul class="movie-cinema-list">
                        <?php foreach ((array)$movie['cinemas'] as $cinema): ?>
                            <li><?= h((string)$cinema) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </section>

                <section class="movie-info-card">
                    <h2>Accessibility note</h2>
                    <p>
                        Caption formats are displayed here as real text so subtitle-dependent viewers can confirm the format
                        before moving to booking or session checking.
                    </p>
                </section>
            </div>
        </div>
    </section>

    <section class="section hs-format-section">
        <div class="container">
            <div class="section-heading">
                <p class="eyebrow">You may also like</p>
                <h2>Similar captioned titles</h2>
                <p class="section-text">
                    Cross-linking related titles helps the site feel like a real discovery platform instead of a static project page.
                </p>
            </div>

            <div class="hs-cinema-grid">
                <?php foreach ($similarTitles as $item): ?>
                    <article class="hs-cinema-card">
                        <div class="hs-cinema-top">
                            <h3><?= h($item['title']) ?></h3>
                            <span class="hs-cinema-count"><?= h($item['caption']) ?></span>
                        </div>

                        <p>Jump to another accessible title and keep browsing within the platform.</p>

                        <a class="hs-cinema-link" href="<?= $this->Url->build('/movies/' . $item['slug']) ?>">
                            View movie details
                        </a>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
</main>
