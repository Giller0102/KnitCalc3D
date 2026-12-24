<?php
session_start();
require_once __DIR__ . '/../src/config/db.php';

if (!isset($_SESSION['user_id'])) {
    die("Вы не авторизованы. <a href='login.html'>Войти</a>");
}

$user_id = (int)$_SESSION['user_id'];

// получаем все расчёты пользователя
$sql = "SELECT * FROM calculations WHERE user_id=$user_id ORDER BY id DESC";
$result = $conn->query($sql);

if (!$result) {
    die("SQL ERROR: " . $conn->error);
}

echo "<h2>История расчетов</h2>";

while ($row = $result->fetch_assoc()) {

    echo "<div style='border:1px solid #ccc; margin:10px; padding:10px; border-radius:8px;'>";

    // вывод всего результата расчёта
echo "Условный диаметр (dy) = {$row['dy']} мм<br>";
echo "Расчетный диаметр (dp) = {$row['dp']} мм<br>";
echo "Средний диаметр (d) = {$row['d']} мм<br>";
echo "Длина нити в петле (l) = {$row['l']} мм<br><br>";

echo "Плотность по горизонтали (pg) = {$row['pg']} мм³<br>";
echo "Плотность по вертикали (pv) = {$row['pv']} мм³<br>";
echo "Коэффициент соотношения плотностей (c) = {$row['c']}<br><br>";

echo "Линейный модуль петли (ql) = {$row['ql']} мм<br>";
echo "Поверхностный модуль петли (qp) = {$row['qp']} мм<br>";
echo "Объёмный модуль петли (qo) = {$row['qo']} мм<br><br>";

echo "Коэффициент линейного заполнения по вертикали (ev) = {$row['ev']}<br>";
echo "Коэффициент линейного заполнения по горизонтали (eg) = {$row['eg']}<br><br>";

echo "Рыхлость нити (ph) = {$row['ph']}<br>";
echo "Рыхлость трикотажа (pt) = {$row['pt']}<br><br>";

echo "Поверхностная плотность (кулирная) (p1) = {$row['p1']} мм³<br>";
echo "Поверхностная плотность (платированная) (p2) = {$row['p2']} мм³<br>";
echo "Поверхностная плотность (плюшевая) (p3) = {$row['p3']} мм³<br>";

    // избранное
    if ($row['is_favorite']) {
        echo "<b>Избранное</b> ";
        echo "<a href='favorite.php?id=".$row['id']."&action=remove'>Убрать</a>";
    } else {
        echo "<a href='favorite.php?id=".$row['id']."&action=add'>Добавить в избранное</a>";
    }

    echo "</div>";
}

if ($result->num_rows == 0) {
    echo "<p>Пока нет сохранённых расчётов</p>";
}
echo "<br><a href='project2.html'>Назад</a>";
?>
