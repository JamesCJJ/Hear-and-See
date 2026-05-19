<?php
/**
 * @var \App\View\AppView $this
 * @var array $authUser
 * @var array<string, int> $adminStats
 * @var array<int, \App\Model\Entity\User> $recentMembers
 * @var array<int, \App\Model\Entity\MovieSession> $recentSessions
 * @var array<int, \App\Model\Entity\Movie> $recentMovies
 * @var array<int, \App\Model\Entity\CinemaSource> $cinemaPartners
 * @var array<int, array<string, string>> $activityFeed
 */

$this->assign('title', 'Admin Dashboard - Hear and See');
$this->append('css', $this->Html->css('dashboard'));
$this->append('css', $this->Html->css('admin-dashboard'));
$this->append('css', $this->Html->css('admin'));

$firstName = explode(' ', trim((string)($authUser['name'] ?? '')))[0] ?: 'Admin';
$memberSince = '';

if (!empty($authUser['created'])) {
    $created = $authUser['created'] instanceof \Cake\I18n\FrozenTime
        ? $authUser['created']
        : new \Cake\I18n\FrozenTime($authUser['created']);
    $memberSince = $created->format('F Y');
}
?>

<div class="admin-page">
    <div class="db-page adb-page">

        <aside class="db-sidebar" id="db-sidebar" aria-label="Admin dashboard navigation">
            <a href="<?= $this->Url->build(['controller' => 'Pages', 'action' => 'home']) ?>" class="db-brand" aria-label="Hear and See home">
                <?= $this->Html->image('hearandsee_logo.png', ['alt' => 'Hear and See logo', 'class' => 'db-brand-logo']) ?>
                <div class="db-brand-text">
                    <span class="db-brand-name">HEAR AND SEE</span>
                    <span class="db-brand-tag">Admin Control</span>
                </div>
            </a>

            <nav class="db-nav" aria-label="Admin navigation">
                <a href="#overview" class="db-nav-item is-active" data-db-nav="overview">
                    <span class="db-nav-icon" aria-hidden="true">◈</span>
                    Overview
                </a>
                <a href="#sessions" class="db-nav-item" data-db-nav="sessions">
                    <span class="db-nav-icon" aria-hidden="true">▣</span>
                    Sessions
                </a>
                <a href="#movies" class="db-nav-item" data-db-nav="movies">
                    <span class="db-nav-icon" aria-hidden="true">◎</span>
                    Movies
                </a>
                <a href="#partners" class="db-nav-item" data-db-nav="partners">
                    <span class="db-nav-icon" aria-hidden="true">✦</span>
                    Cinema sources
                </a>
                <a href="#members" class="db-nav-item" data-db-nav="members">
                    <span class="db-nav-icon" aria-hidden="true">☻</span>
                    Members
                </a>
                <a href="#settings" class="db-nav-item" data-db-nav="settings">
                    <span class="db-nav-icon" aria-hidden="true">⚙</span>
                    Settings
                </a>
            </nav>

            <div class="db-sidebar-footer">
                <div class="db-user-chip">
                    <div class="db-user-avatar" aria-hidden="true"><?= h(mb_strtoupper(mb_substr($firstName, 0, 1))) ?></div>
                    <div class="db-user-meta">
                        <span class="db-user-name"><?= h($authUser['name'] ?? 'Admin') ?></span>
                        <span class="db-user-email"><?= h($authUser['email'] ?? '') ?></span>
                    </div>
                </div>
                <span class="adb-role-pill">Administrator</span>
                <?= $this->Html->link('Sign out', ['action' => 'logout'], ['class' => 'db-logout']) ?>
            </div>
        </aside>

        <main id="main-content" class="db-main">
            <header class="db-topbar">
                <button class="db-sidebar-toggle" type="button" aria-expanded="false" aria-controls="db-sidebar" aria-label="Open navigation">
                    <span></span><span></span><span></span>
                </button>
                <span class="db-topbar-title">Admin Dashboard</span>
                <?= $this->Html->link('Site Home', ['controller' => 'Pages', 'action' => 'home'], ['class' => 'db-topbar-back']) ?>
            </header>

            <section id="overview" class="db-section is-active" data-db-section="overview">
                <div class="admin-shell">
                    <header class="admin-header">
                        <div class="admin-header__content">
                            <p class="admin-eyebrow">Control centre</p>
                            <h1 class="admin-title">Welcome back, <?= h($firstName) ?>.</h1>
                            <p class="admin-subtitle">
                                This dashboard shows only real database information for users, movies, sessions, and cinema sources.
                            </p>
                        </div>

                        <div class="admin-header__actions">
                            <?= $this->Html->link('CMS Content', ['controller' => 'Admin', 'action' => 'content'], ['class' => 'admin-btn admin-btn--secondary']) ?>
                            <?= $this->Html->link('Manage Sessions', ['controller' => 'Admin', 'action' => 'sessions'], ['class' => 'admin-btn admin-btn--primary']) ?>
                        </div>
                    </header>

                    <div class="admin-grid admin-grid--stats">
                        <article class="admin-card admin-kpi">
                            <span class="admin-kpi__label">Total users</span>
                            <strong class="admin-kpi__value"><?= h((string)($adminStats['totalUsers'] ?? 0)) ?></strong>
                            <span class="admin-kpi__meta">From users table</span>
                        </article>

                        <article class="admin-card admin-kpi">
                            <span class="admin-kpi__label">Total admins</span>
                            <strong class="admin-kpi__value"><?= h((string)($adminStats['totalAdmins'] ?? 0)) ?></strong>
                            <span class="admin-kpi__meta">role = admin</span>
                        </article>

                        <article class="admin-card admin-kpi">
                            <span class="admin-kpi__label">Total movies</span>
                            <strong class="admin-kpi__value"><?= h((string)($adminStats['totalMovies'] ?? 0)) ?></strong>
                            <span class="admin-kpi__meta">From movies table</span>
                        </article>

                        <article class="admin-card admin-kpi">
                            <span class="admin-kpi__label">Total sessions</span>
                            <strong class="admin-kpi__value"><?= h((string)($adminStats['totalSessions'] ?? 0)) ?></strong>
                            <span class="admin-kpi__meta">From movie_sessions table</span>
                        </article>
                    </div>

                    <div class="admin-grid admin-grid--two">
                        <article class="admin-card admin-card--soft">
                            <div class="admin-card__head">
                                <div>
                                    <h2 class="admin-card__title">Database snapshot</h2>
                                    <p class="admin-card__desc">Live values only.</p>
                                </div>
                            </div>

                            <div class="admin-stat-row">
                                <div class="admin-stat-line">
                                    <span class="admin-stat-line__label">Movies with posters</span>
                                    <span class="admin-stat-line__value"><?= h((string)($adminStats['moviesWithPosters'] ?? 0)) ?></span>
                                </div>
                                <div class="admin-stat-line">
                                    <span class="admin-stat-line__label">Upcoming sessions</span>
                                    <span class="admin-stat-line__value"><?= h((string)($adminStats['upcomingSessions'] ?? 0)) ?></span>
                                </div>
                                <div class="admin-stat-line">
                                    <span class="admin-stat-line__label">Open caption sessions</span>
                                    <span class="admin-stat-line__value"><?= h((string)($adminStats['openCaptionSessions'] ?? 0)) ?></span>
                                </div>
                                <div class="admin-stat-line">
                                    <span class="admin-stat-line__label">Subtitle sessions</span>
                                    <span class="admin-stat-line__value"><?= h((string)($adminStats['subtitleSessions'] ?? 0)) ?></span>
                                </div>
                                <div class="admin-stat-line">
                                    <span class="admin-stat-line__label">Active cinema sources</span>
                                    <span class="admin-stat-line__value"><?= h((string)($adminStats['activeCinemaSources'] ?? 0)) ?></span>
                                </div>
                            </div>
                        </article>

                        <article class="admin-card">
                            <div class="admin-card__head">
                                <div>
                                    <h2 class="admin-card__title">Recent activity</h2>
                                    <p class="admin-card__desc">Based on recent records only.</p>
                                </div>
                            </div>

                            <div class="admin-list">
                                <?php if (!empty($activityFeed)) : ?>
                                    <?php foreach ($activityFeed as $item) : ?>
                                        <div class="admin-list__item">
                                            <div class="admin-list__main">
                                                <p class="admin-list__title"><?= h($item['title'] ?? '') ?></p>
                                                <p class="admin-list__text"><?= h($item['description'] ?? '') ?></p>
                                            </div>
                                            <span class="admin-list__meta"><?= h($item['time'] ?? '') ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else : ?>
                                    <div class="admin-empty">No recent activity found.</div>
                                <?php endif; ?>
                            </div>
                        </article>
                    </div>
                </div>
            </section>

            <section id="sessions" class="db-section" data-db-section="sessions" hidden>
                <div class="admin-shell">
                    <div class="admin-card admin-card--table">
                        <div class="admin-card__head" style="padding: 22px 22px 0;">
                            <div>
                                <h2 class="admin-card__title">Recent sessions</h2>
                                <p class="admin-card__desc">Newest rows from movie_sessions.</p>
                            </div>
                            <?= $this->Html->link('Open Session Management', ['controller' => 'Admin', 'action' => 'sessions'], ['class' => 'admin-btn admin-btn--primary']) ?>
                        </div>

                        <div class="admin-table-wrap">
                            <table class="admin-table">
                                <thead>
                                <tr>
                                    <th>Movie</th>
                                    <th>Caption type</th>
                                    <th>Date</th>
                                    <th>Time</th>
                                    <th>Booking</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php if (!empty($recentSessions)) : ?>
                                    <?php foreach ($recentSessions as $session) : ?>
                                        <tr>
                                            <td>
                                                <strong><?= h($session->movie->title ?? 'Untitled movie') ?></strong>
                                            </td>
                                            <td><?= h($session->caption_type ?? '') ?></td>
                                            <td><?= h($session->session_date ?? '') ?></td>
                                            <td><?= h($session->session_time_display ?? '') ?></td>
                                            <td>
                                                <?php if (!empty($session->booking_url)) : ?>
                                                    <a href="<?= h($session->booking_url) ?>" target="_blank" rel="noopener noreferrer" class="admin-btn admin-btn--ghost">Open</a>
                                                <?php else : ?>
                                                    <span class="admin-table__subtext">No link</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else : ?>
                                    <tr>
                                        <td colspan="5" class="admin-empty">No sessions found.</td>
                                    </tr>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>

            <section id="movies" class="db-section" data-db-section="movies" hidden>
                <div class="admin-shell">
                    <div class="admin-card admin-card--table">
                        <div class="admin-card__head" style="padding: 22px 22px 0;">
                            <div>
                                <h2 class="admin-card__title">Recent movies</h2>
                                <p class="admin-card__desc">Newest rows from movies.</p>
                            </div>
                        </div>

                        <div class="admin-table-wrap">
                            <table class="admin-table">
                                <thead>
                                <tr>
                                    <th>Title</th>
                                    <th>Release date</th>
                                    <th>Source chain</th>
                                    <th>Poster</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php if (!empty($recentMovies)) : ?>
                                    <?php foreach ($recentMovies as $movie) : ?>
                                        <tr>
                                            <td><strong><?= h($movie->title ?? 'Untitled') ?></strong></td>
                                            <td><?= h($movie->release_date ?? '') ?></td>
                                            <td><?= h($movie->source_chain ?? '') ?></td>
                                            <td><?= !empty($movie->poster_url) ? 'Yes' : 'No' ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else : ?>
                                    <tr>
                                        <td colspan="4" class="admin-empty">No movies found.</td>
                                    </tr>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>

            <section id="partners" class="db-section" data-db-section="partners" hidden>
                <div class="admin-shell">
                    <div class="admin-card admin-card--table">
                        <div class="admin-card__head" style="padding: 22px 22px 0;">
                            <div>
                                <h2 class="admin-card__title">Cinema sources</h2>
                                <p class="admin-card__desc">Live data from cinema_sources.</p>
                            </div>
                        </div>

                        <div class="admin-table-wrap">
                            <table class="admin-table">
                                <thead>
                                <tr>
                                    <th>Cinema name</th>
                                    <th>Code</th>
                                    <th>State</th>
                                    <th>Mode</th>
                                    <th>Active</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php if (!empty($cinemaPartners)) : ?>
                                    <?php foreach ($cinemaPartners as $partner) : ?>
                                        <tr>
                                            <td><strong><?= h($partner->cinema_name ?? '') ?></strong></td>
                                            <td><?= h($partner->cinema ?? '') ?></td>
                                            <td><?= h($partner->state_code ?? '') ?></td>
                                            <td><?= h($partner->source_mode ?? '') ?></td>
                                            <td><?= !empty($partner->is_active) ? 'Yes' : 'No' ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else : ?>
                                    <tr>
                                        <td colspan="5" class="admin-empty">No cinema sources found.</td>
                                    </tr>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>

            <section id="members" class="db-section" data-db-section="members" hidden>
                <div class="admin-shell">
                    <div class="admin-grid admin-grid--two">
                        <article class="admin-card">
                            <div class="admin-card__head">
                                <div>
                                    <h2 class="admin-card__title">Recent members</h2>
                                    <p class="admin-card__desc">Newest registrations from users.</p>
                                </div>
                            </div>

                            <div class="admin-list">
                                <?php if (!empty($recentMembers)) : ?>
                                    <?php foreach ($recentMembers as $member) : ?>
                                        <?php
                                        $name = trim((string)($member->name ?? 'New member'));
                                        $createdText = $member->created instanceof \Cake\I18n\FrozenTime
                                            ? $member->created->format('d M Y, g:i A')
                                            : '';
                                        ?>
                                        <div class="admin-list__item">
                                            <div class="admin-list__main">
                                                <p class="admin-list__title"><?= h($name) ?></p>
                                                <p class="admin-list__text"><?= h((string)($member->email ?? '')) ?></p>
                                            </div>
                                            <span class="admin-list__meta"><?= h($createdText) ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else : ?>
                                    <div class="admin-empty">No recent members found.</div>
                                <?php endif; ?>
                            </div>
                        </article>

                        <article class="admin-card">
                            <div class="admin-card__head">
                                <div>
                                    <h2 class="admin-card__title">Account summary</h2>
                                    <p class="admin-card__desc">Current admin account.</p>
                                </div>
                            </div>

                            <div class="admin-stat-row">
                                <div class="admin-stat-line">
                                    <span class="admin-stat-line__label">Display name</span>
                                    <span class="admin-stat-line__value"><?= h($authUser['name'] ?? '') ?></span>
                                </div>
                                <div class="admin-stat-line">
                                    <span class="admin-stat-line__label">Email</span>
                                    <span class="admin-stat-line__value"><?= h($authUser['email'] ?? '') ?></span>
                                </div>
                                <?php if ($memberSince !== '') : ?>
                                    <div class="admin-stat-line">
                                        <span class="admin-stat-line__label">Member since</span>
                                        <span class="admin-stat-line__value"><?= h($memberSince) ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </article>
                    </div>
                </div>
            </section>

            <section id="settings" class="db-section" data-db-section="settings" hidden>
                <div class="admin-shell">
                    <div class="admin-grid admin-grid--two">
                        <article class="admin-card">
                            <div class="admin-card__head">
                                <div>
                                    <h2 class="admin-card__title">Management tools</h2>
                                    <p class="admin-card__desc">Open admin tools for live content and sessions.</p>
                                </div>
                            </div>

                            <div class="admin-actions">
                                <?= $this->Html->link('Open CMS Content', ['controller' => 'Admin', 'action' => 'content'], ['class' => 'admin-btn admin-btn--secondary']) ?>
                                <?= $this->Html->link('Open Session Management', ['controller' => 'Admin', 'action' => 'sessions'], ['class' => 'admin-btn admin-btn--primary']) ?>
                            </div>
                        </article>

                        <article class="admin-card">
                            <div class="admin-card__head">
                                <div>
                                    <h2 class="admin-card__title">Sign out</h2>
                                    <p class="admin-card__desc">End this admin session on the current device.</p>
                                </div>
                            </div>

                            <?= $this->Html->link('Sign out', ['action' => 'logout'], ['class' => 'admin-btn admin-btn--danger']) ?>
                        </article>
                    </div>
                </div>
            </section>
        </main>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var navItems = document.querySelectorAll('[data-db-nav]');
        var sections = document.querySelectorAll('[data-db-section]');
        var sidebar = document.getElementById('db-sidebar');
        var sidebarToggle = document.querySelector('.db-sidebar-toggle');

        function showSection(name) {
            navItems.forEach(function (el) {
                el.classList.toggle('is-active', el.dataset.dbNav === name);
            });

            sections.forEach(function (el) {
                var active = el.dataset.dbSection === name;
                el.classList.toggle('is-active', active);
                el.hidden = !active;
            });

            window.scrollTo(0, 0);
        }

        navItems.forEach(function (el) {
            el.addEventListener('click', function (e) {
                e.preventDefault();
                showSection(el.dataset.dbNav);
                if (sidebar && sidebar.classList.contains('is-open')) {
                    sidebar.classList.remove('is-open');
                }
            });
        });

        if (sidebarToggle) {
            sidebarToggle.addEventListener('click', function () {
                var open = sidebar.classList.toggle('is-open');
                sidebarToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
        }

        var hash = window.location.hash.replace('#', '');
        if (hash && document.getElementById(hash)) {
            showSection(hash);
        }
    });
</script>
