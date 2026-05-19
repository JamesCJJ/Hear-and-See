<?php
/**
 * @var \App\View\AppView $this
 * @var array $stats
 * @var array $perChain
 * @var array $logLines
 * @var string $smtpHost
 * @var string $smtpFrom
 * @var int $emailsSent
 * @var array|null $lastEmail
 */
$this->assign('title', 'Admin settings');

$csrfToken = (string)$this->request->getAttribute('csrfToken');
?>
<style>
    .hs-set-wrap { max-width: 1100px; margin: 0 auto; padding: 24px; font-family: Inter, system-ui, sans-serif; color: #1a1a1a; }
    .hs-set-wrap h1 { font-size: 22px; margin: 0 0 4px; }
    .hs-set-wrap > p.intro { color: #666; margin: 0 0 24px; font-size: 14px; }
    .hs-set-section { background: #fff; border: 1px solid #e0ddd6; border-radius: 8px; margin: 0 0 20px; }
    .hs-set-section__header { padding: 14px 20px; border-bottom: 1px solid #f0eeea; }
    .hs-set-section__header h2 { margin: 0; font-size: 15px; font-weight: 700; }
    .hs-set-section__header p { margin: 4px 0 0; font-size: 12px; color: #888; }
    .hs-set-section__body { padding: 16px 20px; }

    .hs-set-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 12px; }
    .hs-set-stat { background: #fafaf7; border: 1px solid #e8e4dc; border-radius: 6px; padding: 12px 14px; }
    .hs-set-stat__label { font-size: 11px; color: #888; text-transform: uppercase; letter-spacing: 0.04em; }
    .hs-set-stat__value { font-size: 22px; font-weight: 700; line-height: 1; margin-top: 4px; }
    .hs-set-stat__sub   { font-size: 11px; color: #666; margin-top: 4px; }

    .hs-set-chains { width: 100%; border-collapse: collapse; font-size: 13px; }
    .hs-set-chains th, .hs-set-chains td { padding: 6px 10px; text-align: left; border-bottom: 1px solid #f0eeea; }
    .hs-set-chains th { background: #fafaf7; font-size: 12px; color: #666; font-weight: 600; }

    .hs-set-actions { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 10px; }
    .hs-set-action { background: #fafaf7; border: 1px solid #e8e4dc; border-radius: 6px; padding: 12px 14px; }
    .hs-set-action h3 { font-size: 13px; margin: 0 0 4px; }
    .hs-set-action p { font-size: 12px; color: #666; margin: 0 0 8px; }
    .hs-set-action form { display: flex; gap: 6px; align-items: stretch; }
    .hs-set-btn {
        background: #f5c400; color: #1a1a1a; border: 1px solid #f5c400;
        padding: 7px 12px; font-size: 12px; font-weight: 600; border-radius: 4px;
        cursor: pointer; font-family: inherit; flex: none;
    }
    .hs-set-btn:hover { filter: brightness(0.95); }
    .hs-set-input {
        flex: 1; min-width: 0; padding: 7px 10px; font-size: 12px;
        border: 1px solid #ccc; border-radius: 4px; font-family: inherit;
    }

    .hs-set-log {
        background: #1a1a1a; color: #cfcfcf;
        padding: 12px 14px; border-radius: 6px;
        font-family: ui-monospace, SFMono-Regular, monospace;
        font-size: 11px; line-height: 1.5;
        max-height: 320px; overflow-y: auto;
        white-space: pre-wrap; word-break: break-word;
    }
    .hs-set-log:empty::before { content: 'no recent errors. (DebugKit chatter filtered out.)'; color: #888; font-style: italic; }

    .hs-set-kv { display: grid; grid-template-columns: max-content 1fr; gap: 6px 14px; font-size: 13px; margin: 0; }
    .hs-set-kv dt { color: #888; font-weight: 600; }
    .hs-set-kv dd { margin: 0; word-break: break-word; }
</style>

<div class="hs-set-wrap">
    <h1>Admin settings</h1>
    <p class="intro">Live platform status and one-click ops actions. Heavy commands (scrapers, alert sends) run in the background and write to <code>logs/scrape.log</code> / <code>logs/alerts.log</code>.</p>

    <?= $this->Flash->render() ?>

    <!-- ─── System status ─── -->
    <section class="hs-set-section">
        <header class="hs-set-section__header">
            <h2>System status</h2>
            <p>Live row counts from the database.</p>
        </header>
        <div class="hs-set-section__body">
            <div class="hs-set-stats">
                <div class="hs-set-stat">
                    <div class="hs-set-stat__label">Sessions</div>
                    <div class="hs-set-stat__value"><?= number_format($stats['sessions']) ?></div>
                    <div class="hs-set-stat__sub">total in db</div>
                </div>
                <div class="hs-set-stat">
                    <div class="hs-set-stat__label">Movies</div>
                    <div class="hs-set-stat__value"><?= number_format($stats['movies']) ?></div>
                    <div class="hs-set-stat__sub">in catalogue</div>
                </div>
                <div class="hs-set-stat">
                    <div class="hs-set-stat__label">Cinemas</div>
                    <div class="hs-set-stat__value"><?= number_format($stats['cinemas']) ?></div>
                    <div class="hs-set-stat__sub"><?= number_format($stats['cinemas_active']) ?> active</div>
                </div>
                <div class="hs-set-stat">
                    <div class="hs-set-stat__label">Users</div>
                    <div class="hs-set-stat__value"><?= number_format($stats['users_total']) ?></div>
                    <div class="hs-set-stat__sub"><?= $stats['users_customer'] ?> customer · <?= $stats['users_cinema'] ?> cinema · <?= $stats['users_admin'] ?> admin</div>
                </div>
                <div class="hs-set-stat">
                    <div class="hs-set-stat__label">Pending applications</div>
                    <div class="hs-set-stat__value"><?= $stats['applications_pending'] ?></div>
                    <div class="hs-set-stat__sub">cinema operators awaiting review</div>
                </div>
                <div class="hs-set-stat">
                    <div class="hs-set-stat__label">Change requests</div>
                    <div class="hs-set-stat__value"><?= $stats['cr_pending'] ?></div>
                    <div class="hs-set-stat__sub"><?= $stats['cr_approved'] ?> approved · <?= $stats['cr_rejected'] ?> rejected (all-time)</div>
                </div>
            </div>
        </div>
    </section>

    <!-- ─── Last scrape per chain ─── -->
    <section class="hs-set-section">
        <header class="hs-set-section__header">
            <h2>Last scrape per chain</h2>
            <p>Most recent modified-timestamp on a session for each chain. Approximates the last scraper run.</p>
        </header>
        <div class="hs-set-section__body">
            <table class="hs-set-chains">
                <thead>
                    <tr><th>Chain</th><th>Last activity</th></tr>
                </thead>
                <tbody>
                <?php foreach ($perChain as $row): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['chain'], ENT_QUOTES) ?></td>
                        <td><?= htmlspecialchars($row['last'] ?: '-', ENT_QUOTES) ?></td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- ─── Maintenance actions ─── -->
    <section class="hs-set-section">
        <header class="hs-set-section__header">
            <h2>Maintenance</h2>
            <p>Background jobs you'd normally let cron handle. Force a run from here if you need fresh data right now.</p>
        </header>
        <div class="hs-set-section__body">
            <div class="hs-set-actions">

                <div class="hs-set-action">
                    <h3>Run all scrapers now</h3>
                    <p>Kicks off Event / Hoyts / Palace / Village / MovingStory in parallel. Takes 5-10 min.</p>
                    <form method="post" action="<?= $this->Url->build('/admin/settings/run-scrapers') ?>" onsubmit="return confirm('Run all 5 scrapers in the background? They normally run every 3 days via cron.')"><input type="hidden" name="_csrfToken" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES) ?>"><button type="submit" class="hs-set-btn">Run scrapers</button></form>
                </div>

                <div class="hs-set-action">
                    <h3>Send weekly digest</h3>
                    <p>Sends to every opted-in customer right now. Don't run within an hour of the cron's Monday 9am.</p>
                    <form method="post" action="<?= $this->Url->build('/admin/settings/send-digest') ?>" onsubmit="return confirm('Send the weekly digest to all opted-in customers now?')"><input type="hidden" name="_csrfToken" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES) ?>"><button type="submit" class="hs-set-btn">Send digest</button></form>
                </div>

                <div class="hs-set-action">
                    <h3>Send new-release alerts</h3>
                    <p>Detects movies added since last run and emails matching opt-in customers.</p>
                    <form method="post" action="<?= $this->Url->build('/admin/settings/send-alerts') ?>" onsubmit="return confirm('Send new-release alerts to opted-in customers now?')"><input type="hidden" name="_csrfToken" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES) ?>"><button type="submit" class="hs-set-btn">Send alerts</button></form>
                </div>

                <div class="hs-set-action">
                    <h3>Clear Cake cache</h3>
                    <p>Drops schema + ORM caches. Run after a migration that changes column names.</p>
                    <form method="post" action="<?= $this->Url->build('/admin/settings/cache-clear') ?>"><input type="hidden" name="_csrfToken" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES) ?>"><button type="submit" class="hs-set-btn">Clear cache</button></form>
                </div>

                <div class="hs-set-action" style="grid-column: 1 / -1">
                    <h3>Send test email</h3>
                    <p>Fires a one-off plaintext email through the configured SMTP to confirm delivery.</p>
                    <form method="post" action="<?= $this->Url->build('/admin/settings/test-email') ?>"><input type="hidden" name="_csrfToken" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES) ?>"><input type="email" name="to" placeholder="recipient@example.com" required class="hs-set-input"><button type="submit" class="hs-set-btn">Send test</button></form>
                </div>

            </div>
        </div>
    </section>

    <!-- ─── Email configuration ─── -->
    <section class="hs-set-section">
        <header class="hs-set-section__header">
            <h2>Email configuration</h2>
            <p>Read-only. Change in <code>config/app_local.php</code>.</p>
        </header>
        <div class="hs-set-section__body">
            <dl class="hs-set-kv">
                <dt>SMTP host</dt>      <dd><?= htmlspecialchars($smtpHost ?: '-', ENT_QUOTES) ?></dd>
                <dt>From address</dt>   <dd><?= htmlspecialchars(is_array($smtpFrom) ? array_key_first($smtpFrom) : $smtpFrom, ENT_QUOTES) ?: '-' ?></dd>
                <dt>Total sent</dt>     <dd><?= number_format($emailsSent) ?> emails logged</dd>
                <dt>Last sent</dt>      <dd>
                    <?php if ($lastEmail): ?>
                        <?= htmlspecialchars($lastEmail['email_type'], ENT_QUOTES) ?>
                        to <?= htmlspecialchars($lastEmail['recipient_email'], ENT_QUOTES) ?>
                        at <?= $lastEmail['sent_at'] instanceof \DateTimeInterface ? $lastEmail['sent_at']->format('D j M, H:i') : htmlspecialchars((string)$lastEmail['sent_at'], ENT_QUOTES) ?>
                    <?php else: ?>
                        -
                    <?php endif ?>
                </dd>
            </dl>
        </div>
    </section>

    <!-- ─── Recent errors ─── -->
    <section class="hs-set-section">
        <header class="hs-set-section__header">
            <h2>Recent error log</h2>
            <p>Last 30 lines from <code>logs/error.log</code>. DebugKit "disabling itself" warnings are filtered out.</p>
        </header>
        <div class="hs-set-section__body">
            <pre class="hs-set-log"><?php
                foreach ($logLines as $line) {
                    echo htmlspecialchars($line, ENT_QUOTES) . "\n";
                }
            ?></pre>
        </div>
    </section>
</div>
