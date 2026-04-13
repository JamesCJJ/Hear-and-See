<?php
$isEdit = !empty($block->id);
$this->assign('title', $isEdit ? 'Edit Content Block' : 'Add Content Block');
?>
<div class="container" style="padding:2rem 0; max-width:900px;">
    <h1><?= $isEdit ? 'Edit Content Block' : 'Add Content Block' ?></h1>
    <p><?= $this->Html->link('← Back to CMS Content', ['action' => 'content']) ?></p>

    <?= $this->Form->create($block) ?>
    <?= $this->Form->control('block_key', ['label' => 'Block key (example: home.hero.title)']) ?>
    <?= $this->Form->control('title', ['label' => 'Admin title']) ?>
    <?= $this->Form->control('content_type', ['type' => 'select', 'options' => ['text' => 'Text', 'html' => 'HTML'], 'empty' => false]) ?>
    <?= $this->Form->control('sort_order', ['type' => 'number']) ?>
    <?= $this->Form->control('is_active', ['type' => 'checkbox']) ?>
    <?= $this->Form->control('content', ['type' => 'textarea', 'rows' => 10]) ?>
    <?= $this->Form->button($isEdit ? 'Save Changes' : 'Create Block', ['class' => 'button button-primary']) ?>
    <?= $this->Form->end() ?>
</div>
