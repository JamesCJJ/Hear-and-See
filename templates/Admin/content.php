<?php
/**
 * @var \App\View\AppView $this
 * @var array $authUser
 * @var array<int, \App\Model\Entity\ContentBlock> $blocks
 */

$this->assign('title', 'CMS Content Blocks - Hear and See');
$this->append('css', $this->Html->css('admin'));
$this->append('css', $this->Html->css('admin-tools'));
?>

<div class="admin-page admin-tools-page">
    <div class="admin-tools-wrap">

        <header class="admin-tools-header">
            <div>
                <h1>CMS Content Blocks</h1>
                <p>Manage editable text blocks used by the homepage and other public sections.</p>
            </div>

            <div class="admin-tools-actions">
                <?= $this->Html->link(
                    '← Back to Admin Dashboard',
                    ['controller' => 'Users', 'action' => 'adminDashboard'],
                    ['class' => 'admin-tools-btn admin-tools-btn--secondary']
                ) ?>

                <?= $this->Html->link(
                    'Add Content Block',
                    ['action' => 'addContent'],
                    ['class' => 'admin-tools-btn admin-tools-btn--primary']
                ) ?>
            </div>
        </header>

        <?= $this->Flash->render() ?>

        <section class="admin-tools-card">
            <div class="admin-tools-card__body">
                <div class="admin-tools-top-meta">
                    <span class="admin-tools-pill admin-tools-pill--brand">
                        Total blocks: <?= h((string)count($blocks)) ?>
                    </span>
                </div>

                <div class="admin-tools-table-wrap">
                    <table class="admin-tools-table">
                        <thead>
                        <tr>
                            <th>ID</th>
                            <th>Key</th>
                            <th>Title</th>
                            <th>Type</th>
                            <th>Active</th>
                            <th>Sort</th>
                            <th>Updated</th>
                            <th>Actions</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if (!empty($blocks)) : ?>
                            <?php foreach ($blocks as $block) : ?>
                                <tr>
                                    <td>
                                        <strong>#<?= h((string)$block->id) ?></strong>
                                    </td>

                                    <td>
                                        <span class="admin-tools-key"><?= h((string)$block->block_key) ?></span>
                                    </td>

                                    <td>
                                        <strong><?= h((string)$block->title) ?></strong>
                                        <?php if (!empty($block->content)) : ?>
                                            <div class="admin-tools-muted">
                                                <?= h(mb_strimwidth(strip_tags((string)$block->content), 0, 90, '...')) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <span class="admin-tools-pill admin-tools-pill--brand">
                                            <?= h((string)($block->content_type ?? 'text')) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?php if (!empty($block->is_active)) : ?>
                                            <span class="admin-tools-status-yes">Yes</span>
                                        <?php else : ?>
                                            <span class="admin-tools-status-no">No</span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <strong><?= h((string)($block->sort_order ?? 0)) ?></strong>
                                    </td>

                                    <td>
                                        <?= h($block->modified ? $block->modified->format('Y-m-d H:i') : '') ?>
                                    </td>

                                    <td>
                                        <div class="admin-tools-actions-inline">
                                            <?= $this->Html->link(
                                                'Edit',
                                                ['action' => 'editContent', $block->id],
                                                ['class' => 'admin-tools-link admin-tools-link--edit']
                                            ) ?>

                                            <?= $this->Form->postLink(
                                                'Delete',
                                                ['action' => 'deleteContent', $block->id],
                                                [
                                                    'class' => 'admin-tools-link admin-tools-link--delete',
                                                    'confirm' => 'Are you sure you want to delete this content block?',
                                                ]
                                            ) ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else : ?>
                            <tr>
                                <td colspan="8" class="admin-tools-empty">
                                    No content blocks found.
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
