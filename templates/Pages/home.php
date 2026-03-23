<?php
/**
 * @var \App\View\AppView $this
 */

$this->assign('title', 'Hear and See | Full Version');
$this->assign(
    'metaDescription',
    'Browse captioned movie screenings in a visually engaging poster-based grid with clear caption labels and accessible details pages.'
);

$liteUrl = 'https://hearandsee.com.au/';
$authUser = $this->request->getAttribute('identity');

$featuredMovies = [
    [
        'slug' => 'wicked',
        'title' => 'Wicked',
        'poster' => 'posters/wicked.jpg',
        'poster_alt' => 'Poster for Wicked showing the two lead characters against a dramatic fantasy backdrop.',
        'caption_types' => ['Open Captions'],
        'summary' => 'A visually rich musical fantasy with selected captioned screenings for subtitle-dependent viewers.',
    ],
    [
        'slug' => 'inside-out-2',
        'title' => 'Inside Out 2',
        'poster' => 'posters/inside-out-2.jpg',
        'poster_alt' => 'Poster for Inside Out 2 featuring colourful animated emotion characters.',
        'caption_types' => ['Open Captions'],
        'summary' => 'A family-friendly animated feature with accessible sessions that are easy to spot in the full view.',
    ],
    [
        'slug' => 'parasite',
        'title' => 'Parasite',
        'poster' => 'posters/parasite.jpg',
        'poster_alt' => 'Poster for Parasite showing the ensemble cast in a tense outdoor setting.',
        'caption_types' => ['Subtitles'],
        'summary' => 'An acclaimed Korean film presented with subtitles for audiences who rely on readable dialogue.',
    ],
    [
        'slug' => 'spirited-away',
        'title' => 'Spirited Away',
        'poster' => 'posters/spirited-away.jpg',
        'poster_alt' => 'Poster for Spirited Away showing Chihiro in front of the illuminated bathhouse.',
        'caption_types' => ['Subtitles'],
        'summary' => 'A beloved Japanese animated classic with subtitled screenings in an accessible entertainment-hub layout.',
    ],
    [
        'slug' => 'dune-part-two',
        'title' => 'Dune: Part Two',
        'poster' => 'posters/dune-part-two.jpg',
        'poster_alt' => 'Poster for Dune Part Two showing the main characters in desert tones.',
        'caption_types' => ['Open Captions', 'Subtitles'],
        'summary' => 'An epic large-format release where clear caption information helps viewers compare session types quickly.',
    ],
    [
        'slug' => 'your-name',
        'title' => 'Your Name',
        'poster' => 'posters/your-name.jpg',
        'poster_alt' => 'Poster for Your Name featuring the two protagonists under a bright sky.',
        'caption_types' => ['Subtitles'],
        'summary' => 'A popular Japanese animated romance surfaced in a poster-based browsing experience rather than a text-only list.',
    ],
];
?>

