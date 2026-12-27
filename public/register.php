<?php
/**
 * register.php — регистрация нового пользователя
 * 
 * Принимает логин и пароль, валидирует, хэширует пароль
 * и сохраняет в таблицу users.
 */

require_once __DIR__ . '/../src/config/db.php';

// Проверка, что подключение к БД установлено
if ($conn->connect_error) {
    error_log("register.php: DB connection error: " . $conn->connect_error);
    $message = "Ошибка подключения к базе данных. Попробуйте позже.";
    $messageType = "error";
} else {
    $message = "";
    $messageType = "";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register']) && !$conn->connect_error) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    $errors = [];
    
    // Валидация логина
    if ($username === '') {
        $errors[] = "Введите логин";
    } elseif (strlen($username) < 3) {
        $errors[] = "Логин должен содержать минимум 3 символа";
    } elseif (strlen($username) > 50) {
        $errors[] = "Логин не должен превышать 50 символов";
    } elseif (!preg_match('/^[a-zA-Z0-9_а-яА-ЯёЁ]+$/', $username)) {
        $errors[] = "Логин может содержать только буквы, цифры и подчёркивание";
    }
    
    // Валидация пароля
    if ($password === '') {
        $errors[] = "Введите пароль";
    } elseif (strlen($password) < 6) {
        $errors[] = "Пароль должен содержать минимум 6 символов";
    } elseif (strlen($password) > 128) {
        $errors[] = "Пароль не должен превышать 128 символов";
    }
    
    if (!empty($errors)) {
        $message = "Ошибка: " . implode("; ", $errors);
        $messageType = "error";
    } else {
        // Проверяем, не занят ли логин
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        if (!$stmt) {
            error_log("register.php prepare error (check): " . $conn->error);
            $message = "Ошибка базы данных. Попробуйте позже.";
            $messageType = "error";
        } else {
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $message = "Пользователь с таким логином уже существует";
                $messageType = "error";
            } else {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                
                $stmt2 = $conn->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
                if (!$stmt2) {
                    error_log("register.php prepare error (insert): " . $conn->error);
                    $message = "Ошибка базы данных. Попробуйте позже.";
                    $messageType = "error";
                } else {
                    $stmt2->bind_param("ss", $username, $hashedPassword);
                    
                    if ($stmt2->execute()) {
                        $message = "Регистрация успешна! <a href='index.html'>Войти</a>";
                        $messageType = "success";
                    } else {
                        error_log("register.php execute error: " . $stmt2->error);
                        $message = "Ошибка при сохранении. Попробуйте позже.";
                        $messageType = "error";
                    }
                    $stmt2->close();
                }
            }
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регистрация</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .auth-container {
            max-width: 400px;
            margin: 60px auto;
            padding: 30px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        .auth-container h2 {
            text-align: center;
            margin-bottom: 25px;
            color: #333;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 6px;
            font-weight: 500;
            color: #555;
        }
        .form-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            box-sizing: border-box;
            transition: border-color 0.2s;
        }
        .form-group input:focus {
            outline: none;
            border-color: #4CAF50;
        }
        .form-hint {
            font-size: 12px;
            color: #888;
            margin-top: 4px;
        }
        .btn-submit {
            width: 100%;
            padding: 12px;
            background: #4CAF50;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            transition: 0.2s;
        }
        .btn-submit:hover {
            background: #45a049;
        }
        .message {
            padding: 12px 15px;
            margin-bottom: 20px;
            border-radius: 8px;
            font-size: 14px;
        }
        .message.error {
            background: #ffebee;
            color: #c62828;
            border: 1px solid #ef9a9a;
        }
        .message.success {
            background: #e8f5e9;
            color: #2e7d32;
            border: 1px solid #a5d6a7;
        }
        .auth-links {
            text-align: center;
            margin-top: 20px;
            font-size: 14px;
        }
        .auth-links a {
            color: #2196F3;
            text-decoration: none;
        }
        .auth-links a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

<div class="auth-container">
    <h2>Регистрация</h2>
    <?php if ($message): ?>
        <div class="message <?= $messageType ?>">
            <?= $messageType === 'success' ? $message : htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>
    <form method="POST" action="register.php">
        <div class="form-group">
            <label for="username">Логин</label>
            <input 
                type="text" 
                id="username" 
                name="username" 
                placeholder="Введите логин" 
                required 
                minlength="3"
                maxlength="50"
                pattern="[a-zA-Z0-9_а-яА-ЯёЁ]+"
                value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '' ?>"
            >
            <div class="form-hint">3–50 символов, буквы, цифры, _</div>
        </div>
        <div class="form-group">
            <label for="password">Пароль</label>
            <input 
                type="password" 
                id="password" 
                name="password" 
                placeholder="Минимум 6 символов" 
                required 
                minlength="6"
                maxlength="128"
            >
            <div class="form-hint">Используйте надёжный пароль</div>
        </div>
        <button type="submit" name="register" class="btn-submit">Создать аккаунт</button>
    </form>
    <div class="auth-links">
        Уже есть аккаунт? <a href="index.html">Войти</a>
    </div>
</div>
</body>
</html>