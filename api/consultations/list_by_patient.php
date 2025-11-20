<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

require_once __DIR__ . '/../config/db.php'; // $mysqli

// يدعم form أو JSON
$req = $_POST;
if (empty($req)) {
  $raw = file_get_contents('php://input');
  $j = json_decode($raw, true);
  if (is_array($j)) $req = $j;
}

$patient_id = isset($req['patient_id']) ? trim((string)$req['patient_id']) : '';
if (!$patient_id || !ctype_digit($patient_id)) {
  http_response_code(400);
  echo json_encode(["ok"=>false, "error"=>"patient_id required"], JSON_UNESCAPED_UNICODE);
  exit;
}
$pid = (int)$patient_id;

try {
  // نقرأ من consultations2 مباشرة (الأعراض موجودة كنص في العمود symptoms)
  $sql = "SELECT id, created_at, symptoms, notes,
                 bp_sys, bp_dia, hr, rr, blood_sugar, temp_c, spo2
          FROM consultations2
          WHERE patient_id = ?
          ORDER BY created_at DESC, id DESC";
  $stmt = $mysqli->prepare($sql);
  $stmt->bind_param("i", $pid);
  $stmt->execute();
  $res = $stmt->get_result();

  $rows = [];
  while ($r = $res->fetch_assoc()) $rows[] = $r;
  $stmt->close();

  echo json_encode(["ok"=>true, "rows"=>$rows], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(["ok"=>false, "error"=>"EXCEPTION: ".$e->getMessage()], JSON_UNESCAPED_UNICODE);
}
