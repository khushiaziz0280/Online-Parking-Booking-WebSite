<?php
require_once __DIR__ . '/config.php';

function db_link() {
    static $conn = null;
    if ($conn === null) {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME,3307);
        if (!$conn) {
            die('Database connection failed: ' . mysqli_connect_error());
        }
        mysqli_set_charset($conn, 'utf8mb4');
    }
    return $conn;
}
