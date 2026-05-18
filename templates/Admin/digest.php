<?php
/**
 * @var \App\View\AppView $this
 * @var int    $recipientCount
 * @var string $subject
 * @var string $body
 */
$this->assign('title', 'Compose digest broadcast');
$gridonly = $this->request->getQuery('gridonly') === '1';
?>
<?php if (!$gridonly): ?>
<div class="ca-container" style="max-width:780px;margin:24px auto;padding:0 16px;">
<?php endif; ?>

    <header style="margin-bottom:18px;">
        <h1 style="font-size:1.5rem;margin:0 0 6px;">Compose digest broadcast</h1>
        <p style="margin:0;color:#374151;">
            Send a one-off message to everyone currently subscribed to the weekly digest.
            Currently <strong><?= $recipientCount ?></strong> active <?= $recipientCount === 1 ? 'recipient' : 'recipients' ?>.
            Every email carries a one-click unsubscribe link, as required.
        </p>
    </header>

    <?= $this->Flash->render() ?>

    <form method="post" action="<?= $this->Url->build('/admin/digest/send') ?>"
          onsubmit="document.querySelectorAll('button[type=submit]').forEach(b=>b.disabled=true);">
        <div style="display:flex;flex-direction:column;gap:14px;">
            <label style="display:flex;flex-direction:column;gap:6px;">
                <span style="font-weight:600;">Subject</span>
                <input type="text"
                       name="subject"
                       value="<?= h($subject) ?>"
                       required
                       maxlength="180"
                       placeholder="What's new this week at Hear and See"
                       style="padding:10px 12px;border:1px solid #d1d5db;border-radius:8px;font-size:0.95rem;">
            </label>

            <label style="display:flex;flex-direction:column;gap:6px;">
                <span style="font-weight:600;">Body</span>
                <textarea name="body"
                          rows="12"
                          required
                          placeholder="Plain text. Blank line = new paragraph, single newline = line break.&#10;&#10;The unsubscribe footer is added automatically — don't include your own."
                          style="padding:10px 12px;border:1px solid #d1d5db;border-radius:8px;font-size:0.95rem;font-family:inherit;line-height:1.45;"><?= h($body) ?></textarea>
                <small style="color:#6b7280;">Plain text only. Markdown / HTML isn't rendered — &lt;p&gt; tags would appear literally. Use blank lines for paragraphs.</small>
            </label>

            <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:6px;">
                <button type="submit"
                        name="preview"
                        value="1"
                        style="padding:10px 16px;border-radius:8px;border:1px solid #d1d5db;background:#fff;color:#374151;font-weight:600;cursor:pointer;">
                    Send preview to me
                </button>
                <button type="submit"
                        style="padding:10px 16px;border-radius:8px;border:1px solid #1d4ed8;background:#1d4ed8;color:#fff;font-weight:700;cursor:pointer;"
                        onclick="return confirm('Send this broadcast to all <?= $recipientCount ?> subscribers?');">
                    Send to all <?= $recipientCount ?> subscribers
                </button>
            </div>

            <p style="margin:0;color:#6b7280;font-size:0.85rem;">
                Re-submitting the same subject+body within 5 minutes is blocked as a duplicate. Change the subject or wait if you genuinely want to send twice.
            </p>
        </div>
    </form>

<?php if (!$gridonly): ?>
</div>
<?php endif; ?>
