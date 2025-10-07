<?php
require_once __DIR__ . '/headers.php';

$db_host = "localhost";
$db_name = "medimind";
$db_user = "root";    
$db_pass = "";         

$mysqli = new mysqli($db_host, $db_user, $db_pass, $db_name);

if ($mysqli->connect_errno) {
    http_response_code(500);
    echo json_encode([
        "ok" => false,
        "error" => "DB connect failed: " . $mysqli->connect_error
    ]);
    exit;
}

$mysqli->set_charset("utf8mb4");
