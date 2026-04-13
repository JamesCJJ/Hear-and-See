<?php
/**
 * @var \App\View\AppView $this
 * @var array<string, mixed> $movie
 * @var array<int, array<string, mixed>> $upcomingSessions
 */

$this->assign('title', 'Hear and See | ' . $movie['title']);
$this->assign('metaDescription', (string)$movie['summary']);

$liteUrl = 'https://hearandsee.com.au/';
$homeUrl = $this->Url->build(['controller' => 'Pages', 'action' => 'home']);
$cinemaCount = count((array)$movie['cinemas']);
$authUser = $this->request->getSession()->read('Auth.user');
$saveRedirect = $this->request->getRequestTarget() ?: $this->Url->build('/movies/' . $movie['slug']);
$setAlertHref = $authUser
    ? '/dashboard#alerts'
    : $this->Url->build(['controller' => 'Users', 'action' => 'auth', '?' => ['mode' => 'login']]);
$setAlertTitle = $authUser
    ? 'Open alert preferences on your dashboard'
    : 'Log in to set up caption and session alerts';
?>

<main id="main-content" class="movie-detail-page movie-detail-page--enhanced">
    <header class="site-header" data-smart-header>
        <div class="container header-inner">
            <a href="<?= $homeUrl ?>" class="brand" aria-label="Hear and See home">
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
                        <a href="<?= $homeUrl ?>#now-showing">Now showing</a>
                        <a href="<?= $homeUrl ?>#sessions">Sessions</a>
                        <a href="<?= $homeUrl ?>#cinemas">Cinemas</a>
                        <a href="<?= $homeUrl ?>#alerts">Alerts</a>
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
                <a class="button button-primary button-header" href="<?= $homeUrl ?>#sessions">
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
                <a class="detail-back-link" href="<?= $homeUrl ?>#now-showing">← Back to movies</a>
            </div>

            <div class="movie-detail-layout movie-detail-layout--enhanced">
                <aside class="movie-detail-poster movie-detail-poster--enhanced">
                    <div class="movie-detail-poster-card">
                        <div class="movie-detail-poster-frame">
                            <?= $this->Html->image((string)$movie['poster'], [
                                'alt' => (string)$movie['poster_alt'],
                                'class' => 'movie-detail-image',
                            ]) ?>
                        </div>

                        <div class="movie-detail-poster-meta">
                            <div class="movie-detail-poster-stat">
                                <span class="movie-detail-poster-label">Format</span>
                                <strong><?= h(implode(', ', (array)$movie['caption_types'])) ?></strong>
                            </div>
                            <div class="movie-detail-poster-stat">
                                <span class="movie-detail-poster-label">Available at</span>
                                <strong><?= h((string)$cinemaCount) ?> cinemas</strong>
                            </div>
                        </div>
                    </div>
                </aside>

                <article class="movie-detail-content movie-detail-content--enhanced">
                    <div class="movie-detail-heading">
                        <div>
                            <p class="eyebrow">Movie details</p>
                            <h1><?= h((string)$movie['title']) ?></h1>
                        </div>

                        <div class="movie-badges" aria-label="Caption types">
                            <?php foreach ((array)$movie['caption_types'] as $type): ?>
                                <span class="caption-badge"><?= h((string)$type) ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <p class="movie-detail-kicker">
                        Accessible movie information designed to help users confirm caption format before booking.
                    </p>

                    <p class="section-text movie-detail-summary">
                        <?= h((string)$movie['summary']) ?>
                    </p>

                    <div class="movie-meta-list movie-meta-list--enhanced" aria-label="Movie information">
                        <div class="movie-meta-item movie-meta-item--accent">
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

                        <div class="movie-meta-item">
                            <span class="movie-meta-label">Cinema partners</span>
                            <span class="movie-meta-value"><?= h((string)$cinemaCount) ?> locations</span>
                        </div>
                    </div>

                    <div class="movie-detail-sections">
                        <section class="movie-detail-section-card">
                            <div class="movie-detail-section-header">
                                <span class="movie-info-eyebrow">Story</span>
                                <h2>Synopsis</h2>
                            </div>
                            <p class="movie-detail-section-text">
                                <?= h((string)$movie['synopsis']) ?>
                            </p>
                        </section>

                        <div class="movie-detail-rich-grid">
                            <section class="movie-detail-section-card">
                                <div class="movie-detail-section-header">
                                    <span class="movie-info-eyebrow">Where to watch</span>
                                    <h2>Available at</h2>
                                </div>

                                <?php if (!empty($movie['cinemas'])) : ?>
                                    <ul class="movie-cinema-chip-list">
                                        <?php foreach ((array)$movie['cinemas'] as $cinema): ?>
                                            <li class="movie-cinema-chip"><?= h((string)$cinema) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php else : ?>
                                    <p class="movie-detail-section-text">No active cinema locations available yet.</p>
                                <?php endif; ?>
                            </section>

                            <section class="movie-detail-section-card movie-detail-section-card--note">
                                <div class="movie-detail-section-header">
                                    <span class="movie-info-eyebrow">Accessibility</span>
                                    <h2>Accessibility note</h2>
                                </div>

                                <div class="movie-detail-note movie-detail-note--block">
                                    <span class="movie-detail-note-dot" aria-hidden="true"></span>
                                    <span>
                                        Caption formats are displayed as real text rather than icons alone, helping users
                                        confirm the format before booking or checking session times.
                                    </span>
                                </div>
                            </section>
                        </div>
                    </div>

                    <div class="hs-detail-actions hs-detail-actions--enhanced">
                        <a class="button button-primary" href="#session-list">View sessions</a>
                        <a class="button button-secondary" href="<?= h((string)$movie['booking_url']) ?>" target="_blank" rel="noopener">
                            Check current listings
                        </a>

                        <?php if ($authUser) : ?>
                            <?= $this->Form->create(null, [
                                'url' => '/dashboard/save-movie',
                                'class' => 'hs-detail-save-form',
                            ]) ?>
                            <?= $this->Form->hidden('slug', ['value' => (string)$movie['slug']]) ?>
                            <?= $this->Form->hidden('redirect', ['value' => $saveRedirect]) ?>
                            <?= $this->Form->button('Save', [
                                'class' => 'button button-secondary',
                                'type' => 'submit',
                                'escapeTitle' => false,
                            ]) ?>
                            <?= $this->Form->end() ?>
                        <?php else : ?>
                            <a
                                class="button button-secondary"
                                href="<?= $this->Url->build(['controller' => 'Users', 'action' => 'auth', '?' => ['mode' => 'login']]) ?>"
                            >Save</a>
                        <?php endif; ?>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <section id="session-list" class="section hs-content-section hs-sessions-section hs-sessions-section--enhanced">
        <div class="container">
            <div class="section-heading section-heading--detail">
                <p class="eyebrow">Available sessions</p>
                <h2>Next available screenings</h2>
                <p class="section-text">
                    Choose a time, confirm the caption type, and jump directly to the partner cinema listing.
                </p>
            </div>

            <?php if (!empty($upcomingSessions)) : ?>
                <div class="hs-session-grid hs-session-grid--enhanced" aria-label="Available sessions">
                    <?php foreach ($upcomingSessions as $session): ?>
                        <?php
                        $sessionBookingUrl = trim((string)($session['booking_url'] ?? ''));
                        if ($sessionBookingUrl === '') {
                            $sessionBookingUrl = (string)$movie['booking_url'];
                        }
                        ?>
                        <article class="hs-session-card hs-session-card--enhanced">
                            <div class="hs-session-card-inner">
                                <div class="hs-session-top">
                                    <span class="hs-session-date"><?= h((string)($session['date'] ?? '')) ?></span>
                                    <span class="caption-badge"><?= h((string)($session['caption'] ?? '')) ?></span>
                                </div>

                                <div class="hs-session-time"><?= h((string)($session['time'] ?? '')) ?></div>

                                <h3><?= h((string)$movie['title']) ?></h3>

                                <div class="hs-session-meta hs-session-meta--enhanced">
                                    <span class="hs-session-cinema"><?= h((string)($session['cinema'] ?? 'Unknown cinema')) ?></span>
                                    <span class="hs-session-location"><?= h((string)($session['suburb'] ?? 'Available location')) ?></span>
                                </div>

                                <div class="hs-session-actions hs-session-actions--enhanced">
                                    <a class="button button-secondary hs-session-button" href="<?= h($sessionBookingUrl) ?>" target="_blank" rel="noopener">
                                        Go to listing
                                    </a>
                                    <?= $this->Html->link('Set alert', $setAlertHref, [
                                        'class' => 'hs-session-inline-link',
                                        'title' => $setAlertTitle,
                                    ]) ?>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else : ?>
                <div class="movie-detail-section-card">
                    <div class="movie-detail-section-header">
                        <span class="movie-info-eyebrow">No live sessions</span>
                        <h2>No upcoming screenings found</h2>
                    </div>
                    <p class="movie-detail-section-text">
                        There are currently no future sessions for this title in the live database.
                        Please check again later or open the current cinema listing.
                    </p>

                    <div class="hs-detail-actions hs-detail-actions--enhanced">
                        <a class="button button-secondary" href="<?= h((string)$movie['booking_url']) ?>" target="_blank" rel="noopener">
                            Check current listings
                        </a>
                        <?= $this->Html->link('Set alert', $setAlertHref, [
                            'class' => 'button button-secondary',
                            'title' => $setAlertTitle,
                        ]) ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>
</main>
