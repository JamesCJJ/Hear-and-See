<?php
/**
 * @var \Cake\View\View $this
 * @var string $name
 * @var string $subject
 * @var string $message
 */
?>
<p>Hi <?= h($name) ?>,</p>

<p>Thanks for contacting Hear and See. We have received your message and will get back to you soon.</p>

<p><strong>Your subject:</strong> <?= h($subject) ?></p>

<p><strong>Your message:</strong></p>
<div><?= nl2br(h($message)) ?></div>

<p>Hear and See</p>
