<?php
/**
 * @var \App\View\AppView $this
 * @var array<string, mixed> $movie
 */

$this->assign('title', 'Hear and See | ' . $movie['title']);
$this->assign('metaDescription', (string)$movie['summary']);
?>

<main id="main-content" class="movie-detail-page">
    <header class="hs-site-header" aria-label="Primary">
        <div class="container hs-header-inner">
            <a class="hs-brand" href="<?= $this->Url->build('/') ?>" aria-label="Hear and See home">
                <?= $this->Html->image('hearandsee_logo.png', [
                    'alt' => 'Hear and See logo',
                    'class' => 'hs-brand-logo',
                ]) ?>
                <span class="hs-brand-text">
                    <span class="hs-brand-line-1">HEAR AND SEE</span>
                    <span class="hs-brand-line-2">HAS CAPTIONS</span>
                </span>
            </a>

            <nav class="hs-nav" aria-label="Main navigation">
                <a href="<?= $this->Url->build('/') ?>#featured">Featured</a>
                <a href="<?= $this->Url->build('/') ?>#caption-types">Caption types</a>
                <a href="<?= $this->Url->build('/') ?>#why-it-matters">Why it matters</a>
                <a href="<?= $this->Url->build('/') ?>#contact-us">Contact us</a>
                <a href="<?= $this->Url->build('/account') ?>">Account</a>
            </nav>

            <div class="hs-header-actions">
                <a class="button button-secondary" href="https://hearandsee.com.au/" target="_blank" rel="noopener">
                    Lite version
                </a>
                <a class="button button-primary" href="<?= $this->Url->build('/') ?>">
                    Full home
                </a>
            </div>
        </div>
    </header>

    <section class="section movie-detail-section">
        <div class="container">
            <div class="movie-detail-top">
                <a class="detail-back-link" href="<?= $this->Url->build('/') ?>#featured">← Back to movie grid</a>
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

                    <section class="movie-copy-block" aria-labelledby="synopsis-heading">
                        <h2 id="synopsis-heading">Synopsis</h2>
                        <p><?= h((string)$movie['synopsis']) ?></p>
                    </section>

                    <section class="movie-copy-block" aria-labelledby="cinema-heading">
                        <h2 id="cinema-heading">Available at</h2>
                        <ul class="movie-cinema-list">
                            <?php foreach ((array)$movie['cinemas'] as $cinema): ?>
                                <li><?= h((string)$cinema) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </section>

                    <section class="movie-copy-block" aria-labelledby="access-heading">
                        <h2 id="access-heading">Accessibility note</h2>
                        <p>
                            Caption types are displayed here as real text so subtitle-dependent viewers can confirm the format
                            before moving to booking or session checking.
                        </p>
                    </section>

                    <div class="hs-detail-actions">
                        <a class="button button-primary" href="<?= h((string)$movie['booking_url']) ?>" target="_blank" rel="noopener">
                            Check current listings
                        </a>
                        <a class="button button-secondary" href="<?= $this->Url->build('/') ?>">
                            Back to full view
                        </a>
                    </div>
                </article>
            </div>
        </div>
    </section>
</main>
