<?php
session_start();
include 'db.php';

$user_id = $_SESSION['user_id'] ?? 0;

$stmt = $conn->prepare("
    SELECT * FROM calculations 
    WHERE user_id = ? 
    ORDER BY id DESC 
    LIMIT 1
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    header('Content-Type: application/json');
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