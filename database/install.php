<?php
$conn = new mysqli("localhost", "root", "", "knit-calculator");
$conn->set_charset("utf8mb4");
if ($conn->connect_error) {
    die("Ошибка подключения: " . $conn->connect_error);
}

$sql1 = "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

$sql2 = "CREATE TABLE IF NOT EXISTS calculations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    weaving VARCHAR(50) NOT NULL,
    type VARCHAR(50) NOT NULL,
    T DECIMAL(10,2) NOT NULL,
    Tg DECIMAL(10,2) DEFAULT 0,
    V DECIMAL(10,2) DEFAULT 0,
    dy DECIMAL(10,4), dp DECIMAL(10,4), d DECIMAL(10,4), l DECIMAL(10,4),
    pg DECIMAL(10,2), pv DECIMAL(10,2), c DECIMAL(10,3), p DECIMAL(10,4),
    ql DECIMAL(10,2), qp DECIMAL(10,4), qo DECIMAL(10,4),
    ev DECIMAL(10,3), eg DECIMAL(10,3),
    ph DECIMAL(10,4), pt DECIMAL(10,4),
    p1 DECIMAL(10,4), p2 DECIMAL(10,4), p3 DECIMAL(10,4),
    is_favorite TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if ($conn->query($sql1) === TRUE) echo "Таблица users создана<br>";
else echo "Ошибка users: " . $conn->error . "<br>";

if ($conn->query($sql2) === TRUE) echo "Таблица calculations создана<br>";
else echo "Ошибка calculations: " . $conn->error . "<br>";

$conn->close();
echo "<br><a href='../public/index.html'>Перейти к приложению</a>";
?>