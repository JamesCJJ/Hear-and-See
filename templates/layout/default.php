<?php
/**
 * @var \App\View\AppView $this
 */

$pageTitle = $this->fetch('title') ?: 'Hear and See';
$metaDescription = trim((string)$this->fetch('metaDescription'));
$liteUrl = 'https://hearandsee.com.au/';

if ($metaDescription === '') {
    $metaDescription = 'Browse captioned movies through a more visual and accessible Hear and See experience.';
}
?>
<!DOCTYPE html>
<html lang="en-AU">
<head>
    <?= $this->Html->charset() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($pageTitle) ?></title>
    <meta name="description" content="<?= h($metaDescription) ?>">
    <meta name="theme-color" content="#FAD02C">
    <?= $this->Html->meta('icon') ?>

    <?= $this->Html->css(['normalize.min', 'hearandsee-home']) ?>

    <?= $this->fetch('meta') ?>
    <?= $this->fetch('css') ?>
    <?= $this->fetch('script') ?>
</head>
<body class="site-body">
<a class="skip-link" href="#main-content">Skip to content</a>

<?= $this->Flash->render() ?>
<?= $this->fetch('content') ?>

<footer class="hs-site-footer" aria-label="Site footer">
    <div class="container">
        <div class="hs-site-footer-inner">
            <div class="hs-footer-copy">
                <span class="hs-footer-badge">Hear and See</span>
                <p class="hs-footer-text">
                    © 2026 HEAR AND SEE - HAS CAPTIONS. Proudly powered by Sydney.
                </p>
            </div>

            <nav class="hs-footer-links" aria-label="Footer links">
                <a href="<?= $this->Url->build('/') ?>#featured">Featured</a>
                <?= $this->Html->link('Contact', ['controller' => 'Contact', 'action' => 'index']) ?>
                <a href="<?= h($liteUrl) ?>" target="_blank" rel="noopener">Lite version</a>
            </nav>
        </div>
    </div>
</footer>

<?= $this->Html->script('hearandsee-home') ?>
</body>
</html>
