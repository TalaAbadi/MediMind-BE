<?php
// api/config/db.php
// Keep JSON clean:
ini_set('display_errors', 0);
error_reporting(E_ALL);

$DB_HOST = '127.0.0.1';   // أسرع من 'localhost'
$DB_USER = 'root';
$DB_PASS = '';            // عدّلي إذا لزم
$DB_NAME = 'medimind';    // عدّلي إذا لزم
$DB_PORT = 3306;

$mysqli = @new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME, $DB_PORT);
if ($mysqli && !$mysqli->connect_errno) {
    $mysqli->set_charset('utf8mb4');
}

