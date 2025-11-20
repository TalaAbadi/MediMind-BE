<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../_guard.php';

$id = (int)($_POST['user_id'] ?? 0);
if ($id <= 0) { http_response_code(400); echo json_encode(['ok'=>false,'error'=>'Missing user_id']); exit; }

$q = $mysqli->query("SELECT is_active FROM users WHERE id=$id");
if (!$r = $q->fetch_assoc()){ http_response_code(404); echo json_encode(['ok'=>false,'error'=>'User not found']); exit; }

$new = ($r['is_active'] ?? 1) ? 0 : 1;
$stmt = $mysqli->prepare("UPDATE users SET is_active=? WHERE id=?");
$stmt->bind_param('ii', $new, $id);
if (!$stmt->execute()){ http_response_code(500); echo json_encode(['ok'=>false,'error'=>'Update failed']); exit; }

echo json_encode(['ok'=>true,'user_id'=>$id,'is_active'=>$new], JSON_UNESCAPED_UNICODE);
