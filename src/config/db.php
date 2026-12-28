<?php
$host = getenv('MYSQL_ADDON_HOST') ?: 'bhby36vh89350vumj5hh-mysql.services.clever-cloud.com';
$port = getenv('MYSQL_ADDON_PORT') ?: '3306';
$username = getenv('MYSQL_ADDON_USER') ?: 'u37qtkr4e6271q7v';
$password = getenv('MYSQL_ADDON_PASSWORD') ?: 'M9T1NrsDKK6dg2jBD2SN';
$database = getenv('MYSQL_ADDON_DB') ?: 'bhby36vh89350vumj5hh';

$conn = new mysqli($host, $username, $password, $database, $port);

if ($conn->connect_error) {
    error_log("DB connection error: " . $conn->connect_error);
    die("Ошибка подключения к базе данных");
}

$conn->set_charset("utf8mb4");
?>