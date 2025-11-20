
<?php
// patients/create.php
require_once __DIR__ . '/../config/headers.php'; // إذا موجود، خليه. لو مش موجود احذفي هذا السطر.
require_once __DIR__ . '/../config/db.php';      // يعرّف $mysqli

header('Content-Type: application/json; charset=utf-8');

// لو الطلب مش POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["ok" => false, "error" => "Method not allowed"], JSON_UNESCAPED_UNICODE);
    exit;
}

// اقرأ القيم من POST
$full_name = isset($_POST['full_name']) ? trim($_POST['full_name']) : '';
$age       = isset($_POST['age']) ? (int)$_POST['age'] : 0;
$gender    = isset($_POST['gender']) ? trim($_POST['gender']) : '';
$hered     = isset($_POST['hereditary_diseases']) ? trim($_POST['hereditary_diseases']) : '';
$allergies = isset($_POST['drug_allergies']) ? trim($_POST['drug_allergies']) : '';

// تحقّق أساسي
if ($full_name === '' || !in_array($gender, ['male','female'], true) || $age <= 0) {
    http_response_code(400);
    echo json_encode(["ok"=>false, "error"=>"Missing/invalid fields"], JSON_UNESCAPED_UNICODE);
    exit;
}

// تنظيف أحجام النصوص
$full_name = mb_substr($full_name, 0, 200);
$hered     = mb_substr($hered,     0, 1000);
$allergies = mb_substr($allergies, 0, 1000);

// اسم الجدول (تأكدي أنه مطابق لجدولك)
$table = 'patients';

try {
    // استخدمي نفس المتغيّر الموجود في db.php وهو $mysqli
    $stmt = $mysqli->prepare("
        INSERT INTO `$table` (full_name, age, gender, hereditary_diseases, drug_allergies)
        VALUES (?, ?, ?, ?, ?)
    ");
    // s i s s s
    $stmt->bind_param("sisss", $full_name, $age, $gender, $hered, $allergies);
    $stmt->execute();

    echo json_encode([
        "ok"         => true,
        "patient_id" => $stmt->insert_id
    ], JSON_UNESCAPED_UNICODE);

    $stmt->close();
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        "ok"    => false,
        "error" => "DB insert failed: " . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}

