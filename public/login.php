<?php
session_start();
require_once __DIR__ . '/../src/config/db.php';

$username = $_POST['username'];
$password = $_POST['password'];

// ИЩЕМ ТОЛЬКО ПО ЛОГИНУ
$stmt = $conn->prepare("SELECT * FROM users WHERE username=?");
$stmt->bind_param("s", $username);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows == 1) {
    $user = $result->fetch_assoc();
    // ПРОВЕРКА ПАРОЛЯ
    if (password_verify($password, $user['password'])) {

        $_SESSION['user_id'] = $user['id'];

        header("Location: calculator.php");
        exit;

    } else {
        echo "Неверный пароль";
    }
} else {
    echo "Пользователь не найден";
}
?>
