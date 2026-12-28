<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Вход</title>
    <style>
        body {
            font-family: Arial;
            background: #f5f5f5;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }
        .box {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.2);
            width: 300px;
        }
        input {
            width: 100%;
            padding: 10px;
            margin: 10px 0;
            box-sizing: border-box;
        }
        button {
            width: 100%;
            padding: 10px;
            background: green;
            color: white;
            border: none;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <div class="box">
        <h2>Вход</h2>
        <?php
        $error = $_GET['error'] ?? '';
        $errorMessages = [
            'invalid' => 'Неверный логин или пароль',
            'empty_fields' => 'Заполните все поля',
            'locked' => 'Слишком много попыток. Подождите ' . ($_GET['minutes'] ?? '?') . ' мин.',
            'server' => 'Ошибка сервера. Попробуйте позже'
        ];
        if ($error && isset($errorMessages[$error])):
        ?>
        <div style="background:#ffebee; color:#c62828; padding:10px; border-radius:6px; margin-bottom:15px; font-size:14px; text-align:center;">
            <?= htmlspecialchars($errorMessages[$error]) ?>
        </div>
        <?php endif; ?>
        <form action="login.php" method="post">
            <input type="text" name="username" placeholder="Логин" required autocomplete="username">
            <input type="password" name="password" placeholder="Пароль" required autocomplete="current-password">
            <button type="submit">Войти</button>
        </form>
        <p><a href="register.php">Регистрация</a></p>
    </div>
</body>
</html>