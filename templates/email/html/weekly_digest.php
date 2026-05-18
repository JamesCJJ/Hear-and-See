<?php
/**
 * @var \Cake\View\View $this
 * @var string $name
 * @var string $weekLabel
 * @var list<array<string, mixed>> $items
 * @var list<array<string, mixed>> $favouriteCinemas
 */
?>
<p>Hi <?= h($name) ?>,</p>

<p>Here is your Hear and See weekly digest for captioned sessions from <?= h($weekLabel) ?>.</p>

<?php if (!empty($items)) : ?>
    <h2>Upcoming matching sessions</h2>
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
<?php else : ?>
    <p>No matching captioned sessions were found for your saved movies or favourite cinemas this week.</p>
<?php endif; ?>

<?php if (!empty($favouriteCinemas)) : ?>
    <h2>Your favourite cinemas</h2>
    <ul>
        <?php foreach ($favouriteCinemas as $cinema) : ?>
            <li>
                <?= h((string)$cinema['name']) ?>
                <?php if (!empty($cinema['chain'])) : ?>
                    · <?= h((string)$cinema['chain']) ?>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<p>You can update your alert preferences from your Hear and See dashboard.</p>

<?php if (!empty($unsubscribeUrl)): ?>
    <hr style="border:none;border-top:1px solid #e5e7eb;margin:24px 0;">
    <p style="font-size:12px;color:#6b7280;margin:0;">
        Don't want this weekly?
        <a href="<?= h($unsubscribeUrl) ?>" style="color:#6b7280;">Unsubscribe in one click</a>.
    </p>
<?php endif; ?>
