<?php
/**
 * @var \App\View\AppView $this
 */

$this->assign('title', 'Hear and See | Find captioned sessions faster');
$this->assign(
    'metaDescription',
    'Find open-captioned and subtitled movie sessions faster with live listings, cinema filters, and a more visual browsing experience.'
);

$liteUrl = 'https://hearandsee.com.au/';
$authUser = $this->request->getSession()->read('Auth.user');
$setAlertHref = $authUser
    ? '/dashboard#alerts'
    : $this->Url->build(['controller' => 'Users', 'action' => 'auth', '?' => ['mode' => 'login']]);
$setAlertTitle = $authUser
    ? 'Open alert preferences on your dashboard'
    : 'Log in to set up caption and session alerts';

$quickStats = $quickStats ?? [
    ['value' => '118', 'label' => 'sessions this week'],
    ['value' => '24', 'label' => 'titles now showing'],
    ['value' => '31', 'label' => 'cinemas tracked'],
    ['value' => '8', 'label' => 'new sessions today'],
];

$featuredMovies = $featuredMovies ?? [
    [
        'slug' => 'wicked',
        'title' => 'Wicked',
        'poster' => 'posters/wicked.png',
        'poster_alt' => 'Poster for Wicked showing the two lead characters against a dramatic fantasy backdrop.',
        'caption_types' => ['Open Captions'],
        'summary' => 'A visually rich musical fantasy with strong evening availability this week.',
        'cinema' => 'HOYTS Melbourne Central',
        'suburb' => 'Melbourne CBD',
        'next_session' => 'Tonight · 7:20 PM',
        'status' => 'Popular tonight',
    ],
    [
        'slug' => 'inside-out-2',
        'title' => 'Inside Out 2',
        'poster' => 'posters/inside-out-2.jpg',
        'poster_alt' => 'Poster for Inside Out 2 featuring colourful animated emotion characters.',
        'caption_types' => ['Open Captions'],
        'summary' => 'A family-friendly pick with daytime captioned sessions across multiple cinemas.',
        'cinema' => 'Village Southland',
        'suburb' => 'Cheltenham',
        'next_session' => 'Tomorrow · 1:40 PM',
        'status' => 'Family favourite',
    ],
    [
        'slug' => 'parasite',
        'title' => 'Parasite',
        'poster' => 'posters/parasite.png',
        'poster_alt' => 'Poster for Parasite showing the ensemble cast in a tense outdoor setting.',
        'caption_types' => ['Subtitles'],
        'summary' => 'A subtitled thriller with limited but high-demand boutique cinema sessions.',
        'cinema' => 'Lido Cinemas',
        'suburb' => 'Hawthorn',
        'next_session' => 'Fri · 8:45 PM',
        'status' => 'Limited release',
    ],
    [
        'slug' => 'spirited-away',
        'title' => 'Spirited Away',
        'poster' => 'posters/spirited-away.png',
        'poster_alt' => 'Poster for Spirited Away showing Chihiro in front of the illuminated bathhouse.',
        'caption_types' => ['Subtitles'],
        'summary' => 'A returning animated classic with strong after-work and weekend demand.',
        'cinema' => 'ACMI',
        'suburb' => 'Fed Square',
        'next_session' => 'Sat · 5:10 PM',
        'status' => 'Back on screen',
    ],
    [
        'slug' => 'dune-part-two',
        'title' => 'Dune: Part Two',
        'poster' => 'posters/dune-part-two.jpg',
        'poster_alt' => 'Poster for Dune Part Two showing the main characters in desert tones.',
        'caption_types' => ['Open Captions', 'Subtitles'],
        'summary' => 'Large-format blockbuster sessions with both caption formats in selected locations.',
        'cinema' => 'HOYTS Highpoint',
        'suburb' => 'Maribyrnong',
        'next_session' => 'Tonight · 8:10 PM',
        'status' => 'Most sessions',
    ],
    [
        'slug' => 'your-name',
        'title' => 'Your Name',
        'poster' => 'posters/your-name.png',
        'poster_alt' => 'Poster for Your Name featuring the two protagonists under a bright sky.',
        'caption_types' => ['Subtitles'],
        'summary' => 'A frequently requested subtitled romance with strong evening traffic.',
        'cinema' => 'Cinema Nova',
        'suburb' => 'Carlton',
        'next_session' => 'Sun · 6:30 PM',
        'status' => 'Trending',
    ],
];

