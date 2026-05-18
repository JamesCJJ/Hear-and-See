<?php
/**
 * @var \Cake\View\View $this
 * @var string $name
 * @var string $subject
 * @var string $bodyPlain
 * @var string|null $unsubscribeUrl
 */
?>
Hi <?= $name ?>,

<?= $bodyPlain ?>


---
You're receiving this because you're subscribed to Hear and See updates.
<?php if ($unsubscribeUrl): ?>Unsubscribe from broadcast emails: <?= $unsubscribeUrl ?><?php endif; ?>
