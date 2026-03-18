<?php
/**
 * @var \App\View\AppView $this
 */

$this->assign('title', 'Login');
?>

<main id="main-content" class="auth-main">
    <div class="auth-container">
        <h1>Login</h1>

        <?= $this->Form->create() ?>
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
                ]) ?>
            </div>
        </fieldset>

        <div class="auth-actions">
            <?= $this->Form->button('Login', ['class' => 'button button-primary']) ?>
        </div>
        <?= $this->Form->end() ?>

        <p class="auth-alt">
            Don't have an account?
            <?= $this->Html->link('Register here', ['action' => 'register']) ?>
        </p>
    </div>
</main>