<main id="main-content" class="hs-home-page">
    <header class="site-header" data-smart-header>
        <div class="container header-inner">
            <a href="#top" class="brand" aria-label="Hear and See home">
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
                        <a href="#featured" data-nav-link>Featured</a>
                        <a href="#caption-types" data-nav-link>Caption types</a>
                        <a href="#why-it-matters" data-nav-link>Why it matters</a>
                        <a href="#explore" data-nav-link>Explore</a>
                        <a href="#next-step" data-nav-link>Next step</a>
                    </div>

                    <span class="site-nav-sep" aria-hidden="true"></span>

                    <div class="site-nav-utility">
                        <?= $this->Html->link('Contact us', ['controller' => 'Contact', 'action' => 'index']) ?>
                        <?php if ($authUser) : ?>
                            <?= $this->Html->link('Account', ['controller' => 'Users', 'action' => 'dashboard']) ?>
                            <?= $this->Html->link('Log out', ['controller' => 'Users', 'action' => 'logout'], ['class' => 'nav-logout']) ?>
                        <?php else : ?>
                            <?= $this->Html->link('Account', ['controller' => 'Users', 'action' => 'auth']) ?>
                        <?php endif; ?>
                    </div>
                </nav>
            </div>

            <div class="header-actions">
                <a class="button button-secondary button-header" href="<?= h($liteUrl) ?>" target="_blank" rel="noopener">
                    Current site
                </a>
                <a class="button button-primary button-header" href="#featured">
                    Start browsing
                </a>
            </div>
        </div>

        <div class="header-progress" aria-hidden="true">
            <span class="header-progress-bar"></span>
        </div>
    </header>

    <div class="nav-scrim" aria-hidden="true"></div>

    <section class="hs-hero section" id="top">
        <div class="hero-blur hero-blur-a" aria-hidden="true"></div>
        <div class="hero-blur hero-blur-b" aria-hidden="true"></div>
        <div class="hero-grid-overlay" aria-hidden="true"></div>
        <div class="hero-orbit hero-orbit-a" aria-hidden="true"></div>
        <div class="hero-orbit hero-orbit-b" aria-hidden="true"></div>

        <div class="container hs-hero-layout">
            <div class="hs-hero-copy reveal">
                <p class="eyebrow">Full Version</p>
                <h1>Browse captioned movies in a visual, accessible full view</h1>
                <p class="section-text">
                    Hear and See helps subtitle-dependent viewers discover captioned screenings faster through a modern,
                    poster-based browsing experience. Instead of scanning a wall of text, users can explore movies by title,
                    poster and caption type in one responsive interface.
                </p>

                <div class="hs-hero-actions">
                    <a class="button button-primary" href="#featured">Browse featured movies</a>
                    <a class="button button-secondary" href="<?= h($liteUrl) ?>" target="_blank" rel="noopener">
                        Open lite version
                    </a>
                </div>

                <ul class="hs-hero-points" aria-label="Key features">
                    <li>Poster-based movie discovery</li>
                    <li>Clear text badges for caption types</li>
                    <li>Accessible single movie detail pages</li>
                </ul>
            </div>

            <div class="hs-hero-panel reveal" aria-hidden="true">
                <div class="hs-hero-card">
                    <span class="hs-mini-label">Accessible browsing</span>
                    <strong>Interactive Movie Grid</strong>
                    <p>Find open-captioned and subtitled screenings quickly in a full entertainment-hub experience.</p>
                </div>

                <div class="hs-hero-card">
                    <span class="hs-mini-label">Responsive layout</span>
                    <strong>Desktop to mobile</strong>
                    <p>Semantic cards and flexible layout support browsing across desktop, tablet and mobile screens.</p>
                </div>
            </div>
        </div>
    </section>

    <section id="featured" class="section hs-featured-section" aria-labelledby="featured-heading">
        <div class="container">
            <div class="section-heading reveal">
                <p class="eyebrow">Featured</p>
                <h2 id="featured-heading">Interactive Movie Grid</h2>
                <p class="section-text">
                    Browse captioned screenings through semantic movie cards with poster images, meaningful alt text,
                    real-text movie titles and clearly labelled caption types.
                </p>
            </div>

            <div class="movies-grid" aria-label="Featured movie results">
                <?php foreach ($featuredMovies as $movie): ?>
                    <article class="movie-grid-card reveal" data-tilt-card>
                        <a
                            class="movie-card-link"
                            href="<?= $this->Url->build('/movies/' . $movie['slug']) ?>"
                            aria-label="View details for <?= h($movie['title']) ?>"
                        >
                            <div class="movie-poster-wrap">
                                <?= $this->Html->image($movie['poster'], [
                                    'alt' => $movie['poster_alt'],
                                    'class' => 'movie-poster-image',
                                    'loading' => 'lazy',
                                ]) ?>
                            </div>

                            <div class="movie-card-content">
                                <h3 class="movie-title"><?= h($movie['title']) ?></h3>

                                <div class="movie-badges" aria-label="Caption types">
                                    <?php foreach ($movie['caption_types'] as $type): ?>
                                        <span class="caption-badge"><?= h($type) ?></span>
                                    <?php endforeach; ?>
                                </div>

                                <p class="movie-summary"><?= h($movie['summary']) ?></p>
                                <span class="movie-details-link">View movie details</span>
                            </div>
                        </a>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section id="caption-types" class="section" aria-labelledby="caption-types-heading">
        <div class="container">
            <div class="section-heading reveal">
                <p class="eyebrow">Caption types</p>
                <h2 id="caption-types-heading">Understand the difference at a glance</h2>
                <p class="section-text">
                    Caption information is shown as clear text badges on each card so users do not need to rely on icons alone.
                </p>
            </div>

            <div class="hs-info-grid">
                <article class="hs-info-card reveal" data-tilt-card>
                    <span class="caption-badge">Open Captions</span>
                    <h3>Open Captions</h3>
                    <p>
                        Open Captions are visible on screen for everyone in the cinema. They support viewers who depend on
                        readable dialogue and sound cues during a screening.
                    </p>
                </article>

                <article class="hs-info-card reveal" data-tilt-card>
                    <span class="caption-badge">Subtitles</span>
                    <h3>Subtitles</h3>
                    <p>
                        Subtitles usually provide spoken dialogue in text form. They are particularly useful for films presented
                        in languages other than English and for viewers who rely on text support.
                    </p>
                </article>
            </div>
        </div>
    </section>

    <section id="why-it-matters" class="section hs-why-section" aria-labelledby="why-it-matters-heading">
        <div class="container">
            <div class="section-heading reveal">
                <p class="eyebrow">Why it matters</p>
                <h2 id="why-it-matters-heading">From text-heavy listings to a modern entertainment hub</h2>
            </div>

            <div class="hs-why-grid">
                <article class="hs-why-card reveal" data-tilt-card>
                    <h3>Faster discovery</h3>
                    <p>
                        Users can identify a movie by poster and title first, then confirm caption type without scanning a long
                        text list line by line.
                    </p>
                </article>

                <article class="hs-why-card reveal" data-tilt-card>
                    <h3>Better accessibility</h3>
                    <p>
                        Real text labels, meaningful alt text and semantic structure improve clarity for assistive technologies
                        and for users who need a more readable browsing experience.
                    </p>
                </article>

                <article class="hs-why-card reveal" data-tilt-card>
                    <h3>More engaging experience</h3>
                    <p>
                        A visual grid feels closer to a contemporary cinema platform, helping Hear and See evolve beyond a
                        simple table of screenings.
                    </p>
                </article>
            </div>
        </div>
    </section>

    <section id="explore" class="section" aria-labelledby="explore-heading">
        <div class="container">
            <div class="section-heading reveal">
                <p class="eyebrow">Explore</p>
                <h2 id="explore-heading">Designed for accessible browsing across devices</h2>
            </div>

            <div class="hs-explore-grid">
                <article class="hs-explore-card reveal" data-tilt-card>
                    <h3>Desktop</h3>
                    <p>Multi-column poster grid for quick comparison and efficient browsing.</p>
                </article>

                <article class="hs-explore-card reveal" data-tilt-card>
                    <h3>Tablet</h3>
                    <p>Flexible card layout that keeps caption badges visible and readable.</p>
                </article>

                <article class="hs-explore-card reveal" data-tilt-card>
                    <h3>Mobile</h3>
                    <p>Single-column stacked cards for easy scrolling, tapping and reading on smaller screens.</p>
                </article>
            </div>
        </div>
    </section>

    <section id="next-step" class="section hs-next-step-section" aria-labelledby="next-step-heading">
        <div class="container">
            <div class="hs-next-step-card">
                <div class="hs-next-step-copy reveal">
                    <p class="eyebrow">Next step</p>
                    <h2 id="next-step-heading">Go deeper with individual movie pages</h2>
                    <p class="section-text">
                        Each movie card links to an accessible single page where users can view more details about that title,
                        including screening context, caption information and next actions.
                    </p>
                </div>

                <div class="hs-next-step-actions reveal">
                    <a class="button button-primary" href="#featured">Browse movies</a>
                    <a class="button button-secondary" href="<?= h($liteUrl) ?>" target="_blank" rel="noopener">
                        Visit original site
                    </a>
                </div>
            </div>
        </div>
    </section>

    <section class="section hs-contact-cta-section" aria-labelledby="contact-cta-heading">
        <div class="container">
            <div class="hs-contact-cta-card reveal">
                <div class="hs-contact-cta-copy">
                    <p class="eyebrow">Contact us</p>
                    <h2 id="contact-cta-heading">Need help or want to share feedback?</h2>
                    <p class="section-text">
                        Visit the dedicated Contact page to get in touch, ask questions, or share feedback about accessible screenings.
                    </p>
                </div>

                <div class="hs-contact-cta-actions reveal">
                    <?= $this->Html->link(
                        'Go to contact page',
                        ['controller' => 'Contact', 'action' => 'index'],
                        ['class' => 'button button-primary']
                    ) ?>
                </div>
            </div>
        </div>
    </section>
</main>
