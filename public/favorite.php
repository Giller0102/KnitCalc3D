<?php
session_start();
require_once __DIR__ . '/../src/config/db.php';

if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) {
    header("Location: ../index.html");
    exit;
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: history.php");
    exit;
}

$id = (int)$_GET['id'];
$action = $_GET['action'] ?? 'add';
$user_id = (int)$_SESSION['user_id'];

if (!in_array($action, ['add', 'remove'], true)) {
    header("Location: history.php");
    exit;
}

$isFavorite = ($action === 'add') ? 1 : 0;

$stmt = $conn->prepare("UPDATE calculations SET is_favorite = ? WHERE id = ? AND user_id = ?");
if (!$stmt) {
    error_log("favorite.php prepare error: " . $conn->error);
    header("Location: history.php");
    exit;
}

$stmt->bind_param("iii", $isFavorite, $id, $user_id);
$stmt->execute();
$stmt->close();

header("Location: history.php");
exit;
?>