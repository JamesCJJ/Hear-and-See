<?php
/**
 * @var \Cake\View\View $this
 * @var string $name
 * @var list<array<string, mixed>> $items
 */
?>
Hi <?= h($name) ?>,

New captioned sessions matching your Hear and See alert preferences are available.

<?php foreach ($items as $item) : ?>
- <?= h((string)$item['movie_title']) ?>
  Cinema: <?= h((string)$item['cinema_name']) ?><?php if (!empty($item['cinema_chain'])) : ?> (<?= h((string)$item['cinema_chain']) ?>)<?php endif; ?>
  Time: <?= h((string)$item['session_date']) ?> at <?= h((string)$item['session_time']) ?>
  Caption: <?= h((string)$item['caption_type']) ?>
<?php if (!empty($item['booking_url'])) : ?>  Booking: <?= h((string)$item['booking_url']) ?>
<?php elseif (!empty($item['movie_url'])) : ?>  Movie: <?= h((string)$item['movie_url']) ?>
<?php endif; ?>
<?php endforeach; ?>

You can update your alert preferences from your Hear and See dashboard.
