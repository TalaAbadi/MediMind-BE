<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

ini_set('display_errors', '0');
error_reporting(E_ALL);

function respond($ok, $data = [], $code = 200) {
  http_response_code($code);
  echo json_encode($ok ? ['ok'=>true]+$data : ['ok'=>false]+$data, JSON_UNESCAPED_UNICODE);
  exit;
}

require_once __DIR__.'/../config/db.php';
if (!isset($mysqli) || !($mysqli instanceof mysqli)) respond(false, ['error'=>'DB not connected'], 500);
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$mysqli->set_charset('utf8mb4');

$cid  = isset($_POST['consultation_id']) ? (int)$_POST['consultation_id'] : 0;
$did  = isset($_POST['chosen_disease_id']) ? (int)$_POST['chosen_disease_id'] : 0;

if ($cid <= 0 || $did <= 0)
  respond(false, ['error'=>'consultation_id and chosen_disease_id are required'], 400);

try {
  // تأكد أن الاستشارة موجودة
  $chk = $mysqli->prepare("SELECT id FROM consultations WHERE id=?");
  $chk->bind_param("i", $cid);
  $chk->execute();
  $res = $chk->get_result();
  if ($res->num_rows == 0) respond(false, ['error'=>'Consultation not found']);
  $chk->close();

  // حدّث المرض النهائي وحالة الحالة
  $u = $mysqli->prepare("UPDATE consultations SET final_disease_id=?, status='closed', ended_at=NOW() WHERE id=?");
  $u->bind_param("ii", $did, $cid);
  $u->execute();
  $u->close();

  respond(true, ['consultation_id'=>$cid, 'final_disease_id'=>$did]);

} catch (Throwable $e) {
  respond(false, ['error'=>'Server error: '.$e->getMessage()], 500);
}
