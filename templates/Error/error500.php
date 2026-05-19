<?php
/**
 * @var \App\View\AppView $this
 * @var string $message
 * @var string $url
 * @var int $code
 * @var \Throwable|null $error
 * @var list<array<string, mixed>>|null $trace
 */

use Cake\Core\Configure;

$this->setLayout('error');
$this->assign('title', 'Something went wrong - Hear and See');
?>
<div class="error-panel">
    <p class="error-code" aria-hidden="true">500</p>
    <h1 class="error-title">Something went wrong on our side</h1>
    <p class="error-lead">
        We’re sorry - a server error stopped this page from loading. Please try again in a moment, or go back to the home page.
    </p>

    <?php if (!Configure::read('debug') && !empty($message)) : ?>
        <p class="error-lead" style="font-size:0.9rem;"><?= h($message) ?></p>
    <?php endif; ?>

    <div class="error-actions">
        <?= $this->Html->link('Go to home', '/', ['class' => 'button button-primary']) ?>
        <?= $this->Html->link('Try again', 'javascript:location.reload()', ['class' => 'button button-secondary']) ?>
        <?= $this->Html->link('Contact us', ['controller' => 'Contact', 'action' => 'index'], ['class' => 'button button-secondary']) ?>
    </div>

    <?php if (Configure::read('debug') && !empty($trace)) : ?>
        <details class="error-debug">
            <summary>Technical details (debug)</summary>
            <pre><?= h(print_r($trace, true)) ?></pre>
        </details>
    <?php endif; ?>
</div>
