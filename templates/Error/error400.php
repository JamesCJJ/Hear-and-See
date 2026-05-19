<?php
/**
 * All 4xx errors (including 404 missing routes) use this template.
 *
 * @var \App\View\AppView $this
 * @var string $message
 * @var string $url
 * @var int $code
 * @var \Throwable $error
 * @var list<array<string, mixed>>|null $trace
 */

use Cake\Core\Configure;

$this->setLayout('error');

$code = (int)($code ?? 400);
$is404 = $code === 404;

if ($is404) {
    $this->assign('title', 'Page not found - Hear and See');
} else {
    $this->assign('title', 'Request error (' . $code . ') - Hear and See');
}
?>
<div class="error-panel">
    <p class="error-code" aria-hidden="true"><?= h((string)$code) ?></p>

    <?php if ($is404) : ?>
        <h1 class="error-title">We can’t find that page</h1>
        <p class="error-lead">
            The address might be mistyped, or the page may have moved. Captioned movie listings start from the home page.
        </p>
    <?php else : ?>
        <h1 class="error-title">We couldn’t complete that request</h1>
        <p class="error-lead">
            <?= h($message ?: 'Something went wrong with this request. Try again or return to the home page.') ?>
        </p>
    <?php endif; ?>

    <?php if (!empty($url)) : ?>
        <p class="error-url" role="note">
            <strong style="color:var(--text-main);">Requested:</strong> <?= $url ?>
        </p>
    <?php endif; ?>

    <div class="error-actions">
        <?= $this->Html->link('Go to home', '/', ['class' => 'button button-primary']) ?>
        <?= $this->Html->link('Browse movies', '/#now-showing', ['class' => 'button button-secondary']) ?>
        <?= $this->Html->link('Contact us', ['controller' => 'Contact', 'action' => 'index'], ['class' => 'button button-secondary']) ?>
    </div>

    <?php if (Configure::read('debug') && !empty($trace)) : ?>
        <details class="error-debug">
            <summary>Technical details (debug)</summary>
            <pre><?= h(print_r($trace, true)) ?></pre>
        </details>
    <?php endif; ?>
</div>
