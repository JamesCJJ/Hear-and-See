<?php
/**
 * @var \App\View\AppView $this
 */
$this->assign('title', 'Hear and See | Has Captions');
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
            <a href="#how-it-works">How it works</a>
            <a href="#caption-types">Caption types</a>
            <a href="#why-it-matters">Why it matters</a>
            <a href="#next-step">Next step</a>
        </nav>

        <div class="header-actions">
            <a class="button button-secondary" href="https://hearandsee.com.au/" target="_blank" rel="noopener">
                Current site
            </a>
            <a class="button button-primary" href="#get-started">
                Start here
            </a>
        </div>
    </div>
</header>

<main id="main-content">
    <section class="hero" id="top">
        <div class="container hero-grid">
            <div class="hero-copy">
                <p class="eyebrow">Australia’s caption-friendly cinema guide</p>
                <h1>Find open caption and subtitled movie sessions without the usual search overload.</h1>
                <p class="hero-text">
                    Hear and See brings together captioned screenings in one place so people who rely on captions — or simply prefer them — can find sessions faster, understand the options more clearly, and book with more confidence.
                </p>

                <div class="hero-actions" id="get-started">
                    <a class="button button-primary button-large" href="#how-it-works">See how it works</a>
                    <a class="button button-outline button-large" href="#caption-types">Learn caption types</a>
                </div>

                <ul class="hero-points" aria-label="Key benefits">
                    <li>One place to browse accessible sessions</li>
                    <li>Clear explanation of open captions and English subtitles</li>
                    <li>Designed for confidence, speed and accessibility</li>
                </ul>
            </div>

            <div class="hero-card">
                <div class="hero-card-top">
                    <span class="card-label">Quick onboarding</span>
                    <span class="card-badge">Full version concept</span>
                </div>

                <h2>Your first visit should feel simple.</h2>
                <p>
                    Instead of dropping visitors straight into a dense list, this homepage gives them a guided starting point:
                    what the platform does, what each caption type means, who it helps, and what to do next.
                </p>

                <div class="mini-flow">
                    <div class="mini-step">
                        <span>1</span>
                        <div>
                            <strong>Understand the platform</strong>
                            <p>See clearly what Hear and See is for before browsing sessions.</p>
                        </div>
                    </div>

                    <div class="mini-step">
                        <span>2</span>
                        <div>
                            <strong>Pick the right caption type</strong>
                            <p>Know whether you need open captions or English subtitles.</p>
                        </div>
                    </div>

                    <div class="mini-step">
                        <span>3</span>
                        <div>
                            <strong>Continue to listings confidently</strong>
                            <p>Then move to session pages and confirm details on cinema websites.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section" id="how-it-works">
        <div class="container">
            <div class="section-heading">
                <p class="eyebrow">How it works</p>
                <h2>A clearer first step for new visitors</h2>
                <p>
                    This onboarding homepage helps visitors understand the value of the platform before they start searching.
                    It is especially useful for first-time users, families, and people comparing different accessibility needs.
                </p>
            </div>

            <div class="card-grid three-up">
                <article class="info-card">
                    <div class="icon-circle">01</div>
                    <h3>Understand the purpose</h3>
                    <p>
                        Hear and See collects open caption and English-subtitled movie sessions into one easier starting point,
                        reducing the need to search multiple cinema websites.
                    </p>
                </article>

                <article class="info-card">
                    <div class="icon-circle">02</div>
                    <h3>Learn the formats</h3>
                    <p>
                        Visitors can quickly understand the difference between open captions and English subtitles,
                        helping them choose the right session sooner.
                    </p>
                </article>

                <article class="info-card">
                    <div class="icon-circle">03</div>
                    <h3>Move to booking</h3>
                    <p>
                        Once visitors understand the system, they can continue to listings and then confirm details
                        directly on the cinema website before purchasing tickets.
                    </p>
                </article>
            </div>
        </div>
    </section>

    <section class="section section-soft" id="caption-types">
        <div class="container">
            <div class="section-heading">
                <p class="eyebrow">Caption types</p>
                <h2>Which captions are you looking for?</h2>
                <p>
                    Keep this explanation prominent so visitors do not have to guess the meaning of each session type.
                </p>
            </div>

            <div class="card-grid two-up">
                <article class="feature-card feature-dark">
                    <h3>Open Captions</h3>
                    <p>
                        English-language films where dialogue, sound effects and speaker identification are shown on screen
                        as text for all viewers.
                    </p>
                </article>

                <article class="feature-card feature-soft">
                    <h3>English Subtitles</h3>
                    <p>
                        Foreign-language films where English translation is shown on screen.
                    </p>
                </article>
            </div>
        </div>
    </section>

    <section class="section" id="why-it-matters">
        <div class="container why-grid">
            <div>
                <div class="section-heading left-align">
                    <p class="eyebrow">Why it matters</p>
                    <h2>Accessible cinema helps more people than many websites acknowledge.</h2>
                    <p>
                        This homepage should feel welcoming and inclusive, while clearly showing that captions support
                        a wide range of audiences.
                    </p>
                </div>
            </div>

            <div class="audience-panel">
                <span>Deaf and hard of hearing audiences</span>
                <span>Cochlear implant users</span>
                <span>Auditory processing support</span>
                <span>Second-language viewers</span>
                <span>Neurodivergent families</span>
                <span>Anyone who prefers captions</span>
            </div>
        </div>
    </section>

    <section class="section section-soft">
        <div class="container">
            <div class="section-heading">
                <p class="eyebrow">Cinema coverage</p>
                <h2>Coverage can be highlighted without overwhelming the page</h2>
                <p>
                    A simple strip keeps trust signals visible while avoiding a table-heavy first impression.
                </p>
            </div>

            <div class="partner-strip" aria-label="Current and growing coverage">
                <div>HOYTS</div>
                <div>Village</div>
                <div>More cinemas as coverage expands</div>
            </div>
        </div>
    </section>

    <section class="section cta-section" id="next-step">
        <div class="container cta-box">
            <div>
                <p class="eyebrow">Next step</p>
                <h2>Ready to turn this into the new standalone onboarding homepage?</h2>
                <p>
                    This first version is intentionally static. After approval, the main buttons can be connected
                    to real listing pages, search flow, or future member onboarding features.
                </p>
            </div>

            <div class="cta-actions">
                <a class="button button-primary" href="https://hearandsee.com.au/" target="_blank" rel="noopener">
                    View current Hear and See
                </a>
                <a class="button button-outline" href="#caption-types">
                    Review caption types
                </a>
            </div>
        </div>
    </section>
</main>
