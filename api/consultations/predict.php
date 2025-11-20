<?php
// consultations/predict.php

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

// لا تطبع تحذيرات/أخطاء كـ HTML
ini_set('display_errors', '0');
error_reporting(E_ALL);

function respond($ok, $data = [], $code = 200) {
  http_response_code($code);
  echo json_encode($ok ? ['ok'=>true] + $data : ['ok'=>false] + $data, JSON_UNESCAPED_UNICODE);
  exit;
}

require_once __DIR__ . '/../config/db.php';
if (!isset($mysqli) || !($mysqli instanceof mysqli)) respond(false, ['error'=>'DB not connected'], 500);
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$mysqli->set_charset('utf8mb4');

// ===== inputs =====
$cid   = isset($_POST['consultation_id']) ? (int)$_POST['consultation_id'] : 0;
$top_k = isset($_POST['top_k']) ? max(1, (int)$_POST['top_k']) : 3;
// $force = isset($_POST['force']) ? (bool)$_POST['force'] : false; // إن احتجتها لاحقًا

if ($cid <= 0) respond(false, ['error'=>'consultation_id required'], 400);

try {
  // 1) جلب الأعراض المرتبطة بالاستشارة (lower/trim)
  $syms = [];
  $q = $mysqli->prepare("SELECT LOWER(TRIM(symptom)) AS s FROM consultation_symptoms WHERE consultation_id = ?");
  $q->bind_param("i", $cid);
  $q->execute();
  $r = $q->get_result();
  while ($row = $r->fetch_assoc()) $syms[] = $row['s'];
  $q->close();

  if (!$syms) {
    respond(true, ['consultation_id'=>$cid, 'candidates'=>[], 'message'=>'No symptoms for this consultation.']);
  }

  // 2) تحويل الأعراض إلى IDs من symptom_vocabulary
  $place = implode(',', array_fill(0, count($syms), '?'));
  $types = str_repeat('s', count($syms));
  $st = $mysqli->prepare("SELECT id FROM symptom_vocabulary WHERE LOWER(symptom) IN ($place)");
  $st->bind_param($types, ...$syms);
  $st->execute();
  $res = $st->get_result();
  $sids = [];
  while ($row = $res->fetch_assoc()) $sids[] = (int)$row['id'];
  $st->close();

  if (!$sids) {
    respond(true, ['consultation_id'=>$cid, 'candidates'=>[], 'message'=>'Symptoms not found in vocabulary.']);
  }

  // 3) حساب التطابقات واحتمال كل مرض
  // ملاحظة: اسم جدول الربط لديك disease_symptom
  $place2 = implode(',', array_fill(0, count($sids), '?'));
  $types2 = str_repeat('i', count($sids)) . 'i';  // + i للـ LIMIT
  $sql = "
    SELECT
      d.id   AS disease_id,
      d.name AS disease_name,
      d.description AS disease_desc,
      COUNT(*) AS matches,
      (SELECT COUNT(*) FROM disease_symptom ds2 WHERE ds2.disease_id = d.id) AS total_syms
    FROM disease_symptom ds
    JOIN diseases d ON d.id = ds.disease_id
    WHERE ds.symptom_id IN ($place2)
    GROUP BY d.id, d.name, d.description
    HAVING COUNT(*) > 0
    ORDER BY
      (COUNT(*) / NULLIF((SELECT COUNT(*) FROM disease_symptom ds2 WHERE ds2.disease_id = d.id), 0)) DESC,
      COUNT(*) DESC,
      d.name ASC
    LIMIT ?";

  $params = array_merge($sids, [$top_k]);
  $st2 = $mysqli->prepare($sql);
  $st2->bind_param($types2, ...$params);
  $st2->execute();
  $res2 = $st2->get_result();

  $cands = [];
  while ($row = $res2->fetch_assoc()) {
    $matches = (int)$row['matches'];
    $total   = max(1, (int)$row['total_syms']);
    $prob    = $matches / $total;

    $cands[] = [
      'disease_id'  => (int)$row['disease_id'],
      'name'        => (string)$row['disease_name'],
      'description' => (string)$row['disease_desc'],
      'matches'     => $matches,
      'total_syms'  => $total,
      'probability' => $prob
    ];
  }
  $st2->close();

  // 4) جلب الاحترازات من جدول precautions (العمود اسمه `text`)
  if ($cands) {
    $ids = array_column($cands, 'disease_id');
    $place3 = implode(',', array_fill(0, count($ids), '?'));
    $types3 = str_repeat('i', count($ids));
    $sqlP = "
      SELECT disease_id, TRIM(COALESCE(`text`, '')) AS precaution
      FROM precautions
      WHERE disease_id IN ($place3)
      ORDER BY disease_id ASC, id ASC";
    $st3 = $mysqli->prepare($sqlP);
    $st3->bind_param($types3, ...$ids);
    $st3->execute();
    $rp = $st3->get_result();

    $precByDisease = [];
    while ($row = $rp->fetch_assoc()) {
      $d = (int)$row['disease_id'];
      $t = (string)$row['precaution'];
      if ($t === '') continue;
      if (!isset($precByDisease[$d])) $precByDisease[$d] = [];
      $precByDisease[$d][] = $t;
    }
    $st3->close();

    foreach ($cands as &$c) {
      $did = $c['disease_id'];
      $c['precautions'] = $precByDisease[$did] ?? [];
    }
    unset($c);
  }

  // 5) إضافة rank_no وإرجاع النتيجة
  $rank = 1;
  foreach ($cands as &$c) { $c['rank_no'] = $rank++; }
  unset($c);

  respond(true, [
    'consultation_id' => $cid,
    'candidates'      => $cands
  ]);

} catch (Throwable $e) {
  respond(false, ['error' => 'Server error: '.$e->getMessage()], 500);
}
