<?php
/**
 * @var \Cake\View\View $this
 * @var string $name
 * @var string $subject
 * @var string $bodyHtml
 * @var string|null $unsubscribeUrl
 */
?>
<p style="margin:0 0 16px;">Hi <?= h($name) ?>,</p>

<?= $bodyHtml ?>

<hr style="border:none;border-top:1px solid #e5e7eb;margin:24px 0;">

<p style="font-size:12px;color:#6b7280;margin:0;">
    You're receiving this because you're subscribed to Hear and See email updates.
    <?php if ($unsubscribeUrl): ?>
        <a href="<?= h($unsubscribeUrl) ?>" style="color:#6b7280;">Unsubscribe from broadcast emails</a>.
    <?php endif; ?>
</p>
