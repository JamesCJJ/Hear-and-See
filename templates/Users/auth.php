<?php
/**
 * @var \App\View\AppView $this
 */

use Cake\Core\Configure;

$this->assign('title', 'Account');
$recaptchaSiteKey = (string)Configure::read('Recaptcha.siteKey', '');

$scopeFromQuery = (string)$this->request->getQuery('scope', '');
$scopeFromPost = (string)$this->request->getData('login_scope', '');
$isAdminLogin = $scopeFromQuery === 'admin' || $scopeFromPost === 'admin';

$this->append('script', '<script src="https://www.google.com/recaptcha/api.js" async defer></script>');
$this->append('css', $this->Html->css(['auth']));
?>

<main id="main-content" class="auth-page">
    <section class="auth-section">
        <div class="container">
            <div class="auth-shell">
                <div class="auth-card">
                    <div class="auth-back">
                        <?= $this->Html->link('← Back to Home', ['controller' => 'Pages', 'action' => 'display', 'home'], ['class' => 'auth-back-link']) ?>
                    </div>

                    <header class="auth-header">
                        <p class="eyebrow"><?= $isAdminLogin ? 'Admin' : 'Account' ?></p>
                        <h1><?= $isAdminLogin ? 'Admin login' : 'Sign in or create an account' ?></h1>
                        <p class="auth-intro">
                            <?= $isAdminLogin
                                ? 'Access the administration dashboard with an authorised admin account.'
                                : 'Access your account, create a new profile, or reset your password from one place.' ?>
                        </p>
                    </header>

                    <div class="auth-tabs" role="tablist" aria-label="Account options">
                        <a
                            href="#login-panel"
                            class="auth-tab is-active"
                            data-auth-tab="login"
                            role="tab"
                            aria-selected="true"
                        >
                            Login
                        </a>
                        <?php if (!$isAdminLogin) : ?>
                            <a
                                href="#register-panel"
                                class="auth-tab"
                                data-auth-tab="register"
                                role="tab"
                                aria-selected="false"
                            >
                                Register
                            </a>
                        <?php endif; ?>
                        <a
                            href="#forgot-panel"
                            class="auth-tab"
                            data-auth-tab="forgot"
                            role="tab"
                            aria-selected="false"
                        >
                            Forgot password
                        </a>
                    </div>

                    <!-- Login panel -->
                    <section id="login-panel" class="auth-panel is-active" data-auth-panel="login">
                        <h2><?= $isAdminLogin ? 'Admin login' : 'Login' ?></h2>

                        <?= $this->Form->create(null, [
                            'url' => ['controller' => 'Users', 'action' => 'auth'],
                            'class' => 'auth-form',
                        ]) ?>
                        <?= $this->Form->hidden('form_type', ['value' => 'login']) ?>
                        <?= $this->Form->hidden('login_scope', [
                            'value' => (string)$this->request->getQuery('scope', 'user'),
                        ]) ?>

                        <div class="auth-field">
                            <label for="login-email">Email address</label>
                            <input
                                type="email"
                                id="login-email"
                                name="email"
                                autocomplete="email"
                                required
                            >
                        </div>

                        <div class="auth-field">
                            <label for="login-password">Password</label>
                            <input
                                type="password"
                                id="login-password"
                                name="password"
                                autocomplete="current-password"
                                required
                            >
                        </div>

                        <?php if ($recaptchaSiteKey !== '') : ?>
                            <div class="auth-recaptcha">
                                <div class="g-recaptcha" data-sitekey="<?= h($recaptchaSiteKey) ?>"></div>
                            </div>
                        <?php endif; ?>

                        <div class="auth-actions">
                            <?= $this->Form->button($isAdminLogin ? 'Login as admin' : 'Login', ['class' => 'button button-primary auth-submit']) ?>
                        </div>

                        <p class="auth-helper">
                            Forgot your password?
                            <a href="#forgot-panel" data-auth-switch="forgot">Reset it</a>
                        </p>
                        <?= $this->Form->end() ?>
                    </section>

                    <?php if (!$isAdminLogin) : ?>
                        <!-- Register panel -->
                        <section id="register-panel" class="auth-panel" data-auth-panel="register" hidden>
                            <h2>Register</h2>

                            <?= $this->Form->create(null, [
                                'url' => ['controller' => 'Users', 'action' => 'auth'],
                                'class' => 'auth-form',
                            ]) ?>
                            <?= $this->Form->hidden('form_type', ['value' => 'register']) ?>

                            <div class="auth-field">
                                <label for="register-name">Full name</label>
                                <input
                                    type="text"
                                    id="register-name"
                                    name="name"
                                    autocomplete="name"
                                    required
                                >
                            </div>

                            <div class="auth-field">
                                <label for="register-email">Email address</label>
                                <input
                                    type="email"
                                    id="register-email"
                                    name="email"
                                    autocomplete="email"
                                    required
                                >
                            </div>

                            <div class="auth-field">
                                <label for="register-password">Password</label>
                                <input
                                    type="password"
                                    id="register-password"
                                    name="password"
                                    autocomplete="new-password"
                                    required
                                >
                            </div>

                            <?php if ($recaptchaSiteKey !== '') : ?>
                                <div class="auth-recaptcha">
                                    <div class="g-recaptcha" data-sitekey="<?= h($recaptchaSiteKey) ?>"></div>
                                </div>
                            <?php endif; ?>

                            <div class="auth-actions">
                                <?= $this->Form->button('Create account', ['class' => 'button button-primary auth-submit']) ?>
                            </div>
                            <?= $this->Form->end() ?>
                        </section>
                    <?php endif; ?>

                    <!-- Forgot password panel -->
                    <section id="forgot-panel" class="auth-panel" data-auth-panel="forgot" hidden>
                        <h2>Forgot password</h2>

                        <?= $this->Form->create(null, [
                            'url' => ['controller' => 'Users', 'action' => 'auth'],
                            'class' => 'auth-form',
                        ]) ?>
                        <?= $this->Form->hidden('form_type', ['value' => 'forgot']) ?>

                        <div class="auth-field">
                            <label for="forgot-email">Email address</label>
                            <input
                                type="email"
                                id="forgot-email"
                                name="email"
                                autocomplete="email"
                                required
                            >
                        </div>

                        <div class="auth-actions">
                            <?= $this->Form->button('Send reset link', ['class' => 'button button-primary auth-submit']) ?>
                        </div>
                        <?= $this->Form->end() ?>
                    </section>
                </div>
            </div>
        </div>
    </section>
</main>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const tabs = document.querySelectorAll('[data-auth-tab]');
        const panels = document.querySelectorAll('[data-auth-panel]');
        const switches = document.querySelectorAll('[data-auth-switch]');

        function activatePanel(name) {
            tabs.forEach(function (tab) {
                const active = tab.getAttribute('data-auth-tab') === name;
                tab.classList.toggle('is-active', active);
                tab.setAttribute('aria-selected', active ? 'true' : 'false');
            });

            panels.forEach(function (panel) {
                const active = panel.getAttribute('data-auth-panel') === name;
                panel.classList.toggle('is-active', active);
                panel.hidden = !active;
            });
        }

        tabs.forEach(function (tab) {
            tab.addEventListener('click', function (event) {
                event.preventDefault();
                activatePanel(tab.getAttribute('data-auth-tab'));
            });
        });

        switches.forEach(function (link) {
            link.addEventListener('click', function (event) {
                event.preventDefault();
                activatePanel(link.getAttribute('data-auth-switch'));
            });
        });
    });
</script>
