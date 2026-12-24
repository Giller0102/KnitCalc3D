<?php
require_once __DIR__ . '/../src/config/db.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Ошибка: Не указан ID расчёта");
}

$id = intval($_GET['id']);
$action = $_GET['action'] ?? 'add';

if ($action === 'remove') {
    $conn->query("UPDATE calculations SET is_favorite=0 WHERE id=$id");
} else {
    $conn->query("UPDATE calculations SET is_favorite=1 WHERE id=$id");
}

header("Location: history.php");
exit;
?>