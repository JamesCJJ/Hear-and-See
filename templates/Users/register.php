<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\User $user
 */

$this->assign('title', 'Register');
?>

<main id="main-content" class="auth-main">
    <div class="auth-container">
        <h1>Create an account</h1>

        <?= $this->Form->create($user) ?>
        <fieldset>
            <div class="auth-field">
                <?= $this->Form->control('email', [
                    'label' => 'Email address',
                    'required' => true,
                ]) ?>
            </div>

            <div class="auth-field">
                <?= $this->Form->control('password', [
                    'label' => 'Password',
                    'required' => true,
                    'type' => 'password',
                ]) ?>
            </div>
        </fieldset>

        <div class="auth-actions">
            <?= $this->Form->button('Register', ['class' => 'button button-primary']) ?>
        </div>
        <?= $this->Form->end() ?>

        <p class="auth-alt">
            Already have an account?
            <?= $this->Html->link('Login instead', ['action' => 'login']) ?>
        </p>
    </div>
</main>

