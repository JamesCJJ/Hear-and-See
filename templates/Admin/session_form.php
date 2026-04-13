<?php
$isEdit = !empty($session->id);
$this->assign('title', $isEdit ? 'Edit Session' : 'Add Session');
$defaultDate = !empty($session->session_date) ? $session->session_date->format('Y-m-d') : '';
$defaultTime = !empty($session->session_start) ? $session->session_start->format('H:i') : '';
?>
<div class="container" style="padding:2rem 0; max-width:900px;">
    <h1><?= $isEdit ? 'Edit Session' : 'Add Session' ?></h1>
    <p><?= $this->Html->link('← Back to Session Management', ['action' => 'sessions']) ?></p>

    <?= $this->Form->create($session) ?>
    <?= $this->Form->control('movie_id', ['type' => 'select', 'options' => $movies, 'empty' => 'Select movie']) ?>
    <?= $this->Form->control('cinema_source_id', ['type' => 'select', 'options' => $cinemas, 'empty' => 'Select cinema']) ?>
    <?= $this->Form->control('chain', ['value' => $session->chain ?? 'Event']) ?>
    <?= $this->Form->control('caption_type', ['label' => 'Caption type', 'placeholder' => 'Open Captions or Subtitles']) ?>
    <?= $this->Form->control('session_date', ['type' => 'date', 'value' => $defaultDate]) ?>
    <?= $this->Form->control('session_time', ['type' => 'time', 'value' => $defaultTime]) ?>
    <?= $this->Form->control('booking_url') ?>
    <?= $this->Form->control('is_accessible', ['type' => 'checkbox', 'checked' => (bool)($session->is_accessible ?? true)]) ?>
    <?= $this->Form->button($isEdit ? 'Save Changes' : 'Add Session', ['class' => 'button button-primary']) ?>
    <?= $this->Form->end() ?>
</div>
