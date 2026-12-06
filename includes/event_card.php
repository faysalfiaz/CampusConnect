<?php
// Renders one approved event as a feed item. Expects $ev (events row + club_name, club_logo), optional $fmMode.
$fmMode = $fmMode ?? 'feed'; $fmType = 'event'; $fmId = $ev['id'];
?>
<div class="card post-card mb-3 shadow-sm" id="event-<?= (int) $ev['id'] ?>">
  <div class="card-body pb-2">
    <div class="d-flex align-items-center gap-2 mb-2">
      <?php if ($ev['club_logo']): ?><img class="club-logo" src="<?= url($ev['club_logo']) ?>" alt=""><?php else: ?><span class="club-logo"><?= e(mb_substr($ev['club_name'], 0, 1)) ?></span><?php endif; ?>
      <div><a class="fw-semibold text-decoration-none" href="<?= url('student/clubs.php?id=' . (int) $ev['club_id']) ?>"><?= e($ev['club_name']) ?></a> <span class="badge bg-primary">Event</span>
        <div class="small text-muted"><?= dt($ev['approved_at'] ?: $ev['created_at']) ?><?= !empty($ev['category']) ? ' · ' . e($ev['category']) : '' ?></div></div>
      <?php include __DIR__ . '/feed_menu.php'; ?>
    </div>
    <h5><?= e($ev['title']) ?></h5>
    <p class="mb-2" style="white-space:pre-line"><?= e(mb_strimwidth((string) $ev['description'], 0, 280, '…')) ?></p>
    <p class="small text-muted mb-2"><i class="bi bi-calendar-event"></i> <?= dt($ev['event_date'], 'd M Y') ?> · <?= dt($ev['start_time'], 'h:i A') ?> – <?= dt($ev['end_time'], 'h:i A') ?> · <i class="bi bi-geo-alt"></i> <?= e($ev['venue']) ?></p>
  </div>
    <?php if ($ev['poster']): ?><img class="post-img" src="<?= url($ev['poster']) ?>" alt="Event poster" style="display:block;width:100%;height:auto;max-height:320px;object-fit:contain;background:rgba(127,127,127,.12)"><?php endif; ?>
  <div class="card-body pt-2"><a class="btn btn-sm btn-accent" href="<?= url('student/events.php?id=' . (int) $ev['id']) ?>">View details &amp; register</a></div>
</div>