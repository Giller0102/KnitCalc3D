<?php
session_start();

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authorized']);
    exit;
}

require_once __DIR__ . '/../config/db.php';

$user_id = (int)$_SESSION['user_id'];
$calc_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

try {
    if ($calc_id > 0) {
        $stmt = $conn->prepare("
            SELECT * FROM calculations 
            WHERE id = ? AND user_id = ?
            LIMIT 1
        ");
        $stmt->bind_param("ii", $calc_id, $user_id);
    } else {
        // Последний расчёт пользователя
        $stmt = $conn->prepare("
            SELECT * FROM calculations 
            WHERE user_id = ? 
            ORDER BY id DESC 
            LIMIT 1
        ");
        $stmt->bind_param("i", $user_id);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    
    if (!$row) {
        echo json_encode(['success' => false, 'message' => 'Calculation not found']);
        exit;
    }
    
    $d = floatval($row['d']);
    $A = 4 * $d;
    $B = 0.865 * $A;
    
    echo json_encode([
        'success' => true,
        'data' => [
            'd' => $d,
            'A' => $A,
            'B' => $B,
            'l' => floatval($row['l']),
            'pg' => floatval($row['pg']),
            'pv' => floatval($row['pv']),
            'weaving' => $row['weaving'],
            'type' => $row['type'],
            'T' => floatval($row['T']),
            'Tg' => floatval($row['Tg'] ?? 0),
            'V' => floatval($row['V'] ?? 0)
        ]
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
?>