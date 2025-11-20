<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

function respond($ok,$data=[],$code=200){
  http_response_code($code);
  echo json_encode($ok ? ['ok'=>true]+$data : ['ok'=>false]+$data, JSON_UNESCAPED_UNICODE);
  exit;
}

require_once __DIR__ . '/../config/db.php';  // يُعرّف $mysqli
if (!isset($mysqli) || !($mysqli instanceof mysqli)) {
  respond(false, ['error'=>'DB not connected'], 500);
}
$mysqli->set_charset('utf8mb4');

// قراءة POST/JSON
$req = $_POST;
if (empty($req)) {
  $raw = file_get_contents('php://input');
  $j = json_decode($raw, true);
  if (is_array($j)) $req = $j;
}
$patient_id = isset($req['patient_id']) ? trim((string)$req['patient_id']) : '';
if (!$patient_id || !ctype_digit($patient_id)) {
  respond(false, ['error'=>'patient_id required'], 400);
}
$pid = (int)$patient_id;

// 1) معلومات المريض من جدول patients
// عدّلي أسماء الأعمدة حسب سكيمتك الفعلية
$patient = null;
$stmt = $mysqli->prepare("SELECT id, full_name, age, gender, genetic_diseases, drug_allergies, blood_type 
                          FROM patients WHERE id = ?");
$stmt->bind_param("i", $pid);
$stmt->execute();
$res = $stmt->get_result();
if ($row = $res->fetch_assoc()) {
  $patient = $row;
}
$stmt->close();

if (!$patient) {
  respond(false, ['error'=>'patient not found', 'patient_id'=>$pid], 404);
}

// 2) الاستشارات السابقة من consultations2
$consultations = [];
$stmt = $mysqli->prepare("SELECT id, patient_id, bp_sys, bp_dia, hr, rr, blood_sugar, temp_c, spo2, symptoms, notes, created_at
                          FROM consultations2
                          WHERE patient_id = ?
                          ORDER BY created_at DESC, id DESC");
$stmt->bind_param("i", $pid);
$stmt->execute();
$res = $stmt->get_result();
while ($r = $res->fetch_assoc()) {
  $consultations[] = $r;
}
$stmt->close();

respond(true, [
  'patient' => $patient,
  'consultations' => $consultations,
  'count' => count($consultations),
]);
