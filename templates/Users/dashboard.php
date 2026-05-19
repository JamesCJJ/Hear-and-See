<?php
/**
 * @var \App\View\AppView $this
 * @var array $authUser
 * @var array $upcomingSessions
 * @var array $savedMovies
 * @var array $favouriteCinemas
 * @var array<string, bool> $alertPreferences
 * @var array<string, mixed> $userPreferences
 * @var int $activeAlertCount
 */

$this->assign('title', 'My Account - Hear and See');
$this->append('css', $this->Html->css('dashboard'));

$firstName = explode(' ', trim((string)($authUser['name'] ?? '')))[0] ?: 'there';
$memberSince = '';
if (!empty($authUser['created'])) {
    $created = $authUser['created'] instanceof \Cake\I18n\FrozenTime
        ? $authUser['created']
        : new \Cake\I18n\FrozenTime($authUser['created']);
    $memberSince = $created->format('F Y');
}

$favouriteCinemas = $favouriteCinemas ?? [];
$userPreferences = $userPreferences ?? ['view_preference' => 'full', 'high_contrast' => false];
$currentViewPreference = (($userPreferences['view_preference'] ?? 'full') === 'lite') ? 'Lite' : 'Full';
$currentContrastPreference = !empty($userPreferences['high_contrast']) ? 'High contrast' : 'Standard contrast';
?>