$recentSessions = $recentSessions ?? [
    [
        'movie' => 'Wicked',
        'slug' => 'wicked',
        'poster' => 'posters/wicked.png',
        'poster_alt' => 'Poster for Wicked showing the two lead characters against a dramatic fantasy backdrop.',
        'date' => 'Today',
        'time' => '7:20 PM',
        'cinema' => 'HOYTS Melbourne Central',
        'suburb' => 'Melbourne CBD',
        'caption' => 'Open Captions',
    ],
    [
        'movie' => 'Dune: Part Two',
        'slug' => 'dune-part-two',
        'poster' => 'posters/dune-part-two.jpg',
        'poster_alt' => 'Poster for Dune Part Two showing the main characters in desert tones.',
        'date' => 'Today',
        'time' => '8:10 PM',
        'cinema' => 'HOYTS Highpoint',
        'suburb' => 'Maribyrnong',
        'caption' => 'Open Captions',
    ],
    [
        'movie' => 'Parasite',
        'slug' => 'parasite',
        'poster' => 'posters/parasite.png',
        'poster_alt' => 'Poster for Parasite showing the ensemble cast in a tense outdoor setting.',
        'date' => 'Friday',
        'time' => '8:45 PM',
        'cinema' => 'Lido Cinemas',
        'suburb' => 'Hawthorn',
        'caption' => 'Subtitles',
    ],
    [
        'movie' => 'Inside Out 2',
        'slug' => 'inside-out-2',
        'poster' => 'posters/inside-out-2.jpg',
        'poster_alt' => 'Poster for Inside Out 2 featuring colourful animated emotion characters.',
        'date' => 'Tomorrow',
        'time' => '1:40 PM',
        'cinema' => 'Village Southland',
        'suburb' => 'Cheltenham',
        'caption' => 'Open Captions',
    ],
    [
        'movie' => 'Spirited Away',
        'slug' => 'spirited-away',
        'poster' => 'posters/spirited-away.png',
        'poster_alt' => 'Poster for Spirited Away showing Chihiro in front of the illuminated bathhouse.',
        'date' => 'Saturday',
        'time' => '5:10 PM',
        'cinema' => 'ACMI',
        'suburb' => 'Fed Square',
        'caption' => 'Subtitles',
    ],
    [
        'movie' => 'Your Name',
        'slug' => 'your-name',
        'poster' => 'posters/your-name.png',
        'poster_alt' => 'Poster for Your Name featuring the two protagonists under a bright sky.',
        'date' => 'Sunday',
        'time' => '6:30 PM',
        'cinema' => 'Cinema Nova',
        'suburb' => 'Carlton',
        'caption' => 'Subtitles',
    ],
];

