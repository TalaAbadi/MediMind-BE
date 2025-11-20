<?php
// api/admin/_guard.php
header('Content-Type: application/json; charset=utf-8');

$secretsPath = __DIR__ . '/../config/secrets.php';

// is secerts.php exist??
if (!is_file($secretsPath)) {
  http_response_code(500);
  echo json_encode(['ok'=>false,'error'=>'secrets.php not found','path'=>$secretsPath]);
  exit;
}

// call secrets.php 
require_once $secretsPath;

// makesure that the admin-secert is exsit
// for securty 
// ممكن انحذف المفتاح بالغلط 
// ملف secert.php قي غلط
// السيرفر ما قدر يقرا
if (!defined('ADMIN_SECRET')) {
  http_response_code(500);
  echo json_encode(['ok'=>false,'error'=>'ADMIN_SECRET not defined in secrets.php']);
  exit;
}
// read the header ( x-Admin-secert)
// x-Admin-secret : that is one in the secerts.php

$hdr = $_SERVER['HTTP_X_ADMIN_SECRET'] ?? '';

//using hash to compare between the secret x-admin-secrets
if (!hash_equals(ADMIN_SECRET, (string)$hdr)) {
  http_response_code(403);
  echo json_encode(['ok'=>false,'error'=>'Forbidden (bad or missing X-Admin-Secret)']);
  exit;
}
