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
<p><strong>Name:</strong> <?= h($name) ?></p>
<p><strong>Email:</strong> <?= h($email) ?></p>
<?php if ($phone !== '') : ?>
    <p><strong>Phone:</strong> <?= h($phone) ?></p>
<?php endif; ?>
<p><strong>Subject:</strong> <?= h($subject) ?></p>
<hr>
<div><?= nl2br(h($message)) ?></div>
