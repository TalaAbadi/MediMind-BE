<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../config/db.php'; // يعرّف $mysqli

$pid = isset($_GET['patient_id']) ? (int)$_GET['patient_id'] : 0;
if ($pid <= 0) { http_response_code(400); echo json_encode(["ok"=>false,"error"=>"patient_id required"]); exit; }

try {
  // ALIAS للأسماء حتى تطابق ما يقرأه الأندرويد في MedicalHistoryActivity
  $sql = "SELECT id, full_name, age, gender,
                 hereditary_diseases AS hereditary,
                 drug_allergies     AS allergies,
                 created_at
          FROM patients
          WHERE id = ?";
  $stmt = $mysqli->prepare($sql);
  $stmt->bind_param("i", $pid);
  $stmt->execute();
  $res = $stmt->get_result();
  $row = $res->fetch_assoc();
  $stmt->close();

  if (!$row) { http_response_code(404); echo json_encode(["ok"=>false,"error"=>"patient not found"]); exit; }

  echo json_encode(["ok"=>true, "patient"=>$row], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(["ok"=>false, "error"=>"EXCEPTION: ".$e->getMessage()], JSON_UNESCAPED_UNICODE);
}
