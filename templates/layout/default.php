<?php
/**
 * @var \App\View\AppView $this
 */

$pageTitle = $this->fetch('title') ?: 'Hear and See';
$metaDescription = trim((string)$this->fetch('metaDescription'));
if ($metaDescription === '') {
    $metaDescription = 'Find open caption and English-subtitled cinema sessions in Australia with a softer, more accessible onboarding experience.';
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

    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css">

    <?= $this->Html->css(['normalize.min', 'hearandsee-home']) ?>

    <?= $this->fetch('meta') ?>
    <?= $this->fetch('css') ?>
    <?= $this->fetch('script') ?>
</head>
<body class="site-body">
<a class="skip-link" href="#main-content">Skip to content</a>

<?= $this->Flash->render() ?>
<?= $this->fetch('content') ?>

<script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.7/dist/gsap.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.7/dist/ScrollTrigger.min.js"></script>
<?= $this->Html->script('hearandsee-home') ?>
</body>
</html>