<div class="db-page">

    <!-- ── Sidebar ── -->
    <aside class="db-sidebar" id="db-sidebar" aria-label="Dashboard navigation">
        <a href="<?= $this->Url->build(['controller' => 'Pages', 'action' => 'home']) ?>" class="db-brand" aria-label="Hear and See home">
            <?= $this->Html->image('hearandsee_logo.png', ['alt' => 'Hear and See logo', 'class' => 'db-brand-logo']) ?>
            <div class="db-brand-text">
                <span class="db-brand-name">HEAR AND SEE</span>
                <span class="db-brand-tag">Has Captions</span>
            </div>
        </a>

        <nav class="db-nav" aria-label="Account navigation">
            <a href="#overview" class="db-nav-item is-active" data-db-nav="overview">
                <span class="db-nav-icon" aria-hidden="true">◈</span>
                Overview
            </a>
            <a href="#saved" class="db-nav-item" data-db-nav="saved">
                <span class="db-nav-icon" aria-hidden="true">♥</span>
                Saved movies
            </a>
            <a href="#cinemas" class="db-nav-item" data-db-nav="cinemas">
                <span class="db-nav-icon" aria-hidden="true">★</span>
                Favourite cinemas
            </a>
            <a href="#sessions" class="db-nav-item" data-db-nav="sessions">
                <span class="db-nav-icon" aria-hidden="true">◷</span>
                Upcoming sessions
            </a>
            <a href="#alerts" class="db-nav-item" data-db-nav="alerts">
                <span class="db-nav-icon" aria-hidden="true">◎</span>
                Alerts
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
                    <span class="db-user-name"><?= h($authUser['name'] ?? 'Account') ?></span>
                    <span class="db-user-email"><?= h($authUser['email'] ?? '') ?></span>
                </div>
            </div>
            <?= $this->Html->link('Sign out', ['action' => 'logout'], ['class' => 'db-logout']) ?>
        </div>
    </aside>

    <!-- ── Main ── -->
    <main id="main-content" class="db-main">

        <!-- Mobile topbar -->
        <header class="db-topbar">
            <button class="db-sidebar-toggle" type="button" aria-expanded="false" aria-controls="db-sidebar" aria-label="Open navigation">
                <span></span><span></span><span></span>
            </button>
            <span class="db-topbar-title">My Account</span>
            <?= $this->Html->link('Home', ['controller' => 'Pages', 'action' => 'home'], ['class' => 'db-topbar-back']) ?>
            <?= $this->Html->link('Sign out', ['action' => 'logout'], ['class' => 'db-topbar-logout']) ?>
        </header>

        <?= $this->Flash->render() ?>

        <!-- ── Overview ── -->
        <section id="overview" class="db-section is-active" data-db-section="overview">

            <div class="db-welcome">
                <div>
                    <p class="db-eyebrow">Dashboard</p>
                    <h1 class="db-welcome-heading">Good to see you, <?= h($firstName) ?></h1>
                    <p class="db-welcome-sub">
                        Your personalised captioned movie hub - saved titles, favourite cinemas, upcoming sessions and alert preferences all in one place.
                    </p>
                </div>
                <div class="db-welcome-actions">
                    <?= $this->Html->link('← Back to Home', ['controller' => 'Pages', 'action' => 'home'], ['class' => 'db-back-home']) ?>
                    <?php if ($memberSince !== '') : ?>
                        <span class="db-member-badge">Member since <?= h($memberSince) ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="db-stats-row">
                <div class="db-stat-card">
                    <strong class="db-stat-value"><?= count($savedMovies) ?></strong>
                    <span class="db-stat-label">Saved titles</span>
                </div>
                <div class="db-stat-card">
                    <strong class="db-stat-value"><?= count($upcomingSessions) ?></strong>
                    <span class="db-stat-label">Upcoming sessions</span>
                </div>
                <div class="db-stat-card">
                    <strong class="db-stat-value"><?= (int)$activeAlertCount ?></strong>
                    <span class="db-stat-label">Active alerts</span>
                </div>
                <div class="db-stat-card">
                    <strong class="db-stat-value"><?= count($favouriteCinemas) ?></strong>
                    <span class="db-stat-label">Favourite cinemas</span>
                </div>
            </div>
            <p class="db-stats-hint">
                <strong>Active alerts</strong> matches your <a href="#alerts" data-db-goto="alerts">Alert preferences</a>:
                each of the four cards there (caption formats, cinemas, weekly digest, new releases) counts as one when at least one option in that card is on. Save preferences to refresh this number.
            </p>

            <!-- Quick: Next session -->
            <?php if (!empty($upcomingSessions[0])) :
                $next = $upcomingSessions[0]; ?>
                <div class="db-next-card">
                    <div class="db-next-poster">
                        <?= $this->Html->image($next['poster'], [
                            'alt' => h($next['movie']) . ' poster',
                            'class' => 'db-next-poster-img',
                        ]) ?>
                    </div>
                    <div class="db-next-body">
                        <p class="db-eyebrow">Next up</p>
                        <h2 class="db-next-title"><?= h($next['movie']) ?></h2>
                        <div class="db-next-meta">
                            <span class="caption-badge-db"><?= h($next['caption']) ?></span>
                            <span><?= h($next['date']) ?> · <?= h($next['time']) ?></span>
                            <span><?= h($next['cinema']) ?>, <?= h($next['suburb']) ?></span>
                        </div>
                        <?= $this->Html->link('View session details', '/movies/' . $next['slug'], ['class' => 'button button-primary db-next-btn']) ?>
                    </div>
                </div>
            <?php elseif (!empty($savedMovies)) : ?>
                <div class="db-next-card db-next-card--empty">
                    <p class="db-empty-next">
                        No upcoming sessions match your <strong>saved movies</strong> right now. Add titles from the homepage or check back later.
                    </p>
                </div>
            <?php endif; ?>

            <!-- Quick: saved thumbnails -->
            <?php if (!empty($savedMovies)) : ?>
                <div class="db-overview-block">
                    <div class="db-block-head">
                        <h2 class="db-block-title">Saved movies</h2>
                        <a href="#saved" class="db-block-more" data-db-goto="saved">See all</a>
                    </div>
                    <div class="db-saved-row">
                        <?php foreach ($savedMovies as $m) : ?>
                            <a class="db-saved-thumb" href="/movies/<?= h($m['slug']) ?>" aria-label="<?= h($m['title']) ?>">
                                <?= $this->Html->image($m['poster'], [
                                    'alt' => h($m['title']) . ' poster',
                                    'class' => 'db-saved-thumb-img',
                                ]) ?>
                                <span class="db-saved-thumb-label"><?= h($m['title']) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($favouriteCinemas)) : ?>
                <div class="db-overview-block">
                    <div class="db-block-head">
                        <h2 class="db-block-title">Favourite cinemas</h2>
                        <a href="#cinemas" class="db-block-more" data-db-goto="cinemas">See all</a>
                    </div>
                    <div class="db-favourite-cinema-row">
                        <?php foreach (array_slice($favouriteCinemas, 0, 4) as $cinema) : ?>
                            <div class="db-favourite-cinema-chip">
                                <strong><?= h($cinema['name']) ?></strong>
                                <span><?= h($cinema['chain']) ?><?= !empty($cinema['location']) ? ' · ' . h($cinema['location']) : '' ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

        </section>

        <!-- ── Saved movies ── -->
        <section id="saved" class="db-section" data-db-section="saved" hidden>

            <div class="db-section-head">
                <p class="db-eyebrow">Library</p>
                <h1 class="db-section-title">Saved movies</h1>
                <p class="db-section-sub">Titles you have bookmarked for quick access.</p>
            </div>

            <?php if (empty($savedMovies)) : ?>
                <div class="db-empty">
                    <p>You have not saved any movies yet. <?= $this->Html->link('Browse titles', ['controller' => 'Pages', 'action' => 'home']) ?> and hit <strong>Save</strong> to add them here.</p>
                </div>
            <?php else : ?>
                <div class="db-movie-grid">
                    <?php foreach ($savedMovies as $m) : ?>
                        <article class="db-movie-card">
                            <a href="/movies/<?= h($m['slug']) ?>" class="db-movie-card-link" aria-label="View <?= h($m['title']) ?>">
                                <div class="db-movie-poster-wrap">
                                    <?= $this->Html->image($m['poster'], [
                                        'alt' => h($m['title']) . ' poster',
                                        'class' => 'db-movie-poster-img',
                                        'loading' => 'lazy',
                                    ]) ?>
                                </div>
                                <div class="db-movie-card-body">
                                    <h3 class="db-movie-card-title"><?= h($m['title']) ?></h3>
                                    <div class="db-movie-badges">
                                        <?php foreach ($m['caption_types'] as $type) : ?>
                                            <span class="caption-badge-db"><?= h($type) ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                    <p class="db-movie-next"><?= h($m['next_session']) ?></p>
                                </div>
                            </a>
                            <?= $this->Form->create(null, [
                                'url' => ['action' => 'removeSavedMovie'],
                                'class' => 'db-remove-form',
                            ]) ?>
                            <?= $this->Form->hidden('slug', ['value' => $m['slug']]) ?>
                            <?= $this->Form->button('Remove', [
                                'class' => 'db-unsave-btn',
                                'type' => 'submit',
                                'aria-label' => 'Remove ' . h($m['title']) . ' from saved',
                            ]) ?>
                            <?= $this->Form->end() ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        </section>

        <!-- ── Favourite cinemas ── -->
        <section id="cinemas" class="db-section" data-db-section="cinemas" hidden>

            <div class="db-section-head">
                <p class="db-eyebrow">Cinema preferences</p>
                <h1 class="db-section-title">Favourite cinemas</h1>
                <p class="db-section-sub">Cinemas saved to your account will appear here and can be used for more relevant alerts.</p>
            </div>

            <?php if (empty($favouriteCinemas)) : ?>
                <div class="db-empty">
                    <p>You have not saved any favourite cinemas yet. <?= $this->Html->link('Browse cinemas', ['controller' => 'Cinemas', 'action' => 'index']) ?> and select <strong>Add favourite</strong> to save them here.</p>
                </div>
            <?php else : ?>
                <div class="db-cinema-grid">
                    <?php foreach ($favouriteCinemas as $cinema) : ?>
                        <article class="db-cinema-card">
                            <div class="db-cinema-card-main">
                                <p class="db-eyebrow"><?= h($cinema['chain']) ?></p>
                                <h3 class="db-cinema-card-title"><?= h($cinema['name']) ?></h3>
                                <?php if (!empty($cinema['location'])) : ?>
                                    <p class="db-cinema-card-location"><?= h($cinema['location']) ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="db-cinema-card-actions">
                                <?php if (!empty($cinema['url'])) : ?>
                                    <a href="<?= h($cinema['url']) ?>" target="_blank" rel="noopener" class="button button-secondary">Website</a>
                                <?php endif; ?>
                                <?= $this->Form->create(null, [
                                    'url' => ['action' => 'removeCinema'],
                                    'class' => 'db-remove-form',
                                ]) ?>
                                <?= $this->Form->hidden('cinema_source_id', ['value' => (int)$cinema['id']]) ?>
                                <?= $this->Form->hidden('redirect', ['value' => '/dashboard#cinemas']) ?>
                                <?= $this->Form->button('Remove', [
                                    'class' => 'db-unsave-btn',
                                    'type' => 'submit',
                                    'aria-label' => 'Remove ' . h($cinema['name']) . ' from favourite cinemas',
                                ]) ?>
                                <?= $this->Form->end() ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        </section>

        <!-- ── Upcoming sessions ── -->
        <section id="sessions" class="db-section" data-db-section="sessions" hidden>

            <div class="db-section-head">
                <p class="db-eyebrow">Your schedule</p>
                <h1 class="db-section-title">Upcoming sessions</h1>
                <p class="db-section-sub">Captioned sessions matched to your saved titles and alert preferences.</p>
            </div>

            <?php if (empty($upcomingSessions)) : ?>
                <div class="db-empty">
                    <p>
                        No sample sessions are linked to your saved movies yet. Save titles that appear on the homepage
                        (for example Wicked or Dune) to see matching sessions listed here.
                    </p>
                </div>
            <?php else : ?>
                <div class="db-sessions-list">
                    <?php foreach ($upcomingSessions as $s) : ?>
                        <article class="db-session-row">
                            <div class="db-session-poster">
                                <?= $this->Html->image($s['poster'], [
                                    'alt' => h($s['movie']) . ' poster',
                                    'class' => 'db-session-poster-img',
                                    'loading' => 'lazy',
                                ]) ?>
                            </div>
                            <div class="db-session-info">
                                <h3 class="db-session-movie"><?= h($s['movie']) ?></h3>
                                <div class="db-session-meta">
                                    <span class="caption-badge-db"><?= h($s['caption']) ?></span>
                                    <span><?= h($s['date']) ?> · <?= h($s['time']) ?></span>
                                    <span><?= h($s['cinema']) ?>, <?= h($s['suburb']) ?></span>
                                </div>
                            </div>
                            <div class="db-session-actions">
                                <?= $this->Html->link('Details', '/movies/' . $s['slug'], ['class' => 'button button-secondary db-session-btn']) ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <p class="db-browse-prompt">
                Looking for more? <?= $this->Html->link('Browse all captioned sessions', ['controller' => 'Pages', 'action' => 'home']) ?>
            </p>

        </section>

        <!-- ── Alerts ── -->
        <section id="alerts" class="db-section" data-db-section="alerts" hidden>

            <div class="db-section-head">
                <p class="db-eyebrow">Notifications</p>
                <h1 class="db-section-title">Alert preferences</h1>
                <p class="db-section-sub">Choose which caption formats and cinemas you want to be notified about, then save. The <strong>Active alerts</strong> number on Overview updates after you save.</p>
            </div>

            <?= $this->Form->create(null, ['url' => ['action' => 'saveAlerts'], 'class' => 'db-alerts-form']) ?>

            <div class="db-alert-grid">

                <?php
                $capOn = !empty($alertPreferences['open_captions']) || !empty($alertPreferences['subtitles']);
                $cinOn = !empty($alertPreferences['cinema_hoyts']) || !empty($alertPreferences['cinema_village']) || !empty($alertPreferences['cinema_palace']);
                $digOn = !empty($alertPreferences['weekly_digest']);
                $newOn = !empty($alertPreferences['new_releases']);
                ?>

                <div class="db-alert-card">
                    <div class="db-alert-card-head">
                        <h3>Caption format</h3>
                        <span class="db-alert-badge <?= $capOn ? 'db-alert-badge--on' : 'db-alert-badge--off' ?>"><?= $capOn ? 'Active' : 'Off' ?></span>
                    </div>
                    <p>Get notified when new sessions match your preferred caption type.</p>
                    <div class="db-toggle-row">
                        <label class="db-toggle">
                            <input type="checkbox" name="alert_open_captions" value="1"<?= !empty($alertPreferences['open_captions']) ? ' checked' : '' ?>>
                            <span class="db-toggle-track"></span>
                            Open Captions
                        </label>
                        <label class="db-toggle">
                            <input type="checkbox" name="alert_subtitles" value="1"<?= !empty($alertPreferences['subtitles']) ? ' checked' : '' ?>>
                            <span class="db-toggle-track"></span>
                            Subtitles
                        </label>
                    </div>
                </div>

                <div class="db-alert-card">
                    <div class="db-alert-card-head">
                        <h3>Cinema networks</h3>
                        <span class="db-alert-badge <?= $cinOn ? 'db-alert-badge--on' : 'db-alert-badge--off' ?>"><?= $cinOn ? 'Active' : 'Off' ?></span>
                    </div>
                    <p>Receive alerts from specific cinema chains you follow.</p>
                    <div class="db-toggle-row">
                        <label class="db-toggle">
                            <input type="checkbox" name="alert_cinema_hoyts" value="1"<?= !empty($alertPreferences['cinema_hoyts']) ? ' checked' : '' ?>>
                            <span class="db-toggle-track"></span>
                            HOYTS
                        </label>
                        <label class="db-toggle">
                            <input type="checkbox" name="alert_cinema_village" value="1"<?= !empty($alertPreferences['cinema_village']) ? ' checked' : '' ?>>
                            <span class="db-toggle-track"></span>
                            Village
                        </label>
                        <label class="db-toggle">
                            <input type="checkbox" name="alert_cinema_palace" value="1"<?= !empty($alertPreferences['cinema_palace']) ? ' checked' : '' ?>>
                            <span class="db-toggle-track"></span>
                            Palace / Boutique
                        </label>
                    </div>
                </div>

                <div class="db-alert-card">
                    <div class="db-alert-card-head">
                        <h3>Email digest</h3>
                        <span class="db-alert-badge <?= $digOn ? 'db-alert-badge--on' : 'db-alert-badge--off' ?>"><?= $digOn ? 'Active' : 'Off' ?></span>
                    </div>
                    <p>A weekly summary of captioned sessions near you, delivered every Monday.</p>
                    <label class="db-toggle">
                        <input type="checkbox" name="alert_weekly_digest" value="1"<?= !empty($alertPreferences['weekly_digest']) ? ' checked' : '' ?>>
                        <span class="db-toggle-track"></span>
                        Weekly email digest
                    </label>
                </div>

                <div class="db-alert-card">
                    <div class="db-alert-card-head">
                        <h3>New release alerts</h3>
                        <span class="db-alert-badge <?= $newOn ? 'db-alert-badge--on' : 'db-alert-badge--off' ?>"><?= $newOn ? 'Active' : 'Off' ?></span>
                    </div>
                    <p>Be the first to know when a new captioned title is added to the site.</p>
                    <label class="db-toggle">
                        <input type="checkbox" name="alert_new_releases" value="1"<?= !empty($alertPreferences['new_releases']) ? ' checked' : '' ?>>
                        <span class="db-toggle-track"></span>
                        Notify on new titles
                    </label>
                </div>

            </div>

            <div class="db-alert-save-row">
                <?= $this->Form->button('Save alert preferences', ['class' => 'button button-primary', 'type' => 'submit']) ?>
            </div>

            <?= $this->Form->end() ?>

        </section>

        <!-- ── Settings ── -->
        <section id="settings" class="db-section" data-db-section="settings" hidden>

            <div class="db-section-head">
                <p class="db-eyebrow">Your account</p>
                <h1 class="db-section-title">Settings</h1>
                <p class="db-section-sub">Manage your profile and account security.</p>
            </div>

            <div class="db-settings-grid">

                <div class="db-settings-card">
                    <h3 class="db-settings-card-title">Profile</h3>
                    <div class="db-settings-field">
                        <label class="db-settings-label">Full name</label>
                        <input class="db-settings-input" type="text" value="<?= h($authUser['name'] ?? '') ?>" readonly>
                    </div>
                    <div class="db-settings-field">
                        <label class="db-settings-label">Email address</label>
                        <input class="db-settings-input" type="email" value="<?= h($authUser['email'] ?? '') ?>" readonly>
                    </div>
                    <?php if ($memberSince !== '') : ?>
                        <p class="db-settings-note">Member since <?= h($memberSince) ?></p>
                    <?php endif; ?>
                </div>

                <div class="db-settings-card">
                    <h3 class="db-settings-card-title">Saved preferences</h3>
                    <p class="db-settings-hint">These settings are saved against your account and will load after you sign in on another device.</p>
                    <div class="db-settings-pref-list">
                        <span><strong>View:</strong> <?= h($currentViewPreference) ?> View</span>
                        <span><strong>Contrast:</strong> <?= h($currentContrastPreference) ?></span>
                    </div>
                </div>

                <div class="db-settings-card">
                    <h3 class="db-settings-card-title">Password</h3>
                    <p class="db-settings-hint">
                        Click the button below and we will email a secure password reset link to your account email address.
                    </p>

                    <?= $this->Form->create(null, [
                        'url' => ['controller' => 'Users', 'action' => 'auth'],
                        'class' => 'db-password-reset-form',
                    ]) ?>
                    <?= $this->Form->hidden('form_type', ['value' => 'forgot']) ?>
                    <?= $this->Form->hidden('email', ['value' => (string)($authUser['email'] ?? '')]) ?>

                    <?= $this->Form->button('Send reset link to my email', [
                        'class' => 'button button-secondary',
                        'type' => 'submit',
                        'onclick' => "return confirm('We will send a password reset link to your registered email address. Continue?');",
                    ]) ?>
                    <?= $this->Form->end() ?>

                    <p class="db-settings-note">
                        For security, the link will expire after 1 hour.
                    </p>
                </div>

                <div class="db-settings-card db-settings-card--danger">
                    <h3 class="db-settings-card-title">Sign out</h3>
                    <p class="db-settings-hint">Sign out from all pages on this device.</p>
                    <?= $this->Html->link('Sign out', ['action' => 'logout'], ['class' => 'button button-secondary db-danger-btn']) ?>
                </div>

            </div>

        </section>

    </main>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var navItems = document.querySelectorAll('[data-db-nav]');
        var sections = document.querySelectorAll('[data-db-section]');
        var gotoLinks = document.querySelectorAll('[data-db-goto]');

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
                if (sidebar.classList.contains('is-open')) sidebar.classList.remove('is-open');
            });
        });

        gotoLinks.forEach(function (el) {
            el.addEventListener('click', function (e) {
                e.preventDefault();
                showSection(el.dataset.dbGoto);
            });
        });

        // Toggle labels for alert badges
        document.querySelectorAll('.db-toggle input').forEach(function (chk) {
            var card = chk.closest('.db-alert-card');
            if (!card) return;
            chk.addEventListener('change', function () {
                var anyOn = Array.from(card.querySelectorAll('.db-toggle input')).some(function (c) { return c.checked; });
                var badge = card.querySelector('.db-alert-badge');
                if (badge) {
                    badge.textContent = anyOn ? 'Active' : 'Off';
                    badge.classList.toggle('db-alert-badge--on', anyOn);
                    badge.classList.toggle('db-alert-badge--off', !anyOn);
                }
            });
        });

        // Mobile sidebar toggle
        var sidebar = document.getElementById('db-sidebar');
        var sidebarToggle = document.querySelector('.db-sidebar-toggle');
        if (sidebarToggle) {
            sidebarToggle.addEventListener('click', function () {
                var open = sidebar.classList.toggle('is-open');
                sidebarToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
        }

        // Handle URL hash on load
        var hash = window.location.hash.replace('#', '');
        if (hash && document.getElementById(hash)) showSection(hash);
    });
</script>
