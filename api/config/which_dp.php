<?php
require_once __DIR__.'/db.php';
$r = $mysqli->query("SELECT DATABASE() db, @@hostname host, @@port port");
$row = $r->fetch_assoc();
echo json_encode($row, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
