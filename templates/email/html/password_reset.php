<?php
/**
 * @var \Cake\View\View $this
 * @var string $name
 * @var string $resetUrl
 * @var string $expiresText
 */
?>
<p>Hi <?= h($name) ?>,</p>

<p>We received a request to reset your Hear and See password.</p>

<p>
    <a href="<?= h($resetUrl) ?>" style="display:inline-block;padding:12px 18px;background:#f6ce28;color:#111827;text-decoration:none;border-radius:999px;font-weight:bold;">
        Reset my password
    </a>
</p>

<p>This link expires in <?= h($expiresText) ?>.</p>

<p>Not seeing this email? Check your spam folder. If you did not request this, you can safely ignore it.</p>

<p>Hear and See</p>
