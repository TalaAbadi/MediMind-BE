<?php
require_once __DIR__ . '/../config/headers.php';
require_once __DIR__ . '/../config/db.php';

$name = trim($_GET['name'] ?? '');
if ($name === '') {
  http_response_code(400);
  echo json_encode(["ok"=>false, "error"=>"Missing name"]); exit;
}

// ابحث بالاسم (جزئي)، رجّع أول نتيجة فقط (أو بدّلي LIMIT لو بدك قائمة)
$sql = "SELECT id, full_name, age, gender
        FROM patients
        WHERE full_name LIKE ?
        ORDER BY id DESC
        LIMIT 1";
$stmt = $mysqli->prepare($sql);
$like = "%{$name}%";
$stmt->bind_param("s", $like);

if (!$stmt->execute()) {
  http_response_code(500);
  echo json_encode(["ok"=>false, "error"=>"DB error"]); exit;
}

$res = $stmt->get_result();
if ($row = $res->fetch_assoc()) {
  echo json_encode(["ok"=>true, "found"=>true, "patient"=>$row]); exit;
} else {
  // ممكن ترجّعي قائمة كاملة بدل found=false (اختياري)
  echo json_encode(["ok"=>true, "found"=>false]); exit;
}
