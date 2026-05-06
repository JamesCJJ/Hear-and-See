<?php
/**
 * @var \Cake\View\View $this
 * @var string $name
 * @var string $email
 * @var string $subject
 * @var string $message
 * @var string $phone
 */
$phone = $phone ?? '';
?>
Name: <?= h($name) ?>

Email: <?= h($email) ?>

<?php if ($phone !== '') : ?>
    Phone: <?= h($phone) ?>

<?php endif; ?>
Subject: <?= h($subject) ?>

Message:
<?= h($message) ?>
