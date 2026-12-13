<?php
declare(strict_types=1);
/** @var array $poll */
$isDraft = ($poll['status'] ?? 'published') !== 'published';
$isClosed = is_poll_closed($poll);
$voteCount = (int) ($poll['vote_count'] ?? poll_total_votes((int) $poll['id']));
?>
<article class="poll-card<?= $isDraft ? ' is-draft' : '' ?>">
    <div class="card-top">
        <span class="badge <?= e(category_class((string) ($poll['category'] ?? 'General'))) ?>"><?= e($poll['category'] ?? 'General') ?></span>
        <?php if ($isDraft): ?><span class="badge badge-draft">Draft</span><?php endif; ?>
        <?php if ($isClosed): ?><span class="badge badge-closed">Closed</span><?php endif; ?>
    </div>
    <h3 class="poll-question">
        <a href="poll.php?id=<?= (int) $poll['id'] ?>"><?= $poll['question'] ?></a>
    </h3>
    <p class="poll-desc"><?= $poll['description'] ?></p>
    <div class="card-footer">
        <span class="card-votes">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 19V9M10 19V5M16 19v-7M22 19H2"/></svg>
            <?= number_format($voteCount) ?> <?= $voteCount === 1 ? 'vote' : 'votes' ?>
            <span aria-hidden="true">·</span>
            <?= e(time_ago($poll['created_at'] ?? null)) ?>
        </span>
        <a class="card-arrow" href="poll.php?id=<?= (int) $poll['id'] ?>" aria-label="Open poll">↗</a>
    </div>
</article>