$cinemaGroups = [
    [
        'name' => 'HOYTS',
        'coverage' => '12 sites tracked',
        'note' => 'Best for high-volume releases and frequent open-caption sessions.',
        'tags' => ['Open Captions', 'Blockbusters', 'CBD + West'],
    ],
    [
        'name' => 'Village',
        'coverage' => '9 sites tracked',
        'note' => 'Strong family, animated and mainstream evening session coverage.',
        'tags' => ['Family picks', 'South-east', 'Weekend traffic'],
    ],
    [
        'name' => 'Palace / Boutique',
        'coverage' => '6 sites tracked',
        'note' => 'Good for international, festival and subtitled language films.',
        'tags' => ['Subtitles', 'Art-house', 'Limited runs'],
    ],
    [
        'name' => 'Independent venues',
        'coverage' => '4 venues tracked',
        'note' => 'Special events, seasonal re-releases and one-off accessible screenings.',
        'tags' => ['Events', 'Classics', 'One-off sessions'],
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
                        <a href="#now-showing" data-nav-link>Now showing</a>
                        <a href="#sessions" data-nav-link>Sessions</a>
                        <a href="#cinemas" data-nav-link>Cinemas</a>
                        <a href="#alerts" data-nav-link>Alerts</a>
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
                <a class="button button-primary button-header" href="#sessions">
                    Browse sessions
                </a>
                <?php if (!$authUser) : ?>
                    <?= $this->Html->link(
                        'Admin Login',
                        ['controller' => 'Users', 'action' => 'adminLogin'],
                        ['class' => 'button button-secondary button-header']
                    ) ?>
                    <?= $this->Html->link('Account', ['controller' => 'Users', 'action' => 'auth'], ['class' => 'header-account-link']) ?>
                <?php else : ?>
                    <?php if (($authUser['role'] ?? 'user') === 'admin') : ?>
                        <?= $this->Html->link(
                            'Admin Dashboard',
                            ['controller' => 'Users', 'action' => 'adminDashboard'],
                            ['class' => 'button button-secondary button-header']
                        ) ?>
                    <?php endif; ?>
                    <?= $this->Html->link('Account', ['controller' => 'Users', 'action' => 'dashboard'], ['class' => 'header-account-link']) ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="header-progress" aria-hidden="true">
            <span class="header-progress-bar"></span>
        </div>
    </header>

    <div class="nav-scrim" aria-hidden="true"></div>

    <section class="hs-hero hero-section section" id="top">
        <div class="hero-blur hero-blur-a" aria-hidden="true"></div>
        <div class="hero-blur hero-blur-b" aria-hidden="true"></div>
        <div class="hero-grid-overlay" aria-hidden="true"></div>
        <div class="hero-orbit hero-orbit-a" aria-hidden="true"></div>
        <div class="hero-orbit hero-orbit-b" aria-hidden="true"></div>

        <div class="container hs-hero-layout">
            <div class="hs-hero-copy reveal">
                <p class="eyebrow">Live platform</p>
                <h1>Find captioned movie sessions faster</h1>
                <p class="section-text hs-hero-subtext">
                    Search movies, cinemas and upcoming captioned sessions in a more visual, user-first experience built for
                    subtitle-dependent audiences.
                </p>

                <form class="hs-search-form" action="<?= $this->Url->build('/') ?>" method="get" role="search">
                    <div class="hs-search-grid">
                        <div class="hs-search-input-wrap hs-search-input-wrap--main">
                            <span class="hs-search-icon" aria-hidden="true">⌕</span>
                            <input
                                type="search"
                                name="q"
                                class="hs-search-input"
                                placeholder="Search movie title..."
                                aria-label="Search movie title"
                                value="<?= h($this->request->getQuery('q', '')) ?>"
                            >
                        </div>
                        
                        <div class="hs-search-select-wrap">
                            <select name="state" class="hs-search-select" aria-label="Filter by state">
                                <option value="">Any State</option>
                                <?php foreach ($states as $state): ?>
                                    <option value="<?= h($state) ?>" <?= $this->request->getQuery('state') === $state ? 'selected' : '' ?>><?= h($state) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="hs-search-select-wrap">
                            <select name="cinema" class="hs-search-select" aria-label="Filter by cinema">
                                <option value="">Any Cinema</option>
                                <?php foreach ($cinemasList as $id => $name): ?>
                                    <option value="<?= h($id) ?>" <?= (string)$this->request->getQuery('cinema') === (string)$id ? 'selected' : '' ?>><?= h($name) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="hs-search-select-wrap">
                            <select name="date" class="hs-search-select" aria-label="Filter by date">
                                <option value="">Any Date</option>
                                <?php foreach ($dateOptions as $val => $label): ?>
                                    <option value="<?= h($val) ?>" <?= $this->request->getQuery('date') === $val ? 'selected' : '' ?>><?= h($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="hs-search-select-wrap">
                            <select name="caption" class="hs-search-select" aria-label="Filter by caption type">
                                <option value="">Any Format</option>
                                <option value="open-captions" <?= $this->request->getQuery('caption') === 'open-captions' ? 'selected' : '' ?>>Open Captions</option>
                                <option value="subtitles" <?= $this->request->getQuery('caption') === 'subtitles' ? 'selected' : '' ?>>Subtitles</option>
                            </select>
                        </div>

                        <button type="submit" class="button button-primary hs-search-submit">Search</button>
                    </div>
                </form>

                <div class="hs-filter-chip-row" aria-label="Quick filters">
                    <?php if ($this->request->getQuery('q') || $this->request->getQuery('caption') || $this->request->getQuery('date') || $this->request->getQuery('state') || $this->request->getQuery('cinema')): ?>
                        <a class="hs-filter-chip hs-filter-chip--clear" href="<?= $this->Url->build('/') ?>">Clear Filters</a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="hs-hero-media hero-panel reveal" aria-label="Featured activity">
                <div class="hs-highlight-card">
                    <div class="hs-highlight-top">
                        <span class="hs-highlight-pill">Tonight in Melbourne</span>
                        <span class="hs-highlight-status">Live</span>
                    </div>

                    <h2>Fast access to the next available captioned sessions</h2>
                    <p>
                        Jump straight to what is screening now, what was recently added, and which cinemas have the strongest
                        accessible coverage this week.
                    </p>

                    <div class="hs-highlight-actions">
                        <a class="button button-primary" href="#sessions">View latest sessions</a>
                        <a class="button button-secondary" href="#now-showing">Explore movies</a>
                    </div>
                </div>

                <div class="hero-stats hs-live-strip reveal" aria-label="Platform summary">
                    <?php foreach ($quickStats as $stat): ?>
                        <article class="hs-stat-card">
                            <strong><?= h($stat['value']) ?></strong>
                            <span><?= h($stat['label']) ?></span>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>

    <section id="now-showing" class="section hs-content-section" aria-labelledby="now-showing-heading">
        <div class="container">
            <div class="section-heading reveal">
                <p class="eyebrow">Now showing</p>
                <h2 id="now-showing-heading">Browse popular captioned titles</h2>
                <p class="section-text">
                    Discover what is available now, compare caption formats quickly, and jump into session details without
                    scanning long text-heavy listings.
                </p>
            </div>

            <div class="hs-movie-grid" aria-label="Now showing titles">
                <?php
                $saveRedirect = $this->request->getRequestTarget() ?: '/';
                foreach ($featuredMovies as $movie) :
                    $movieUrl = $this->Url->build('/movies/' . $movie['slug']);
                    ?>
                    <article class="movie-grid-card movie-card reveal" data-tilt-card">
                        <a
                            class="movie-card-link movie-card-link--poster"
                            href="<?= h($movieUrl) ?>"
                            aria-label="View poster and details for <?= h($movie['title']) ?>"
                        >
                            <div class="movie-poster-wrap">
                                <?= $this->Html->image($movie['poster'], [
                                    'alt' => $movie['poster_alt'],
                                    'class' => 'movie-poster-image',
                                    'loading' => 'lazy',
                                ]) ?>

                                <div class="hs-movie-status-badge">
                                    <?= h($movie['status']) ?>
                                </div>
                            </div>
                        </a>

                        <div class="movie-card-content">
                            <div class="hs-movie-head">
                                <h3 class="movie-title">
                                    <a href="<?= h($movieUrl) ?>"><?= h($movie['title']) ?></a>
                                </h3>
                                <?php if ($authUser) : ?>
                                    <?= $this->Form->create(null, [
                                        'url' => '/dashboard/save-movie',
                                        'class' => 'hs-save-movie-form',
                                    ]) ?>
                                    <?= $this->Form->hidden('slug', ['value' => $movie['slug']]) ?>
                                    <?= $this->Form->hidden('redirect', ['value' => $saveRedirect]) ?>
                                    <?= $this->Form->button('Save', [
                                        'class' => 'hs-save-chip hs-save-chip--button',
                                        'type' => 'submit',
                                        'escapeTitle' => false,
                                    ]) ?>
                                    <?= $this->Form->end() ?>
                                <?php else : ?>
                                    <a
                                        class="hs-save-chip hs-save-chip--link"
                                        href="<?= $this->Url->build(['controller' => 'Users', 'action' => 'auth', '?' => ['mode' => 'login']]) ?>"
                                    >Save</a>
                                <?php endif; ?>
                            </div>

                            <a class="movie-card-link movie-card-link--details" href="<?= h($movieUrl) ?>">
                                <div class="movie-badges" aria-label="Caption types">
                                    <?php foreach ($movie['caption_types'] as $type) : ?>
                                        <span class="caption-badge"><?= h($type) ?></span>
                                    <?php endforeach; ?>
                                </div>

                                <p class="movie-summary"><?= h($movie['summary']) ?></p>

                                <div class="hs-movie-meta">
                                    <span><?= h($movie['cinema']) ?></span>
                                    <span><?= h($movie['suburb']) ?></span>
                                    <span><?= h($movie['next_session']) ?></span>
                                </div>

                                <span class="movie-details-link">View sessions</span>
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section id="sessions" class="section hs-content-section hs-sessions-section" aria-labelledby="sessions-heading">
        <div class="container">
            <div class="section-heading reveal">
                <p class="eyebrow">Recently added</p>
                <h2 id="sessions-heading">Latest captioned sessions</h2>
                <p class="section-text">
                    A live-looking feed of recently surfaced sessions helps the homepage feel active, current and worth
                    revisiting throughout the week.
                </p>
            </div>

            <div class="hs-session-grid" aria-label="Recently added sessions">
                <?php foreach ($recentSessions as $session): ?>
                    <article class="hs-session-card reveal" data-tilt-card>
                        <div class="hs-session-poster-wrap">
                            <?= $this->Html->image($session['poster'], [
                                'alt' => $session['poster_alt'],
                                'class' => 'hs-session-poster-image',
                                'loading' => 'lazy',
                            ]) ?>
                        </div>

                        <div class="hs-session-card-body">
                            <div class="hs-session-top">
                                <span class="hs-session-date"><?= h($session['date']) ?></span>
                                <span class="caption-badge"><?= h($session['caption']) ?></span>
                            </div>

                            <h3><?= h($session['movie']) ?></h3>

                            <div class="hs-session-meta">
                                <span><?= h($session['time']) ?></span>
                                <span><?= h($session['cinema']) ?></span>
                                <span><?= h($session['suburb']) ?></span>
                            </div>

                            <div class="hs-session-actions">
                                <a class="button button-secondary hs-session-button" href="<?= $this->Url->build('/movies/' . $session['slug']) ?>">
                                    View details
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
        </div>
    </section>

    <section class="section hs-format-section" aria-labelledby="format-heading">
        <div class="container">
            <div class="section-heading reveal">
                <p class="eyebrow">Browse faster</p>
                <h2 id="format-heading">Choose a caption format and dive straight in</h2>
                <p class="section-text">
                    Keep educational content short and make the format cards act like real product entry points.
                </p>
            </div>

            <div class="hs-format-grid">
                <a class="hs-format-card reveal" href="<?= $this->Url->build('/movies?caption=open-captions') ?>" data-tilt-card>
                    <span class="hs-format-icon" aria-hidden="true">OC</span>
                    <h3>Open Captions</h3>
                    <p>Sessions where captions appear on screen for everyone in the cinema.</p>
                    <span class="hs-format-link">Browse open-caption sessions</span>
                </a>

                <a class="hs-format-card reveal" href="<?= $this->Url->build('/movies?caption=subtitles') ?>" data-tilt-card>
                    <span class="hs-format-icon" aria-hidden="true">SUB</span>
                    <h3>Subtitles</h3>
                    <p>Great for international releases and language films with readable dialogue on screen.</p>
                    <span class="hs-format-link">Browse subtitled movies</span>
                </a>
            </div>
        </div>
    </section>

    <section id="cinemas" class="section hs-content-section hs-cinema-section" aria-labelledby="cinemas-heading">
        <div class="container">
            <div class="section-heading reveal">
                <p class="eyebrow">Cinemas</p>
                <h2 id="cinemas-heading">Browse by cinema network</h2>
                <p class="section-text">
                    Many users start with a cinema or suburb rather than a movie title. This section makes the homepage feel
                    closer to a real service platform.
                </p>
            </div>

            <div class="hs-cinema-grid">
                <?php foreach ($cinemaGroups as $cinema): ?>
                    <article class="hs-cinema-card reveal" data-tilt-card>
                        <div class="hs-cinema-top">
                            <h3><?= h($cinema['name']) ?></h3>
                            <span class="hs-cinema-count"><?= h($cinema['coverage']) ?></span>
                        </div>

                        <p><?= h($cinema['note']) ?></p>

                        <div class="hs-cinema-tags">
                            <?php foreach ($cinema['tags'] as $tag): ?>
                                <span><?= h($tag) ?></span>
                            <?php endforeach; ?>
                        </div>

                        <a class="hs-cinema-link" href="#sessions">View matching sessions</a>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section id="alerts" class="section hs-alerts-section" aria-labelledby="alerts-heading">
        <div class="container">
            <div class="hs-alerts-card reveal">
                <div class="hs-alerts-copy">
                    <p class="eyebrow">Alerts and saved items</p>
                    <h2 id="alerts-heading">
                        <?= $authUser ? 'Keep track of the titles and cinemas you care about' : 'Create an account to save titles and get alerts' ?>
                    </h2>
                    <p class="section-text">
                        <?= $authUser
                            ? 'Your account area can become the place to manage saved movies, preferred caption formats and alerts for new sessions near you.'
                            : 'A real operating product should help users come back. Alerts, saved titles and preferred locations make the platform useful beyond a single visit.' ?>
                    </p>
                </div>

                <div class="hs-alerts-actions">
                    <?php if ($authUser) : ?>
                        <?= $this->Html->link('Open account dashboard', ['controller' => 'Users', 'action' => 'dashboard'], ['class' => 'button button-primary']) ?>
                    <?php else : ?>
                        <?= $this->Html->link('Create an account', ['controller' => 'Users', 'action' => 'auth'], ['class' => 'button button-primary']) ?>
                    <?php endif; ?>

                    <a class="button button-secondary" href="#sessions">Browse latest sessions</a>
                </div>
            </div>
        </div>
    </section>

    <section class="section hs-contact-cta-section" aria-labelledby="contact-cta-heading">
        <div class="container">
            <div class="hs-contact-cta-card reveal">
                <div class="hs-contact-cta-copy">
                    <p class="eyebrow">Need help?</p>
                    <h2 id="contact-cta-heading">Missing a session or want to send feedback?</h2>
                    <p class="section-text">
                        Keep the dedicated Contact page as the support entry point, while the homepage stays focused on live
                        browsing, discovery and user tasks.
                    </p>
                </div>

                <div class="hs-contact-cta-actions">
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
