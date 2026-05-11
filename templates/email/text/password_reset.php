<?php
/**
 * @var \Cake\View\View $this
 * @var string $name
 * @var string $resetUrl
 * @var string $expiresText
 */
?>
Hi <?= h($name) ?>,

We received a request to reset your Hear and See password.

Reset your password here:
<?= h($resetUrl) ?>

This link expires in <?= h($expiresText) ?>.

Not seeing this email? Check your spam folder. If you did not request this, you can safely ignore it.

Hear and See
