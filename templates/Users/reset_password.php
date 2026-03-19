<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\User $user
 */

$this->assign('title', 'Reset password');
$this->append('css', $this->Html->css('auth'));
?>

<main id="main-content" class="auth-main">
    <div class="auth-container">
        <div class="auth-back">
            <?= $this->Html->link('← Back to Home', '/', ['class' => 'auth-back-link']) ?>
        </div>

        <h1>Reset password</h1>

        <p>Choose a new password for your account.</p>

        <?= $this->Form->create($user) ?>
        <fieldset>
            <div class="auth-field">
                <?= $this->Form->control('password', [
                    'label' => 'New password',
                    'required' => true,
                    'type' => 'password',
                ]) ?>
            </div>
        </fieldset>

        <div class="auth-actions">
            <?= $this->Form->button('Save new password', ['class' => 'button button-primary']) ?>
        </div>
        <?= $this->Form->end() ?>
    </div>
</main>

