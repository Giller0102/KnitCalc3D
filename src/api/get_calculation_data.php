<?php
session_start();
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$calc_id = intval($_GET['id'] ?? $_SESSION['last_calc_id'] ?? 0);

if ($calc_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM calculations WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $calc_id, $user_id);
} else {
    $stmt = $conn->prepare("SELECT * FROM calculations WHERE user_id = ? ORDER BY id DESC LIMIT 1");
    $stmt->bind_param("i", $user_id);
}

$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    echo json_encode([
        'success' => true,
        'data' => [
            'd' => floatval($row['d']),
            'A' => 4 * floatval($row['d']),
            'B' => 0.865 * 4 * floatval($row['d']),
            'l' => floatval($row['l']),
            'pg' => floatval($row['pg']),
            'pv' => floatval($row['pv']),
            'weaving' => $row['weaving'],
            'type' => $row['type'],
            'T' => floatval($row['T']),
            'Tg' => floatval($row['Tg']),
            'V' => floatval($row['V'])
        ]
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'No calculations found']);
}
?>