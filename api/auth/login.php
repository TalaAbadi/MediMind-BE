<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

require_once __DIR__.'/../config/db.php';

function respond($ok,$data=[],$code=200){
  http_response_code($code);
  echo json_encode($ok ? (['ok'=>true]+$data) : (['ok'=>false]+$data), JSON_UNESCAPED_UNICODE);
  exit;
}


//take the email and password
$req = $_POST;
if (empty($req)) {
  $raw = file_get_contents('php://input');
  $j = json_decode($raw, true);
  if (is_array($j)) $req = $j;
}
$email = trim($req['email'] ?? '');
$pass  = (string)($req['password'] ?? '');
if ($email==='' || $pass==='') respond(false, ['error'=>'Missing email or password'], 400);



$stmt = $mysqli->prepare("SELECT id,name,email,role,is_active,password_hash FROM users WHERE email=? LIMIT 1");
$stmt->bind_param("s",$email);
$stmt->execute();
$res = $stmt->get_result();
if (!$row = $res->fetch_assoc()) respond(false, ['error'=>'Invalid email or password'], 401);

//check the password is it Bcrypt?
$hash = $row['password_hash'];
$okPass = false;

// Bcrypt?
if (str_starts_with($hash, '$2y$') || str_starts_with($hash, '$2a$')) {
  $okPass = password_verify($pass, $hash);
} else {
  // MD5  or SHA-256
  if (hash_equals($hash, md5($pass)) || hash_equals($hash, hash('sha256', $pass))) {
    $okPass = true;

    // then make the password Bcrypt
    $new = password_hash($pass, PASSWORD_BCRYPT);
    $up = $mysqli->prepare("UPDATE users SET password_hash=? WHERE id=?");
    $up->bind_param('si', $new, $row['id']);
    $up->execute();
  }
}

if (!$okPass) respond(false, ['error'=>'Invalid email or password'], 401);

//is the account active or not>
if ((int)$row['is_active'] !== 1) {
  respond(false, ['error'=>'Your account is disabled'], 403);
}

//sucess
unset($row['password_hash']);
respond(true, ['user'=>$row, 'token'=>''], 200);
