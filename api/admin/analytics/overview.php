<?php
// admin/analytics/overview.php

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

// الاتصال + حماية الأدمن
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../_guard.php';

if (!isset($mysqli) || !($mysqli instanceof mysqli) || $mysqli->connect_errno) {
  http_response_code(500);
  echo json_encode(['ok'=>false,'error'=>'DB not connected']); 
  exit;
}

mysqli_set_charset($mysqli, 'utf8mb4');

// =============== 1) إجمالي المرضى ===============
$totalPatients = 0;
$res = $mysqli->query("SELECT COUNT(*) AS c FROM patients");
if ($res && ($row = $res->fetch_assoc())) {
  $totalPatients = (int)$row['c'];
}

// =============== 2) إجمالي الاستشارات ===============
$totalConsultations = 0;
$res = $mysqli->query("SELECT COUNT(*) AS c FROM consultations");
if ($res && ($row = $res->fetch_assoc())) {
  $totalConsultations = (int)$row['c'];
}

// =============== 3) الحالات المفتوحة / المغلقة ===============
$openCases   = 0;
$closedCases = 0;

$res = $mysqli->query("SELECT status, COUNT(*) AS c FROM consultations GROUP BY status");
if ($res) {
  while ($row = $res->fetch_assoc()) {
    $st = strtolower(trim($row['status']));
    if ($st === 'open')   $openCases   = (int)$row['c'];
    if ($st === 'closed') $closedCases = (int)$row['c'];
  }
}

// =============== 4) أكثر الأمراض شيوعاً ===============
// نعتمد على final_disease_id في جدول consultations
$topDiseases = [];
$totalWithDx = 0;

// أولاً: عدد الاستشارات اللي لها تشخيص نهائي
$res = $mysqli->query("SELECT COUNT(*) AS c FROM consultations WHERE final_disease_id IS NOT NULL");
if ($res && ($row = $res->fetch_assoc())) {
  $totalWithDx = (int)$row['c'];
}

// ثانياً: نجلب الـ TOP 5
$sqlTop = "
    SELECT d.name AS name, COUNT(*) AS cnt
    FROM consultations c
    JOIN diseases d ON d.id = c.final_disease_id
    WHERE c.final_disease_id IS NOT NULL
    GROUP BY c.final_disease_id, d.name
    ORDER BY cnt DESC
    LIMIT 5
";
$res = $mysqli->query($sqlTop);
if ($res) {
  while ($row = $res->fetch_assoc()) {
    $cnt = (int)$row['cnt'];
    $percent = 0.0;
    if ($totalWithDx > 0) {
      $percent = ($cnt * 100.0) / $totalWithDx;
    }
    $topDiseases[] = [
      'name'    => (string)$row['name'],
      'count'   => $cnt,
      'percent' => $percent,   // مثال: 35.5
    ];
  }
}

// =============== 5) الإخراج كـ JSON ===============
echo json_encode([
  'ok'                  => true,
  'total_patients'      => $totalPatients,
  'total_consultations' => $totalConsultations,
  'open_cases'          => $openCases,
  'closed_cases'        => $closedCases,
  'top_diseases'        => $topDiseases
], JSON_UNESCAPED_UNICODE);
