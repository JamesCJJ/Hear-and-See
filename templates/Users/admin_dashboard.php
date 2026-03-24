<?php
/**
 * @var \App\View\AppView $this
 * @var array $authUser
 * @var array<string, int> $adminStats
 * @var array<int, array<string, mixed>> $contentQueue
 * @var array<int, array<string, string>> $cinemaPartners
 * @var array<int, array<string, string>> $alertCampaigns
 * @var array<int, \App\Model\Entity\User> $recentMembers
 * @var array<int, array<string, string>> $activityFeed
 */

$this->assign('title', 'Admin Dashboard – Hear and See');
$this->append('css', $this->Html->css('dashboard'));
$this->append('css', $this->Html->css('admin-dashboard'));

$firstName = explode(' ', trim((string)($authUser['name'] ?? '')))[0] ?: 'Admin';
$memberSince = '';
if (!empty($authUser['created'])) {
    $created = $authUser['created'] instanceof \Cake\I18n\FrozenTime
        ? $authUser['created']
        : new \Cake\I18n\FrozenTime($authUser['created']);
    $memberSince = $created->format('F Y');
}
?>

<div class="db-page adb-page">

    <aside class="db-sidebar" id="db-sidebar" aria-label="Admin dashboard navigation">
        <a href="<?= $this->Url->build(['controller' => 'Pages', 'action' => 'display', 'home']) ?>" class="db-brand" aria-label="Hear and See home">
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
            <a href="#content" class="db-nav-item" data-db-nav="content">
                <span class="db-nav-icon" aria-hidden="true">▣</span>
                Content queue
            </a>
            <a href="#partners" class="db-nav-item" data-db-nav="partners">
                <span class="db-nav-icon" aria-hidden="true">◎</span>
                Cinema partners
            </a>
            <a href="#alerts" class="db-nav-item" data-db-nav="alerts">
                <span class="db-nav-icon" aria-hidden="true">✦</span>
                Alert analytics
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
            <?= $this->Html->link('Site Home', ['controller' => 'Pages', 'action' => 'display', 'home'], ['class' => 'db-topbar-back']) ?>
        </header>

        <section id="overview" class="db-section is-active" data-db-section="overview">
            <div class="db-welcome">
                <div>
                    <p class="db-eyebrow">Control centre</p>
                    <h1 class="db-welcome-heading">Welcome back, <?= h($firstName) ?>.</h1>
                    <p class="db-welcome-sub">
                        Monitor members, content health, partner activity and alerts from one place.
                        This admin space uses the same visual language as the user dashboard, but is focused on operations.
                    </p>
                </div>

                <div class="db-welcome-actions">
                    <?= $this->Html->link('← Back to site', ['controller' => 'Pages', 'action' => 'display', 'home'], ['class' => 'db-back-home']) ?>
                    <?= $this->Html->link('User dashboard', ['action' => 'dashboard'], ['class' => 'button button-secondary']) ?>
                </div>
            </div>

            <div class="db-stats-row adb-stats-row">
                <article class="db-stat-card adb-stat-card">
                    <span class="adb-stat-label">Registered members</span>
                    <strong class="db-stat-value"><?= h((string)$adminStats['members']) ?></strong>
                    <span class="adb-stat-foot">Total accounts in the platform</span>
                </article>
                <article class="db-stat-card adb-stat-card">
                    <span class="adb-stat-label">Movies needing updates</span>
                    <strong class="db-stat-value"><?= h((string)$adminStats['contentQueue']) ?></strong>
                    <span class="adb-stat-foot">Titles waiting on posters, trailers or caption checks</span>
                </article>
                <article class="db-stat-card adb-stat-card">
                    <span class="adb-stat-label">Active cinema partners</span>
                    <strong class="db-stat-value"><?= h((string)$adminStats['partners']) ?></strong>
                    <span class="adb-stat-foot">Chains and boutique venues currently live</span>
                </article>
                <article class="db-stat-card adb-stat-card">
                    <span class="adb-stat-label">Unread items</span>
                    <strong class="db-stat-value"><?= h((string)$adminStats['unread']) ?></strong>
                    <span class="adb-stat-foot">Messages, moderation tasks and delivery issues</span>
                </article>
            </div>

            <div class="adb-overview-grid">
                <article class="adb-panel">
                    <div class="adb-panel-head">
                        <div>
                            <p class="db-eyebrow">Today</p>
                            <h2 class="db-section-title">Operations snapshot</h2>
                        </div>
                        <span class="adb-status-dot">Live</span>
                    </div>
                    <div class="adb-mini-grid">
                        <div class="adb-mini-card">
                            <span class="adb-mini-label">Caption compliance</span>
                            <strong>96%</strong>
                            <p>Most listed sessions include caption metadata and format tags.</p>
                        </div>
                        <div class="adb-mini-card">
                            <span class="adb-mini-label">Poster coverage</span>
                            <strong>88%</strong>
                            <p>Only a few new releases still need final artwork uploads.</p>
                        </div>
                        <div class="adb-mini-card">
                            <span class="adb-mini-label">Alert deliverability</span>
                            <strong>99.1%</strong>
                            <p>Weekly digest and release alerts are sending normally.</p>
                        </div>
                        <div class="adb-mini-card">
                            <span class="adb-mini-label">Top growth area</span>
                            <strong>Melbourne CBD</strong>
                            <p>Most new engagement is coming from city and inner north sessions.</p>
                        </div>
                    </div>
                </article>

                <article class="adb-panel">
                    <div class="adb-panel-head">
                        <div>
                            <p class="db-eyebrow">Recent events</p>
                            <h2 class="db-section-title">Activity feed</h2>
                        </div>
                    </div>
                    <div class="adb-feed-list">
                        <?php foreach ($activityFeed as $item) : ?>
                            <div class="adb-feed-item">
                                <span class="adb-feed-time"><?= h($item['time']) ?></span>
                                <div class="adb-feed-copy">
                                    <strong><?= h($item['title']) ?></strong>
                                    <p><?= h($item['description']) ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </article>
            </div>
        </section>

        <section id="content" class="db-section" data-db-section="content" hidden>
            <div class="db-section-head">
                <p class="db-eyebrow">Editorial workflow</p>
                <h1 class="db-section-title">Content queue</h1>
                <p class="db-section-sub">Titles that need metadata, posters, accessibility tags or publishing approval.</p>
            </div>

            <div class="adb-queue-grid">
                <?php foreach ($contentQueue as $item) : ?>
                    <article class="adb-queue-card">
                        <div class="adb-queue-top">
                            <div>
                                <span class="adb-queue-tag"><?= h($item['type']) ?></span>
                                <h3><?= h($item['title']) ?></h3>
                            </div>
                            <span class="adb-priority adb-priority--<?= h($item['priority_class']) ?>"><?= h($item['priority']) ?></span>
                        </div>
                        <p class="adb-queue-copy"><?= h($item['summary']) ?></p>
                        <ul class="adb-check-list">
                            <?php foreach ($item['tasks'] as $task) : ?>
                                <li><?= h($task) ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <div class="adb-queue-meta">
                            <span><?= h($item['owner']) ?></span>
                            <span><?= h($item['updated']) ?></span>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>

        <section id="partners" class="db-section" data-db-section="partners" hidden>
            <div class="db-section-head">
                <p class="db-eyebrow">Network operations</p>
                <h1 class="db-section-title">Cinema partners</h1>
                <p class="db-section-sub">Overview of participating cinemas, onboarding progress and listing health.</p>
            </div>

            <div class="adb-table-wrap">
                <table class="adb-table">
                    <thead>
                    <tr>
                        <th>Cinema partner</th>
                        <th>Status</th>
                        <th>Locations</th>
                        <th>Caption feed</th>
                        <th>Last sync</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($cinemaPartners as $partner) : ?>
                        <tr>
                            <td>
                                <strong><?= h($partner['name']) ?></strong>
                                <span><?= h($partner['note']) ?></span>
                            </td>
                            <td><span class="adb-table-pill adb-table-pill--<?= h($partner['status_class']) ?>"><?= h($partner['status']) ?></span></td>
                            <td><?= h($partner['locations']) ?></td>
                            <td><?= h($partner['feed']) ?></td>
                            <td><?= h($partner['sync']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section id="alerts" class="db-section" data-db-section="alerts" hidden>
            <div class="db-section-head">
                <p class="db-eyebrow">Campaign performance</p>
                <h1 class="db-section-title">Alert analytics</h1>
                <p class="db-section-sub">Track the performance of release alerts, caption notices and weekly digests.</p>
            </div>

            <div class="adb-alert-grid">
                <?php foreach ($alertCampaigns as $campaign) : ?>
                    <article class="adb-alert-card">
                        <div class="adb-panel-head">
                            <div>
                                <span class="adb-queue-tag"><?= h($campaign['audience']) ?></span>
                                <h3><?= h($campaign['name']) ?></h3>
                            </div>
                            <span class="adb-table-pill adb-table-pill--ok"><?= h($campaign['status']) ?></span>
                        </div>
                        <p><?= h($campaign['summary']) ?></p>
                        <div class="adb-metric-row">
                            <div>
                                <span>Open rate</span>
                                <strong><?= h($campaign['open']) ?></strong>
                            </div>
                            <div>
                                <span>Click rate</span>
                                <strong><?= h($campaign['click']) ?></strong>
                            </div>
                            <div>
                                <span>Subscribers</span>
                                <strong><?= h($campaign['subscribers']) ?></strong>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>

        <section id="members" class="db-section" data-db-section="members" hidden>
            <div class="db-section-head">
                <p class="db-eyebrow">User accounts</p>
                <h1 class="db-section-title">Recent members</h1>
                <p class="db-section-sub">Newest registrations from the current database table.</p>
            </div>

            <div class="adb-members-grid">
                <?php foreach ($recentMembers as $member) : ?>
                    <?php
                    $name = trim((string)($member->name ?? 'New member'));
                    $initial = mb_strtoupper(mb_substr($name !== '' ? $name : 'M', 0, 1));
                    $createdText = $member->created instanceof \Cake\I18n\FrozenTime
                        ? $member->created->format('d M Y, g:i A')
                        : '';
                    ?>
                    <article class="adb-member-card">
                        <div class="adb-member-head">
                            <div class="db-user-avatar" aria-hidden="true"><?= h($initial) ?></div>
                            <div>
                                <h3><?= h($name !== '' ? $name : 'Unnamed member') ?></h3>
                                <p><?= h((string)($member->email ?? '')) ?></p>
                            </div>
                        </div>
                        <div class="adb-member-meta">
                            <span>User ID #<?= h((string)($member->id ?? '')) ?></span>
                            <span><?= h($createdText) ?></span>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>

        <section id="settings" class="db-section" data-db-section="settings" hidden>
            <div class="db-section-head">
                <p class="db-eyebrow">Administration</p>
                <h1 class="db-section-title">Settings</h1>
                <p class="db-section-sub">High-level controls for account access and platform operations.</p>
            </div>

            <div class="db-settings-grid">
                <article class="db-settings-card">
                    <h3 class="db-settings-card-title">Admin account</h3>
                    <div class="db-settings-field">
                        <label class="db-settings-label">Display name</label>
                        <input class="db-settings-input" type="text" value="<?= h($authUser['name'] ?? '') ?>" readonly>
                    </div>
                    <div class="db-settings-field">
                        <label class="db-settings-label">Email</label>
                        <input class="db-settings-input" type="email" value="<?= h($authUser['email'] ?? '') ?>" readonly>
                    </div>
                    <?php if ($memberSince !== '') : ?>
                        <p class="db-settings-note">Account active since <?= h($memberSince) ?></p>
                    <?php endif; ?>
                </article>

                <article class="db-settings-card">
                    <h3 class="db-settings-card-title">Operational note</h3>
                    <p class="db-settings-hint">
                        This dashboard is ready as an admin-facing UI shell. Later you can connect it to real tables for
                        contact inbox, movie approvals, partner syncing and role-based permissions.
                    </p>
                    <?= $this->Html->link('Open user dashboard', ['action' => 'dashboard'], ['class' => 'button button-secondary']) ?>
                </article>

                <article class="db-settings-card db-settings-card--danger">
                    <h3 class="db-settings-card-title">Sign out</h3>
                    <p class="db-settings-hint">End this session on the current device.</p>
                    <?= $this->Html->link('Sign out', ['action' => 'logout'], ['class' => 'button button-secondary db-danger-btn']) ?>
                </article>
            </div>
        </section>
    </main>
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
