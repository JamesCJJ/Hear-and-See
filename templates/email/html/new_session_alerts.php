<?php
/**
 * @var \Cake\View\View $this
 * @var string $name
 * @var list<array<string, mixed>> $items
 */
?>
<p>Hi <?= h($name) ?>,</p>

<p>New captioned sessions matching your Hear and See alert preferences are available.</p>

<?php foreach ($items as $item) : ?>
    <div style="margin:0 0 18px;padding:14px;border:1px solid #e5e7eb;border-radius:12px;">
        <p style="margin:0 0 6px;"><strong><?= h((string)$item['movie_title']) ?></strong></p>
        <p style="margin:0 0 6px;">
            <?= h((string)$item['cinema_name']) ?>
            <?php if (!empty($item['cinema_chain'])) : ?>
                · <?= h((string)$item['cinema_chain']) ?>
            <?php endif; ?>
        </p>
        <p style="margin:0 0 6px;">
            <?= h((string)$item['session_date']) ?> at <?= h((string)$item['session_time']) ?>
            · <?= h((string)$item['caption_type']) ?>
        </p>
        <?php if (!empty($item['booking_url'])) : ?>
            <p style="margin:0;"><a href="<?= h((string)$item['booking_url']) ?>">Open booking page</a></p>
        <?php elseif (!empty($item['movie_url'])) : ?>
            <p style="margin:0;"><a href="<?= h((string)$item['movie_url']) ?>">View movie page</a></p>
        <?php endif; ?>
    </div>
<?php endforeach; ?>

<p>You can update your alert preferences from your Hear and See dashboard.</p>
