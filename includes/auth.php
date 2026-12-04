<?php
require_once __DIR__ . '/functions.php';

/** Returns an error string, or null on success. Same message for unknown user / bad password. */
function attempt_login(string $role, string $email, string $password): ?string {
    $u = row('SELECT * FROM users WHERE email=? AND role=?', [strtolower($email), $role]);
    if (!$u) { password_verify($password, '$2y$10$usesomesillystringforsaltuQ4n1Y8y1i9b1v1w1x1y1z1A1B1C1D1E1F'); return 'Invalid email or password.'; }

    // Account is locked: refuse login
    if (!empty($u['locked_until']) && strtotime($u['locked_until']) > time()) {
        return 'Too many failed attempts. Try again after ' . LOCK_MINUTES . ' minutes.';
    }

    if (!password_verify($password, $u['password_hash'])) {
        $n = (int) $u['failed_attempts'] + 1;
        if ($n >= MAX_LOGIN_ATTEMPTS) {
            q('UPDATE users SET failed_attempts=0, locked_until=DATE_ADD(NOW(), INTERVAL ' . (int) LOCK_MINUTES . ' MINUTE) WHERE id=?', [$u['id']]);
        } else {
            q('UPDATE users SET failed_attempts=? WHERE id=?', [$n, $u['id']]);
        }
        return 'Invalid email or password.';
    }

    if ($u['status'] !== 'active') return 'This account is disabled. Contact the university admin.';
    if ($role === 'club' && !val("SELECT status FROM clubs WHERE user_id=?", [$u['id']])) return 'Club profile missing.';
    if ($role === 'club' && val("SELECT status FROM clubs WHERE user_id=?", [$u['id']]) !== 'active') return 'This club is disabled.';
    session_regenerate_id(true);
    $_SESSION['user'] = ['id' => (int) $u['id'], 'role' => $u['role'], 'email' => $u['email']];
    q('UPDATE users SET failed_attempts=0, locked_until=NULL, last_login_at=NOW() WHERE id=?', [$u['id']]);
    log_activity('login', $role, (int) $u['id']);
    return null;
}

/** Server-side gate for every protected page. */
function require_role(string $role): void {
    $u = user();
    if (!$u) redirect('auth/' .