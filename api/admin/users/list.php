<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../_guard.php';

if (!isset($mysqli) || !($mysqli instanceof mysqli) || $mysqli->connect_errno) {
  http_response_code(500);
  echo json_encode(['ok'=>false,'error'=>'DB not connected']); exit;
}

mysqli_set_charset($mysqli, 'utf8mb4');

$q = $mysqli->query("SELECT id,name,email,role,IFNULL(is_active,1) AS is_active FROM users ORDER BY id DESC");
if (!$q) {
  http_response_code(500);
  echo json_encode(['ok'=>false,'error'=>'Query failed: '.$mysqli->error]); exit;
}

$users = [];
while ($r = $q->fetch_assoc()) {
  $users[] = [
    'id'        => (int)$r['id'],
    'name'      => (string)$r['name'],
    'email'     => (string)$r['email'],
    'role'      => (string)$r['role'],
    'is_active' => (int)$r['is_active'],
  ];
}

echo json_encode(['ok'=>true,'users'=>$users], JSON_UNESCAPED_UNICODE);
