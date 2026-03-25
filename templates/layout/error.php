<?php
/**
 * Layout for HTTP error pages (4xx / 5xx).
 *
 * @var \App\View\AppView $this
 */
$liteUrl = 'https://hearandsee.com.au/';
$pageTitle = trim((string)$this->fetch('title'));
if ($pageTitle === '') {
    $pageTitle = 'Something went wrong – Hear and See';
}
?>
<!DOCTYPE html>
<html lang="en-AU">
<head>
    <?= $this->Html->charset() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($pageTitle) ?></title>
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#FAD02C">
    <?= $this->Html->meta('icon') ?>

    <?= $this->Html->css(['normalize.min', 'hearandsee-home', 'error-page']) ?>

    <?= $this->fetch('meta') ?>
    <?= $this->fetch('css') ?>
    <?= $this->fetch('script') ?>
</head>
<body class="site-body error-layout-body">
<a class="skip-link" href="#main-content">Skip to content</a>

<header class="error-site-header">
    <div class="container">
        <a href="<?= $this->Url->build('/') ?>" class="error-brand" aria-label="Hear and See home">
            <?= $this->Html->image('hearandsee_logo.png', [
                'alt' => 'Hear and See logo',
                'class' => 'error-brand-logo',
            ]) ?>
            <div class="error-brand-text">
                <span class="error-brand-name">HEAR AND SEE</span>
                <span class="error-brand-tag">Has Captions</span>
            </div>
        </a>
        <a class="error-header-link" href="<?= $this->Url->build('/') ?>">Back to home</a>
    </div>
</header>

<main id="main-content" class="error-main">
    <div class="container">
        <?= $this->fetch('content') ?>
    </div>
</main>

<footer class="error-site-footer">
    <div class="container">
        <p class="hs-footer-text" style="margin:0;">
            © <?= date('Y') ?> Hear and See ·
            <a href="<?= h($liteUrl) ?>" target="_blank" rel="noopener" style="color:inherit;">Current site</a>
        </p>
    </div>
</footer>
</body>
</html>
