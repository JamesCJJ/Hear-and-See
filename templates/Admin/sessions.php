<?php
/**
 * @var \App\View\AppView $this
 * @var array $authUser
 * @var array<int, \App\Model\Entity\MovieSession> $sessions
 * @var array<int|string, string> $movies
 * @var array<int|string, string> $cinemas
 * @var string $q
 * @var string $caption
 * @var string $cinemaId
 * @var string $date
 */

$this->assign('title', 'Session Management - Hear and See');
$this->append('css', $this->Html->css('admin'));
$this->append('css', $this->Html->css('admin-tools'));
?>

<div class="admin-page admin-tools-page">
    <div class="admin-tools-wrap">

        <header class="admin-tools-header">
            <div>
                <h1>Session Management</h1>
                <p>Add, edit, filter and remove current movie sessions from the live database.</p>
            </div>

            <div class="admin-tools-actions">
                <?= $this->Html->link(
                    '← Back to Admin Dashboard',
                    ['controller' => 'Users', 'action' => 'adminDashboard'],
                    ['class' => 'admin-tools-btn admin-tools-btn--secondary']
                ) ?>

                <?= $this->Html->link(
                    'Add Session',
                    ['action' => 'addSession'],
                    ['class' => 'admin-tools-btn admin-tools-btn--primary']
                ) ?>
            </div>
        </header>

        <?= $this->Flash->render() ?>

        <section class="admin-tools-card admin-tools-filter">
            <div class="admin-tools-card__body">
                <form method="get">
                    <div class="admin-tools-field admin-tools-field--wide">
                        <label for="q">Movie title</label>
                        <input
                            type="text"
                            name="q"
                            id="q"
                            value="<?= h($q ?? '') ?>"
                            placeholder="Search by movie title"
                        >
                    </div>

                    <div class="admin-tools-field">
                        <label for="caption">Caption type</label>
                        <input
                            type="text"
                            name="caption"
                            id="caption"
                            value="<?= h($caption ?? '') ?>"
                            placeholder="e.g. Open Captions"
                        >
                    </div>

                    <div class="admin-tools-field">
                        <label for="cinema_id">Cinema</label>
                        <?= $this->Form->select(
                            'cinema_id',
                            ['' => 'Any cinema'] + $cinemas,
                            [
                                'value' => $cinemaId ?? '',
                                'label' => false,
                                'id' => 'cinema_id',
                                'hiddenField' => false,
                            ]
                        ) ?>
                    </div>

                    <div class="admin-tools-field">
                        <label for="date">Date</label>
                        <input
                            type="date"
                            name="date"
                            id="date"
                            value="<?= h($date ?? '') ?>"
                        >
                    </div>

                    <div class="admin-tools-actions">
                        <button type="submit" class="admin-tools-btn admin-tools-btn--primary">Filter</button>
                        <?= $this->Html->link(
                            'Clear',
                            ['action' => 'sessions'],
                            ['class' => 'admin-tools-btn admin-tools-btn--secondary']
                        ) ?>
                    </div>
                </form>
            </div>
        </section>

        <section class="admin-tools-card">
            <div class="admin-tools-card__body">
                <div class="admin-tools-top-meta">
                    <span class="admin-tools-pill admin-tools-pill--brand">
                        Total results: <?= h((string)count($sessions)) ?>
                    </span>
                </div>

                <div class="admin-tools-table-wrap">
                    <table class="admin-tools-table">
                        <thead>
                        <tr>
                            <th>ID</th>
                            <th>Movie</th>
                            <th>Cinema</th>
                            <th>Caption</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Accessible</th>
                            <th>Actions</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if (!empty($sessions)) : ?>
                            <?php foreach ($sessions as $session) : ?>
                                <tr>
                                    <td>
                                        <strong>#<?= h((string)$session->id) ?></strong>
                                    </td>

                                    <td>
                                        <strong><?= h($session->movie->title ?? 'Untitled movie') ?></strong>
                                        <?php if (!empty($session->booking_url)) : ?>
                                            <div class="admin-tools-muted">Booking link available</div>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <strong><?= h($session->cinema_source->cinema_name ?? 'Unknown cinema') ?></strong>
                                        <?php if (!empty($session->cinema_source->state_code)) : ?>
                                            <div class="admin-tools-muted"><?= h($session->cinema_source->state_code) ?></div>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <?php
                                        $captionType = (string)($session->caption_type ?? '');
                                        $captionClass = stripos($captionType, 'open') !== false
                                            ? 'admin-tools-pill admin-tools-pill--brand'
                                            : 'admin-tools-pill admin-tools-pill--success';
                                        ?>
                                        <span class="<?= h($captionClass) ?>">
                                            <?= h($captionType !== '' ? $captionType : 'Not set') ?>
                                        </span>
                                    </td>

                                    <td>
                                        <strong><?= h((string)($session->session_date ?? '')) ?></strong>
                                    </td>

                                    <td>
                                        <?= h((string)($session->session_time_display ?? '')) ?>
                                    </td>

                                    <td>
                                        <?php if (!empty($session->is_accessible)) : ?>
                                            <span class="admin-tools-status-yes">Yes</span>
                                        <?php else : ?>
                                            <span class="admin-tools-status-no">No</span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <div class="admin-tools-actions-inline">
                                            <?= $this->Html->link(
                                                'Edit',
                                                ['action' => 'editSession', $session->id],
                                                ['class' => 'admin-tools-link admin-tools-link--edit']
                                            ) ?>

                                            <?= $this->Form->postLink(
                                                'Delete',
                                                ['action' => 'deleteSession', $session->id],
                                                [
                                                    'class' => 'admin-tools-link admin-tools-link--delete',
                                                    'confirm' => 'Are you sure you want to delete this session?',
                                                ]
                                            ) ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else : ?>
                            <tr>
                                <td colspan="8" class="admin-tools-empty">
                                    No sessions found for the current filters.
                                </td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>
</div>
