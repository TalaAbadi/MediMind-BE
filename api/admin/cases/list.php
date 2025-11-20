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
    c.started_at AS created_at,     -- ⭐ عوضنا created_at بـ started_at
    c.status,
    d.name      AS final_disease
  FROM consultations c
  JOIN patients p   ON p.id = c.patient_id
  LEFT JOIN users u ON u.id = c.doctor_id
  LEFT JOIN diseases d ON d.id = c.final_disease_id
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
    'patient_name'  => $r['patient_name'],
    'doctor_name'   => $r['doctor_name'] ?? '—',
    'created_at'    => $r['created_at'],   // ⭐ الآن يرسل started_at للأندرويد
    'status'        => $r['status'],
    'final_disease' => $r['final_disease'] ?? ''
  ];
}

echo json_encode(['ok'=>true,'rows'=>$rows], JSON_UNESCAPED_UNICODE);
