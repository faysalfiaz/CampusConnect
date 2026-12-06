<?php
// Student: remove / archive / restore a post or event in their OWN feed.
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');
if (!is_post() || !user() || user()['role'] !== 'student') { http_response_code(403); echo '{"ok":false}'; exit; }
csrf_check();
$uid = user()['id']; $type = post('type'); $id = (int) post('id'); $act = post('action');
if (!in_array($type, ['post', 'event'], true) || !in_array($act, ['remove', 'archive', 'restore'], true) || !$id) { http_response_code(400); echo '{"ok":false}'; exit; }
$exists = $type === 'post' ? val('SELECT id FROM posts WHERE id=?', [$id]) : val('SELECT id FROM events WHERE id=?', [$id]);
if (!$exists) { http_response_code(404); echo '{"ok":false}'; exit; }
if ($act === 'restore') q('DELETE FROM feed_hidden WHERE user_id=? AND item_type=? AND item_id=?', [$uid, $type, $id]);
else q('INSERT INTO feed_hidden (user_id,item_type,item_id,mode) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE mode=VALUES(mode), created_at=NOW()', [$uid, $type, $id, $act === 'archive' ? 'archived' : 'removed']);
echo json_encode(['ok' => true, 'action' => $act]);