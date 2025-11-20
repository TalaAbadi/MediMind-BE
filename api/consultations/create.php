<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

function respond($ok, $data = [], $code = 200) {
  http_response_code($code);
  echo json_encode($ok ? ['ok'=>true]+$data : ['ok'=>false]+$data, JSON_UNESCAPED_UNICODE);
  exit;
}

require_once __DIR__ . '/../config/db.php';
if (!isset($mysqli) || !($mysqli instanceof mysqli)) respond(false, ['error'=>'DB not connected'], 500);
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$mysqli->set_charset('utf8mb4');

/* ---- استلام المدخلات (يدعم JSON أو POST) ---- */
$req = $_POST;
if (empty($req)) {
  $raw = file_get_contents('php://input');
  $j = json_decode($raw, true);
  if (is_array($j)) $req = $j;
}

$patient_id  = (int)($req['patient_id'] ?? 0);
$doctor_id   = isset($req['doctor_id']) ? (int)$req['doctor_id'] : null; // اختياري
$notes       = trim((string)($req['notes'] ?? ''));
$symptomsCsv = trim((string)($req['symptoms'] ?? ''));

$bp_sys = isset($req['bp_sys']) ? (int)$req['bp_sys'] : null;
$bp_dia = isset($req['bp_dia']) ? (int)$req['bp_dia'] : null;
$hr     = isset($req['hr'])     ? (int)$req['hr']     : null;
$rr     = isset($req['rr'])     ? (int)$req['rr']     : null;
$bs     = isset($req['blood_sugar']) ? (int)$req['blood_sugar'] : null;
$temp_c = isset($req['temp_c']) ? (float)$req['temp_c'] : null;
$spo2   = isset($req['spo2'])   ? (int)$req['spo2']   : null;

if ($patient_id <= 0) respond(false, ['error'=>'patient_id required'], 400);

$mysqli->begin_transaction();
try {
  /* ---- 1) إدراج الاستشارة في consultations ---- */
  if ($doctor_id === null) {
    $sqlC = "INSERT INTO consultations
             (patient_id, started_at, ended_at, notes, final_disease_id, status)
             VALUES (?, NOW(), NULL, ?, NULL, 'open')";
    $stC = $mysqli->prepare($sqlC);
    $stC->bind_param("is", $patient_id, $notes);
  } else {
    $sqlC = "INSERT INTO consultations
             (patient_id, doctor_id, started_at, ended_at, notes, final_disease_id, status)
             VALUES (?, ?, NOW(), NULL, ?, NULL, 'open')";
    $stC = $mysqli->prepare($sqlC);
    $stC->bind_param("iis", $patient_id, $doctor_id, $notes);
  }
  $stC->execute();
  $consultation_id = $stC->insert_id;
  $stC->close();

  /* ---- 2) تخزين الأعراض في consultation_symptoms ---- */
  if ($symptomsCsv !== '') {
    $syms = array_filter(array_map(fn($s)=>trim(mb_strtolower($s)), explode(',', $symptomsCsv)));
    if ($syms) {
      $stS = $mysqli->prepare("INSERT INTO consultation_symptoms (consultation_id, symptom) VALUES (?, ?)");
      foreach ($syms as $s) {
        $stS->bind_param("is", $consultation_id, $s);
        $stS->execute();
      }
      $stS->close();
    }
  }

  /* ---- 3) تخزين العلامات الحيوية في vitals (أسماء أعمدتك) ---- */
  $sqlV = "INSERT INTO vitals
           (consultation_id, sys_bp, dia_bp, heart_rate, resp_rate, blood_sugar, temperature, spo2, measured_at)
           VALUES (?,?,?,?,?,?,?,?, NOW())";
  $stV = $mysqli->prepare($sqlV);
  // 6 أعداد صحيحة + 1 عشري + 1 صحيح => "iiiiiidi"
  $stV->bind_param("iiiiiidi",
    $consultation_id, $bp_sys, $bp_dia, $hr, $rr, $bs, $temp_c, $spo2
  );
  $stV->execute();
  $stV->close();

  $mysqli->commit();

  /* ---- 4) الرد للأندرويد بالشكل المتوقع ---- */
  respond(true, ['consultation_id' => (int)$consultation_id]);

} catch (Throwable $e) {
  $mysqli->rollback();
  respond(false, ['error' => 'DB error: '.$e->getMessage()], 500);
}
