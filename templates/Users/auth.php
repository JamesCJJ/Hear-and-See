<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\User $user
 * @var string $mode
 */

use Cake\Core\Configure;

$this->assign('title', 'Account');
$recaptchaSiteKey = (string)Configure::read('Recaptcha.siteKey', '');
$this->append('script', '<script src="https://www.google.com/recaptcha/api.js" async defer></script>');
$this->append('css', $this->Html->css('auth'));
?>

<main id="main-content" class="auth-main">
    <div class="auth-container">
        <div class="auth-back">
            <?= $this->Html->link('← Back to Home', '/', ['class' => 'auth-back-link']) ?>
        </div>

        <h1>Account</h1>

        <div class="auth-tabs">
            <?= $this->Html->link(
                'Login',
                ['action' => 'auth', '?' => ['mode' => 'login']],
                ['class' => $mode === 'login' ? 'auth-tab auth-tab-active' : 'auth-tab']
            ) ?>
            <?= $this->Html->link(
                'Register',
                ['action' => 'auth', '?' => ['mode' => 'register']],
                ['class' => $mode === 'register' ? 'auth-tab auth-tab-active' : 'auth-tab']
            ) ?>
            <?= $this->Html->link(
                'Forgot password',
                ['action' => 'auth', '?' => ['mode' => 'forgot']],
                ['class' => $mode === 'forgot' ? 'auth-tab auth-tab-active' : 'auth-tab']
            ) ?>
        </div>

        <?php if ($mode === 'register') : ?>
            <h2>Create an account</h2>
            <?= $this->Form->create($user) ?>
            <?= $this->Form->hidden('form_type', ['value' => 'register']) ?>
            <fieldset>
                <div class="auth-field">
                    <?= $this->Form->control('name', [
                        'label' => 'Name',
                        'required' => true,
                    ]) ?>
                </div>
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
            <div class="auth-recaptcha">
                <div class="g-recaptcha" data-sitekey="<?= h($recaptchaSiteKey) ?>"></div>
            </div>
            <div class="auth-actions">
                <?= $this->Form->button('Register', ['class' => 'button button-primary']) ?>
            </div>
            <?= $this->Form->end() ?>

        <?php elseif ($mode === 'forgot') : ?>
            <h2>Forgot password</h2>
            <p>Enter your email and we will generate a reset link.</p>
            <?= $this->Form->create() ?>
            <?= $this->Form->hidden('form_type', ['value' => 'forgot']) ?>
            <fieldset>
                <div class="auth-field">
                    <?= $this->Form->control('email', [
                        'label' => 'Email address',
                        'required' => true,
                    ]) ?>
                </div>
            </fieldset>
            <div class="auth-actions">
                <?= $this->Form->button('Generate reset link', ['class' => 'button button-primary']) ?>
            </div>
            <?= $this->Form->end() ?>

        <?php else : ?>
            <h2>Login</h2>
            <?= $this->Form->create() ?>
            <?= $this->Form->hidden('form_type', ['value' => 'login']) ?>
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
            <div class="auth-recaptcha">
                <div class="g-recaptcha" data-sitekey="<?= h($recaptchaSiteKey) ?>"></div>
            </div>
            <div class="auth-actions">
                <?= $this->Form->button('Login', ['class' => 'button button-primary']) ?>
            </div>
            <?= $this->Form->end() ?>

            <p class="auth-alt">
                Forgot your password?
                <?= $this->Html->link('Reset it', ['action' => 'auth', '?' => ['mode' => 'forgot']]) ?>
            </p>
        <?php endif; ?>
    </div>
</main>

