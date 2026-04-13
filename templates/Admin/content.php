<?php
$this->assign('title', 'CMS Content Blocks');
?>
<div class="container" style="padding:2rem 0;">
    <h1>CMS Content Blocks</h1>
    <p>Manage editable text blocks used by the homepage and other public sections.</p>
    <p>
        <?= $this->Html->link('← Back to Admin Dashboard', ['controller' => 'Users', 'action' => 'adminDashboard'], ['class' => 'button button-secondary']) ?>
        <?= $this->Html->link('Add Content Block', ['action' => 'addContent'], ['class' => 'button button-primary']) ?>
    </p>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Key</th>
                <th>Title</th>
                <th>Active</th>
                <th>Sort</th>
                <th>Updated</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($blocks as $block): ?>
                <tr>
                    <td><?= h((string)$block->id) ?></td>
                    <td><code><?= h($block->block_key) ?></code></td>
                    <td><?= h($block->title) ?></td>
                    <td><?= $block->is_active ? 'Yes' : 'No' ?></td>
                    <td><?= h((string)$block->sort_order) ?></td>
                    <td><?= $block->modified ? h($block->modified->format('Y-m-d H:i')) : '—' ?></td>
                    <td>
                        <?= $this->Html->link('Edit', ['action' => 'editContent', $block->id]) ?>
                        <?= $this->Form->postLink('Delete', ['action' => 'deleteContent', $block->id], ['confirm' => 'Delete this content block?']) ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
