<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/_guard.php';
echo json_encode(['ok'=>true,'msg'=>'admin ok']);
