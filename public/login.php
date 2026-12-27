<?php
session_start();
require_once __DIR__ . '/../src/config/db.php';

// Защита от brute-force: блокировка после 5 неудачных попыток за 10 минут
if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
    $_SESSION['login_last_attempt'] = 0;
}

$now = time();
$lockoutTime = 600; // 10 минут
$maxAttempts = 5;

if ($_SESSION['login_attempts'] >= $maxAttempts && ($now - $_SESSION['login_last_attempt']) < $lockoutTime) {
    $remaining = ceil(($lockoutTime - ($now - $_SESSION['login_last_attempt'])) / 60);
    header("Location: index.html?error=locked&minutes={$remaining}");
    exit;
}

// Сброс счётчика, если прошло время блокировки
if (($now - $_SESSION['login_last_attempt']) >= $lockoutTime) {
    $_SESSION['login_attempts'] = 0;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.html");
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

// Валидация пустых полей
if ($username === '' || $password === '') {
    header("Location: index.html?error=empty_fields");
    exit;
}

try {
    $stmt = $conn->prepare("SELECT id, username, password FROM users WHERE username = ?");
    if (!$stmt) {
        error_log("login.php prepare error: " . $conn->error);
        header("Location: index.html?error=server");
        exit;
    }
    
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows !== 1) {
        $_SESSION['login_attempts']++;
        $_SESSION['login_last_attempt'] = $now;
        error_log("Login failed (user not found): {$username} from IP: " . $_SERVER['REMOTE_ADDR']);
        header("Location: index.html?error=invalid");
        exit;
    }
    
    $user = $result->fetch_assoc();
    
    if (!password_verify($password, $user['password'])) {
        $_SESSION['login_attempts']++;
        $_SESSION['login_last_attempt'] = $now;
        error_log("Login failed (wrong password): {$username} from IP: " . $_SERVER['REMOTE_ADDR']);
        header("Location: index.html?error=invalid");
        exit;
    }
    
    // Успешный вход - сброс счётчика
    $_SESSION['login_attempts'] = 0;
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['username'] = $user['username'];
    
    header("Location: calculator.php");
    exit;
    
} catch (Exception $e) {
    error_log("login.php exception: " . $e->getMessage());
    header("Location: index.html?error=server");
    exit;
}
?>