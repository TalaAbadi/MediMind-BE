<?php
function require_auth($mysqli){
//read the header if it found or not ' '
  $hdr = $_SERVER['HTTP_AUTHORIZATION'] ?? '';

  // fetch the token from the header 
  if(!preg_match('/Bearer\s+([A-Za-z0-9]+)/',$hdr,$m)){
    http_response_code(401);
    echo json_encode(["ok"=>false,"error"=>"No token"]);
    exit;
  }

  //extract the token fro the header
  $t = $m[1];
  //take the currect time 
  $now = (new DateTime())->format('Y-m-d H:i:s');

  $q = $mysqli->prepare("SELECT user_id FROM auth_tokens WHERE token=? AND expires_at > ? LIMIT 1");

  $q->bind_param("ss",$t,$now);
  $q->execute();
  $r=$q->get_result();

  //check the token if it correct / expired / not found 
  if(!$row=$r->fetch_assoc()){
    http_response_code(401);
    echo json_encode(["ok"=>false,"error"=>"Token invalid/expired"]); exit;
  }
  //return the user_id 
  return intval($row['user_id']);
}
