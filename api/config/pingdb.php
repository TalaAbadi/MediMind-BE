<?php
// api/config/pingdb.php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/db.php';

if (!isset($mysqli) || !($mysqli instanceof mysqli)) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'DB object not created']);
    exit;
}

if ($mysqli->connect_errno) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'DB not connected: '.$mysqli->connect_error]);
    exit;
}

// Quick probe
$r = $mysqli->query('SELECT 1 AS ok');
if (!$r) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Probe failed: '.$mysqli->error]);
    exit;
}

echo json_encode(['ok' => true, 'db' => 'connected']);
