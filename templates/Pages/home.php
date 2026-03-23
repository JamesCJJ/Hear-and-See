<?php
/**
 * @var \App\View\AppView $this
 */

$authUser = $this->request->getSession()->read('Auth.user');

$this->assign('title', 'Hear and See | Has Captions');
$this->assign(
    'metaDescription',
    'A softer, more accessible Hear and See homepage concept that explains open captions and English subtitles while feeling more polished and mobile-friendly.'
);
?>

<header class="site-header">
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

        <nav class="site-nav" aria-label="Primary navigation">
            <div class="site-nav-primary">
                <a href="#featured">Featured</a>
                <a href="#caption-types">Caption types</a>
                <a href="#why-it-matters">Why it matters</a>
                <a href="#explore">Explore</a>
                <a href="#next-step">Next step</a>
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

        <div class="header-actions">
            <a class="button button-secondary button-header" href="https://hearandsee.com.au/" target="_blank" rel="noopener">
                Current site
            </a>
            <a class="button button-primary button-header" href="#featured">
                Start browsing
            </a>
        </div>
    </div>
</header>

<main id="main-content">
    <section class="hero-section" id="top">
        <div class="hero-blur hero-blur-a"></div>
        <div class="hero-blur hero-blur-b"></div>

        <div class="container hero-frame">
            <div class="swiper hero-swiper heroSwiper">
                <div class="swiper-wrapper">
                    <article class="swiper-slide hero-slide hero-slide-one">
                        <div class="hero-overlay"></div>
                        <div class="hero-slide-inner">
                            <div class="hero-copy">
                                <p class="eyebrow">Accessible cinema, made easier</p>
                                <h1>Find captioned movie sessions in a clearer, calmer way.</h1>
                                <p class="hero-text">
                                    Hear and See can grow from a dense reference-style experience into a more welcoming movie homepage
                                    that still stays focused on open captions and English subtitles.
                                </p>

                                <div class="hero-actions">
                                    <a class="button button-primary button-large" href="#featured">Browse featured</a>
                                    <a class="button button-outline button-large" href="#caption-types">Learn caption types</a>
                                </div>
                            </div>

                            <aside class="hero-panel glass-panel">
                                <span class="panel-kicker">Homepage direction</span>
                                <h2>Gentler visuals, guided discovery, clearer next steps.</h2>
                                <p class="panel-copy">
                                    The aim is to feel more polished than a text-heavy listings page while staying easy to understand and navigate.
                                </p>
                            </aside>
                        </div>
                    </article>

                    <article class="swiper-slide hero-slide hero-slide-two">
                        <div class="hero-overlay"></div>
                        <div class="hero-slide-inner">
                            <div class="hero-copy">
                                <p class="eyebrow">Know what you are booking</p>
                                <h1>Open Captions or English Subtitles? Make the difference obvious.</h1>
                                <p class="hero-text">
                                    One of the homepage’s main jobs is education. New visitors should understand session types quickly,
                                    before they move into more detailed listings and booking links.
                                </p>

                                <div class="hero-actions">
                                    <a class="button button-primary button-large" href="#caption-types">See the difference</a>
                                    <a class="button button-outline button-large" href="#why-it-matters">Who it helps</a>
                                </div>
                            </div>

                            <aside class="hero-panel glass-panel">
                                <span class="panel-kicker">Why this helps</span>
                                <h2>Start by guiding, not overwhelming.</h2>
                                <p class="panel-copy">
                                    This gives first-time users, families and support workers a clearer entry point before the search becomes detailed.
                                </p>
                            </aside>
                        </div>
                    </article>

                    <article class="swiper-slide hero-slide hero-slide-three">
                        <div class="hero-overlay"></div>
                        <div class="hero-slide-inner">
                            <div class="hero-copy">
                                <p class="eyebrow">Inclusive by design</p>
                                <h1>Built for Deaf audiences, hard of hearing viewers, and anyone who prefers captions.</h1>
                                <p class="hero-text">
                                    The homepage can feel polished and modern without losing the accessibility-first purpose
                                    that makes Hear and See genuinely useful.
                                </p>

                                <div class="hero-actions">
                                    <a class="button button-primary button-large" href="#why-it-matters">Why it matters</a>
                                    <a class="button button-outline button-large" href="#next-step">Final CTA</a>
                                </div>
                            </div>

                            <aside class="hero-panel glass-panel">
                                <span class="panel-kicker">Brand tone</span>
                                <h2>Entertainment energy with accessible clarity.</h2>
                                <p class="panel-copy">
                                    Stronger presentation should still keep the site calm, readable and comfortable on both desktop and mobile.
                                </p>
                            </aside>
                        </div>
                    </article>
                </div>

                <div class="hero-controls" aria-label="Hero slide pagination">
                    <div class="swiper-pagination hero-pagination"></div>
                </div>
            </div>
        </div>

        <div class="container">
            <div class="hero-stats glass-panel reveal">
                <div class="hero-stat">
                    <span class="hero-stat-label">Format focus</span>
                    <strong>Open Captions + English Subtitles</strong>
                </div>
                <div class="hero-stat">
                    <span class="hero-stat-label">Design goal</span>
                    <strong>Closer to a cinema homepage, while staying clear</strong>
                </div>
                <div class="hero-stat">
                    <span class="hero-stat-label">Next stage</span>
                    <strong>Connect later to real listings and search</strong>
                </div>
            </div>
        </div>
    </section>

    <section class="section featured-section" id="featured">
        <div class="container">
            <div class="section-head reveal">
                <div>
                    <p class="eyebrow eyebrow-dark">Featured</p>
                    <h2>Featured accessible discovery cards</h2>
                    <p class="section-text">
                        This section introduces a softer browsing rhythm: visual cards, simple labels, and clearer handoff
                        into future listings and cinema search.
                    </p>
                </div>

                <a class="button button-secondary" href="https://hearandsee.com.au/" target="_blank" rel="noopener">
                    View current listings site
                </a>
            </div>

            <div class="swiper movie-swiper movieSwiper">
                <div class="swiper-wrapper">
                    <div class="swiper-slide">
                        <article class="movie-card reveal" data-tilt-card>
                            <div class="movie-poster poster-one">
                                <span class="movie-badge">Open Captions</span>
                            </div>
                            <div class="movie-card-body">
                                <p class="movie-meta">Featured journey</p>
                                <h3>Start with a visual session highlight</h3>
                                <p>
                                    A more visual homepage makes browsing feel less intimidating than a list-first experience.
                                </p>
                                <a class="text-link" href="#caption-types">Learn more</a>
                            </div>
                        </article>
                    </div>

                    <div class="swiper-slide">
                        <article class="movie-card reveal" data-tilt-card>
                            <div class="movie-poster poster-two">
                                <span class="movie-badge">English Subtitles</span>
                            </div>
                            <div class="movie-card-body">
                                <p class="movie-meta">Education + discovery</p>
                                <h3>Help users understand formats faster</h3>
                                <p>
                                    Clear card-based content supports quick learning before visitors move into real session listings.
                                </p>
                                <a class="text-link" href="#caption-types">Compare formats</a>
                            </div>
                        </article>
                    </div>

                    <div class="swiper-slide">
                        <article class="movie-card reveal" data-tilt-card>
                            <div class="movie-poster poster-three">
                                <span class="movie-badge">Inclusive design</span>
                            </div>
                            <div class="movie-card-body">
                                <p class="movie-meta">Accessibility first</p>
                                <h3>Show who the platform supports</h3>
                                <p>
                                    Better presentation should still keep accessibility needs central rather than secondary.
                                </p>
                                <a class="text-link" href="#why-it-matters">See audiences</a>
                            </div>
                        </article>
                    </div>

                    <div class="swiper-slide">
                        <article class="movie-card reveal" data-tilt-card>
                            <div class="movie-poster poster-four">
                                <span class="movie-badge">Browse by cinema</span>
                            </div>
                            <div class="movie-card-body">
                                <p class="movie-meta">Future flow</p>
                                <h3>Transition later into cinema and movie filters</h3>
                                <p>
                                    The homepage can lead naturally into future location, cinema and film-based search.
                                </p>
                                <a class="text-link" href="#explore">Explore paths</a>
                            </div>
                        </article>
                    </div>

                    <div class="swiper-slide">
                        <article class="movie-card reveal" data-tilt-card>
                            <div class="movie-poster poster-five">
                                <span class="movie-badge">Clean CTA</span>
                            </div>
                            <div class="movie-card-body">
                                <p class="movie-meta">Action design</p>
                                <h3>Make the next click more obvious</h3>
                                <p>
                                    Each section should gently guide visitors toward confident browsing and booking.
                                </p>
                                <a class="text-link" href="#next-step">Go to CTA</a>
                            </div>
                        </article>
                    </div>

                    <div class="swiper-slide">
                        <article class="movie-card reveal" data-tilt-card>
                            <div class="movie-poster poster-six">
                                <span class="movie-badge">Brand upgrade</span>
                            </div>
                            <div class="movie-card-body">
                                <p class="movie-meta">Look and feel</p>
                                <h3>More cinematic, less purely informational</h3>
                                <p>
                                    This is where the site starts feeling like a destination instead of only a reference page.
                                </p>
                                <a class="text-link" href="https://hearandsee.com.au/" target="_blank" rel="noopener">Current site</a>
                            </div>
                        </article>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section caption-section" id="caption-types">
        <div class="container caption-grid">
            <div class="section-copy reveal">
                <p class="eyebrow eyebrow-dark">Caption types</p>
                <h2>Keep the explanation simple, visible and easy to scan.</h2>
                <p class="section-text">
                    This section should do the educational work early so visitors know exactly what they are looking at
                    before they move into a more detailed listings experience.
                </p>

                <div class="caption-side-note glass-panel">
                    <strong>Why this matters</strong>
                    <p>
                        Good onboarding means people understand before they search. Clear structure is part of accessibility.
                    </p>
                </div>
            </div>

            <div class="caption-card-wrap">
                <article class="caption-card caption-card-dark reveal" data-tilt-card>
                    <div class="caption-icon">OC</div>
                    <h3>Open Captions</h3>
                    <p>
                        English-language films where dialogue, sound effects and speaker identification appear on screen for all viewers.
                    </p>
                </article>

                <article class="caption-card caption-card-light reveal" data-tilt-card>
                    <div class="caption-icon">ES</div>
                    <h3>English Subtitles</h3>
                    <p>
                        Foreign-language films where English translation appears on screen.
                    </p>
                </article>
            </div>
        </div>
    </section>

    <section class="section section-dark" id="why-it-matters">
        <div class="container why-grid">
            <div class="why-copy reveal">
                <p class="eyebrow eyebrow-light">Why it matters</p>
                <h2>Accessible cinema serves more audiences than many movie websites make visible.</h2>
                <p class="section-text section-text-light">
                    The design should celebrate the entertainment side of film-going while still keeping caption access
                    clear, calm and central.
                </p>
            </div>

            <div class="benefit-grid">
                <article class="benefit-card reveal">
                    <h3>Deaf and hard of hearing</h3>
                    <p>Make caption-first discovery clear and respectful from the first screen.</p>
                </article>

                <article class="benefit-card reveal">
                    <h3>Cochlear implant users</h3>
                    <p>Reduce uncertainty by making session type and next actions more explicit.</p>
                </article>

                <article class="benefit-card reveal">
                    <h3>Second-language viewers</h3>
                    <p>Support audiences who benefit from clear on-screen text for comprehension.</p>
                </article>

                <article class="benefit-card reveal">
                    <h3>Anyone who prefers captions</h3>
                    <p>Position captioned cinema as mainstream, discoverable and easy to browse.</p>
                </article>
            </div>
        </div>
    </section>

    <section class="section explore-section" id="explore">
        <div class="container">
            <div class="section-head reveal">
                <div>
                    <p class="eyebrow eyebrow-dark">Explore</p>
                    <h2>Give visitors different paths into the platform</h2>
                    <p class="section-text">
                        This section acts like a gentle “explore more” area, giving users more than one way to continue.
                    </p>
                </div>
            </div>

            <div class="path-grid">
                <article class="path-card reveal" data-tilt-card>
                    <span class="path-number">01</span>
                    <h3>Browse by film</h3>
                    <p>Best for people who already know what they want to watch.</p>
                </article>

                <article class="path-card reveal" data-tilt-card>
                    <span class="path-number">02</span>
                    <h3>Browse by cinema</h3>
                    <p>Useful for visitors who trust a preferred venue and want nearby options first.</p>
                </article>

                <article class="path-card reveal" data-tilt-card>
                    <span class="path-number">03</span>
                    <h3>Browse by caption type</h3>
                    <p>Ideal for onboarding and fast clarification before the search gets detailed.</p>
                </article>
            </div>
        </div>
    </section>

    <section class="section cta-section" id="next-step">
        <div class="container">
            <div class="cta-box reveal">
                <div class="cta-copy">
                    <p class="eyebrow eyebrow-light">Next step</p>
                    <h2>Turn the homepage into a calm front door, then connect it to real listings.</h2>
                    <p class="section-text section-text-light">
                        This build is still static by design. The visual system comes first; real session search, cinema data
                        and booking handoff can be connected afterwards.
                    </p>
                </div>

                <div class="cta-actions">
                    <a class="button button-gold" href="https://hearandsee.com.au/" target="_blank" rel="noopener">
                        View current Hear and See
                    </a>
                    <a class="button button-outline-light" href="#featured">
                        Back to featured
                    </a>
                </div>
            </div>
        </div>
    </section>

    <footer class="site-footer">
        <div class="container footer-inner">
            <p>Hear and See homepage concept for CakePHP</p>
            <a href="#top">Back to top</a>
        </div>
    </footer>
</main>
