<?php
require_once __DIR__ . '/../includes/auth.php'; require_role('student');
$uid = user()['id']; $view = get('view') === 'removed' ? 'removed' : 'archived';
$ids = fn(string $type) => array_map('intval', array_column(rows("SELECT item_id FROM feed_hidden WHERE user_id=? AND item_type=? AND mode=?", [$uid, $type, $view === 'removed' ? 'removed' : 'archived']), 'item_id'));
$pids = $ids('post'); $eids = $ids('event'); $items = [];
if ($pids) {
    $in = implode(',', $pids);
    foreach (feed_posts(" AND p.id IN ($in)", [], $uid, 200) as $p) $items[] = ['t' => strtotime($p['published_at'] ?: $p['created_at']), 'post', $p];
}
if ($eids) {
    $in = implode(',', $eids);
    foreach (rows("SELECT e.*, c.name club_name, c.logo club_logo FROM events e JOIN clubs c ON c.id=e.club_id WHERE e.status='approved' AND e.id IN ($in)") as $ev) $items[] = ['t' => strtotime($ev['approved_at'] ?: $ev['created_at']), 'event', $ev];
}
usort($items, fn($a, $b) => $b['t'] <=> $a['t']);
$fmMode = 'hidden'; $portal = 'student'; $title = 'Archive';
require __DIR__ . '/../includes/header.php';
?>
<ul class="nav nav-pills mb-3">
  <li class="nav-item"><a class="nav-link <?= $view === 'archived' ? 'active' : '' ?>" href="?view=archived">Archived</a></li>
  <li class="nav-item"><a class="nav-link <?= $view === 'removed' ? 'active' : '' ?>" href="?view=removed">Removed</a></li>
</ul>
<div class="row"><div class="col-lg-8 col-xl-7">
<?php foreach ($items as $it) { if ($it[0] === 'post') { $p = $it[1]; include __DIR__ . '/../includes/post_card.php'; } else { $ev = $it[1]; include __DIR__ . '/../includes/event_card.php'; } } ?>
<?php if (!$items): ?><div class="empty"><i class="bi bi-archive"></i>Nothing here.</div><?php endif; ?>
</div></div>
<?php include __DIR__ . '/../includes/comment_forms.php'; require __DIR__ . '/../includes/footer.php';