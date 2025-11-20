<!-- the admin send <User-id> t create short randon password , make it hash password then save it in DB -->
<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../_guard.php';


$id = (int)($_POST['user_id'] ?? 0);
// return 400 if the user_id dose not arrive
if ($id <= 0) { http_response_code(400); echo json_encode(['ok'=>false,'error'=>'Missing user_id']); exit; }


// creat random password 
// random bytes 
// bin2hex -> convert from hex to char
$tmp = bin2hex(random_bytes(4)); // 8 hex chars
// make it hash and then store it DB
$hash = password_hash($tmp, PASSWORD_BCRYPT);
// si(type string) -> string , integer 
$stmt = $mysqli->prepare("UPDATE users SET password_hash=? WHERE id=?");
$stmt->bind_param('si', $hash, $id);

//  if it failed
if (!$stmt->execute()){ 
    http_response_code(500); echo json_encode(['ok'=>false,'error'=>'Reset failed']); exit; 
}

// if it success 
echo json_encode(['ok'=>true,'user_id'=>$id,'temp_password'=>$tmp], JSON_UNESCAPED_UNICODE);
