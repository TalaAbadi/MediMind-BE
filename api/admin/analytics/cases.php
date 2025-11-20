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

$sql = "
  SELECT
    c.id,
    p.full_name AS patient_name,
    u.name      AS doctor_name,
    c.created_at,
    c.status,                               -- مثلاً 'open' / 'closed'
    d.name      AS final_disease            -- لو عندك chosen_disease_id
  FROM consultations c
  JOIN patients p   ON p.id = c.patient_id
  LEFT JOIN users u ON u.id = c.doctor_id
  LEFT JOIN diseases d ON d.id = c.chosen_disease_id
  ORDER BY c.id DESC
";

$q = $mysqli->query($sql);
if (!$q) {
  http_response_code(500);
  echo json_encode(['ok'=>false,'error'=>'Query failed: '.$mysqli->error]); exit;
}

$rows = [];
while ($r = $q->fetch_assoc()) {
  $rows[] = [
    'id'            => (int)$r['id'],
    'patient_name'  => (string)$r['patient_name'],
    'doctor_name'   => (string)($r['doctor_name'] ?? '—'),
    'created_at'    => (string)($r['created_at'] ?? ''),
    'status'        => (string)($r['status'] ?? 'open'),
    'final_disease' => (string)($r['final_disease'] ?? '')
  ];
}

echo json_encode(['ok'=>true,'rows'=>$rows], JSON_UNESCAPED_UNICODE);
