<?php
$host = getenv('MYSQL_ADDON_HOST') ?: 'localhost';
$port = getenv('MYSQL_ADDON_PORT') ?: '3306';
$username = getenv('MYSQL_ADDON_USER') ?: 'root';
$password = getenv('MYSQL_ADDON_PASSWORD') ?: '';
$database = getenv('MYSQL_ADDON_DB') ?: 'knit_calculator';

$conn = new mysqli($host, $username, $password, $database, $port);

if ($conn->connect_error) {
    error_log("DB connection error: " . $conn->connect_error);
    die("Ошибка подключения к базе данных");
}

$conn->set_charset("utf8mb4");
?>