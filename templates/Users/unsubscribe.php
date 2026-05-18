<?php
/**
 * @var \App\View\AppView $this
 * @var bool   $ok
 * @var string $reason       // when ok = false
 * @var string $channel      // when ok = true
 * @var string $channelLabel // when ok = true
 */
$this->assign('title', $ok ? 'Unsubscribed' : 'Unsubscribe link expired');
?>
<div class="ca-container" style="max-width:560px;margin:48px auto;padding:24px;">
    <?php if ($ok): ?>
        <h1 style="font-size:1.5rem;margin-bottom:12px;">You've been unsubscribed.</h1>
        <p style="color:#374151;line-height:1.5;">
            We've turned off <strong><?= h($channelLabel) ?></strong> for your account.
            You may still receive transactional emails (password resets, contact-form confirmations) — those aren't promotional and aren't covered by this link.
        </p>
        <p style="color:#374151;line-height:1.5;margin-top:16px;">
            Changed your mind? You can re-enable notifications any time from
            <a href="/dashboard#alerts">your alert preferences</a> when signed in.
        </p>
    <?php else: ?>
        <h1 style="font-size:1.5rem;margin-bottom:12px;">This link no longer works.</h1>
        <p style="color:#374151;line-height:1.5;"><?= h($reason) ?></p>
        <p style="color:#374151;line-height:1.5;margin-top:16px;">
            You can also manage every email category from
            <a href="/dashboard#alerts">your alert preferences</a> after signing in.
        </p>
    <?php endif; ?>
</div>
