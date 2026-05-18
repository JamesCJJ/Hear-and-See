<?php
/**
 * @var \Cake\View\View $this
 * @var string $name
 * @var string $weekLabel
 * @var list<array<string, mixed>> $items
 * @var list<array<string, mixed>> $favouriteCinemas
 */
?>
Hi <?= h($name) ?>,

Here is your Hear and See weekly digest for captioned sessions from <?= h($weekLabel) ?>.

<?php if (!empty($items)) : ?>
Upcoming matching sessions:

<?php foreach ($items as $item) : ?>
- <?= h((string)$item['movie_title']) ?>
  Cinema: <?= h((string)$item['cinema_name']) ?><?php if (!empty($item['cinema_chain'])) : ?> (<?= h((string)$item['cinema_chain']) ?>)<?php endif; ?>
  Time: <?= h((string)$item['session_date']) ?> at <?= h((string)$item['session_time']) ?>
  Caption: <?= h((string)$item['caption_type']) ?>
<?php if (!empty($item['booking_url'])) : ?>  Booking: <?= h((string)$item['booking_url']) ?>
<?php elseif (!empty($item['movie_url'])) : ?>  Movie: <?= h((string)$item['movie_url']) ?>
<?php endif; ?>
<?php endforeach; ?>
<?php else : ?>
No matching captioned sessions were found for your saved movies or favourite cinemas this week.
<?php endif; ?>

<?php if (!empty($favouriteCinemas)) : ?>
Your favourite cinemas:
<?php foreach ($favouriteCinemas as $cinema) : ?>
- <?= h((string)$cinema['name']) ?><?php if (!empty($cinema['chain'])) : ?> (<?= h((string)$cinema['chain']) ?>)<?php endif; ?>
<?php endforeach; ?>
<?php endif; ?>

You can update your alert preferences from your Hear and See dashboard.

<?php if (!empty($unsubscribeUrl)): ?>
---
Don't want this weekly? Unsubscribe in one click:
<?= $unsubscribeUrl ?>
<?php endif; ?>
