<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../config/db.php';  

function respond($ok,$data=[],$code=200){
  http_response_code($code);
  echo json_encode($ok ? (['ok'=>true]+$data) : (['ok'=>false]+$data), JSON_UNESCAPED_UNICODE);
  exit;
}

// read the data from the request 
$req = $_POST;
if (empty($req)) {
  $raw = file_get_contents('php://input');
  $j = json_decode($raw,true);
  if (is_array($j)) $req = $j;
}

$name = trim($req['name'] ?? '');
$email = trim($req['email'] ?? '');
$pass  = (string)($req['password'] ?? '');

//اذا الخقول فاضية
if ($name==='' || $email==='' || $pass==='') {
  respond(false, ['error'=>'All fields are required'], 400);
}

//الايميل مش موجود او في خطأ
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
  respond(false, ['error'=>'Invalid email'], 422);
}
if (strlen($pass) < 8) {
  respond(false, ['error'=>'Password must be at least 8 characters'], 422);
}

// تحقق من تكرار الإيميل
$stmt = $mysqli->prepare("SELECT 1 FROM users WHERE email=? LIMIT 1");
$stmt->bind_param("s", $email);
$stmt->execute();
if ($stmt->get_result()->fetch_row()) {
  respond(false, ['error'=>'Email already exists'], 409);
}

if (!preg_match('/[a-z]/', $pass)) {
  respond(false, ['error'=>'Password must contain at least one lowercase letter'], 422);
}
if (!preg_match('/[A-Z]/', $pass)) {
  respond(false, ['error'=>'Password must contain at least one uppercase letter'], 422);
}
if (!preg_match('/[0-9]/', $pass)) {
  respond(false, ['error'=>'Password must contain at least one number'], 422);
}
if (!preg_match('/[\W_]/', $pass)) { 

  respond(false, ['error'=>'Password must contain at least one symbol'], 422);
}


//create new user 
$hash = password_hash($pass, PASSWORD_BCRYPT);
$stmt = $mysqli->prepare("INSERT INTO users(name,email,password_hash,role,created_at) VALUES (?,?,?,?,NOW())");
$role = 'doctor';
$stmt->bind_param("ssss", $name, $email, $hash, $role);
if (!$stmt->execute()) {
  respond(false, ['error'=>'Insert failed: '.$stmt->error], 500);
}

respond(true, ['id'=>$stmt->insert_id, 'name'=>$name, 'email'=>$email, 'role'=>$role], 201);
