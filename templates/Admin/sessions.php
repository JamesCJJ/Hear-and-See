<?php
$this->assign('title', 'Session Management');
?>
<div class="container" style="padding:2rem 0;">
    <h1>Session Management</h1>
    <p>Add, edit, filter and remove current movie sessions from the live database.</p>
    <p>
        <?= $this->Html->link('← Back to Admin Dashboard', ['controller' => 'Users', 'action' => 'adminDashboard'], ['class' => 'button button-secondary']) ?>
        <?= $this->Html->link('Add Session', ['action' => 'addSession'], ['class' => 'button button-primary']) ?>
    </p>

    <form method="get" class="row">
        <div class="column"><?= $this->Form->control('q', ['label' => 'Movie title', 'value' => $q]) ?></div>
        <div class="column"><?= $this->Form->control('caption', ['label' => 'Caption type contains', 'value' => $caption]) ?></div>
        <div class="column"><?= $this->Form->control('cinema_id', ['label' => 'Cinema', 'type' => 'select', 'options' => $cinemas, 'empty' => 'Any Cinema', 'value' => $cinemaId]) ?></div>
        <div class="column"><?= $this->Form->control('date', ['type' => 'date', 'label' => 'Date', 'value' => $date]) ?></div>
        <div class="column" style="display:flex;align-items:flex-end;gap:1rem;">
            <button type="submit" class="button button-primary">Filter</button>
            <a href="<?= h($this->Url->build(['action' => 'sessions'])) ?>" class="button button-secondary">Clear</a>
        </div>
    </form>

    <table>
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
            <?php foreach ($sessions as $item): ?>
                <tr>
                    <td><?= h((string)$item->id) ?></td>
                    <td><?= h($item->movie->title ?? 'Unknown') ?></td>
                    <td><?= h($item->cinema_source->cinema_name ?? 'Unknown') ?></td>
                    <td><?= h($item->caption_type) ?></td>
                    <td><?= h($item->session_date?->format('Y-m-d') ?? '') ?></td>
                    <td><?= h($item->session_time_display) ?></td>
                    <td><?= $item->is_accessible ? 'Yes' : 'No' ?></td>
                    <td>
                        <?= $this->Html->link('Edit', ['action' => 'editSession', $item->id]) ?>
                        <?= $this->Form->postLink('Delete', ['action' => 'deleteSession', $item->id], ['confirm' => 'Delete this session?']) ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
