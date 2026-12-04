<?php
require_once __DIR__ . '/includes/auth.php';
$u = user();
if (!$u) redirect('index.php');
$errors = [];
if (is_post()) {
    csrf_check();
    $cur = (string) ($_POST['current_password'] ?? ''); $new = (string) ($_POST['new_password'] ?? '');
    $hash = (string) val('SELECT password_hash FROM users WHERE id=?', [$u['id']]);
    if (!password_verify($cur, $hash)) $errors[] = 'Your current password is not correct.';
    elseif ($new === '') $errors[] = 'Please type a new password.';
    elseif ($new === $cur) $errors[] = 'The new password is the same as the old one.';
    else {
        q('UPDATE users SET password_hash=? WHERE id=?', [password_hash($new, PASSWORD_DEFAULT), $u['id']]);
        log_activity('password_changed', $u['email']);
        flash('success', 'Password changed. Use the new password next time you sign in.');
        redirect(home_for($u['role']));
    }
}
$portal = $u['role']; $title = 'Change Password';
require __DIR__ . '/includes/header.php'; ?>
<div class="row"><div class="col-lg-6 col-xl-5"><div class="card"><div class="card-body">
  <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post" autocomplete="off"><?= csrf_field() ?>
    <div class="mb-3"><label class="form-label">Current password</label><input type="password" name="current_password" class="form-control" required autocomplete="new-password"></div>
    <div class="mb-3"><label class="form-label">New password</label><input type="password" name="new_password" class="form-control" required autocomplete="new-password"></div>
    <button class="btn btn-accent">Save new password</button> <a class="btn btn-outline-secondary" href="<?= url(home_for($u['role'])) ?>">Cancel</a>
  </form>
  <p class="small text-muted mt-3 mb-0">Tip: use the eye icon to see what you type.</p>
</div></div></div></div>
<?php require __DIR__ . '/includes/footer.php';