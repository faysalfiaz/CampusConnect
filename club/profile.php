<?php
require_once __DIR__ . '/../includes/auth.php'; require_role('club');
$c = current_club(); $err = [];
if (is_post()) {
    csrf_check();
    $desc = post('description'); $cat = post('category');
    $name = post('name'); $email = strtolower(post('email'));
    if ($name === '' || mb_strlen($name) > 120) $err[] = 'Name is required (max 120 characters).';
    elseif ($name !== $c['name'] && val('SELECT id FROM clubs WHERE name=? AND id<>?', [$name, $c['id']])) $err[] = 'Another club or department already uses that name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err[] = 'Enter a valid official email.';
    elseif ($email !== $c['official_email'] && (val('SELECT id FROM clubs WHERE official_email=? AND id<>?', [$email, $c['id']]) || val("SELECT id FROM users WHERE email=? AND role='club' AND id<>?", [$email, $c['user_id']]))) $err[] = 'That email is already used by another account.';
    try { $logo = upload_file('logo', 'logos'); $cover = upload_file('cover', 'logos'); } catch (RuntimeException $ex) { $err[] = $ex->getMessage(); }
    if (!$err) {
        q('UPDATE clubs SET name=?, official_email=?, description=?, category=?, logo=COALESCE(?,logo), cover=COALESCE(?,cover) WHERE id=?', [$name, $email, $desc, $cat ?: null, $logo ?? null, $cover ?? null, $c['id']]);
        if ($email !== $c['official_email']) {
            q('UPDATE users SET email=? WHERE id=?', [$email, $c['user_id']]);
            q("UPDATE club_emails SET status='replaced' WHERE club_id=? AND status='verified'", [$c['id']]);
            q("INSERT INTO club_emails (club_id,email,status,decided_at,note) VALUES (?,?, 'verified', NOW(), 'Changed from profile')", [$c['id'], $email]);
            notify_admins('Official email changed', $name . ': ' . $c['official_email'] . ' → ' . $email, 'admin/club-emails.php');
        }
        if ($name !== $c['name']) notify_admins('Name changed', $c['name'] . ' → ' . $name, 'admin/clubs.php');
        log_activity('club_profile_updated'); flash('success', 'Profile saved.'); redirect('club/profile.php');
    }
}
$portal = 'club'; $title = 'Club Profile';
require __DIR__ . '/../includes/header.php';
foreach ($err as $x) echo '<div class="alert alert-danger py-2">' . e($x) . '</div>'; ?>
<div class="cover mb-3" <?= $c['cover'] ? 'style="background-image:url(' . e(url($c['cover'])) . ')"' : '' ?>></div>
<div class="card shadow-sm"><div class="card-body"><form method="post" enctype="multipart/form-data" class="row g-3"><?= csrf_field() ?>
 <div class="col-md-6"><label class="form-label">Name</label><input name="name" class="form-control" maxlength="120" value="<?= e($_POST['name'] ?? $c['name']) ?>" required></div>
 <div class="col-md-6"><label class="form-label">Official email</label><input type="email" name="email" class="form-control" value="<?= e($_POST['email'] ?? $c['official_email']) ?>" required><div class="form-text">This is also your login email.</div></div>
 <div class="col-md-6"><label class="form-label">Category</label><input name="category" class="form-control" value="<?= e($c['category']) ?>" placeholder="e.g. Technology"></div>
 <div class="col-12"><label class="form-label">Description</label><textarea name="description" rows="5" class="form-control"><?= e($c['description']) ?></textarea></div>
 <div class="col-md-6"><label class="form-label">Logo</label><input type="file" name="logo" accept="image/*" class="form-control"><?php if ($c['logo']): ?><img src="<?= url($c['logo']) ?>" height="50" class="mt-2 rounded" alt=""><?php endif; ?></div>
 <div class="col-md-6"><label class="form-label">Cover image</label><input type="file" name="cover" accept="image/*" class="form-control"></div>
 <div class="col-12"><button class="btn btn-accent">Save profile</button></div></form></div></div>
<?php require __DIR__ . '/../includes/footer.php';