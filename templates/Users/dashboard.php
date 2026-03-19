<?php
/**
 * @var \App\View\AppView $this
 * @var array $authUser
 */

$this->assign('title', 'Dashboard');
$this->append('css', $this->Html->css('auth'));
?>

<main id="main-content" class="auth-main">
    <div class="auth-container">
        <div class="auth-back">
            <?= $this->Html->link('← Back to Home', '/', ['class' => 'auth-back-link']) ?>
        </div>

        <h1>Welcome</h1>

        <p>You are logged in as <strong><?= h($authUser['email'] ?? 'Unknown') ?></strong>.</p>

        <p>This is a simple logged-in page. You can add more content here later.</p>

        <p>
            <?= $this->Html->link('Log out', ['action' => 'logout'], ['class' => 'button button-secondary']) ?>
        </p>
    </div>
</main>

