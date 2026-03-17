<?php
/**
 * @var \App\View\AppView $this
 */
$pageTitle = $this->fetch('title') ?: 'Hear and See';
?>
<!DOCTYPE html>
<html lang="en-AU">
<head>
    <?= $this->Html->charset() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($pageTitle) ?></title>
    <meta name="description" content="Find open caption and English-subtitled cinema sessions in Australia with a clearer onboarding experience.">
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
</body>
</html>
