<?php // Expects $fmType ('post'|'event'), $fmId, $fmMode ('feed' = Archive/Remove, 'hidden' = Restore). ?>
<div class="dropdown ms-auto">
  <button class="btn btn-sm btn-link text-muted p-0" data-bs-toggle="dropdown" aria-label="More options"><i class="bi bi-three-dots"></i></button>
  <ul class="dropdown-menu dropdown-menu-end">
  <?php if ($fmMode === 'feed'): ?>
    <li><a class="dropdown-item feed-hide" href="#" data-type="<?= e($fmType) ?>" data-id="<?= (int) $fmId ?>" data-action="archive"><i class="bi bi-archive"></i> Archive</a></li>
    <li><a class="dropdown-item feed-hide text-danger" href="#" data-type="<?= e($fmType) ?>" data-id="<?= (int) $fmId ?>" data-action="remove"><i class="bi bi-eye-slash"></i> Remove from my feed</a></li>
  <?php else: ?>
    <li><a class="dropdown-item feed-hide" href="#" data-type="<?= e($fmType) ?>" data-id="<?= (int) $fmId ?>" data-action="restore"><i class="bi bi-arrow-counterclockwise"></i> Restore to feed</a></li>
  <?php endif; ?>
  </ul>
</div>