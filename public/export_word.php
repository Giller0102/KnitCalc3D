<?php
session_start();
require_once __DIR__ . '/../src/config/db.php';

if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) {
    header("Location: index.html");
    exit;
}

$calc_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user_id = (int)$_SESSION['user_id'];

if ($calc_id <= 0) {
    die("Ошибка: не указан ID расчёта");
}

$stmt = $conn->prepare("SELECT * FROM calculations WHERE id = ? AND user_id = ? LIMIT 1");
$stmt->bind_param("ii", $calc_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();

if (!$row) {
    die("Расчёт не найден");
}

$stmt->close();

$weavingNames = [
    'cool' => 'Кулирная гладь',
    'plated' => 'Платированная гладь',
    'plush' => 'Плюшевое переплетение'
];

$typeNames = [
    'option1' => 'Хлопчатобумажная пряжа',
    'option2' => 'Шерстяная пряжа',
    'option3' => 'Полиакрилонитрильная',
    'option4' => 'Вискозные нити',
    'option5' => 'Медноаммиачные нити',
    'option6' => 'Ацетатные нити',
    'option7' => 'Полиамидные (капрон)',
    'option8' => 'Полиэфирные (лавсан)',
    'option9' => 'Триацетатные нити',
    'option10' => 'Полиакрилонитрильные',
    'option11' => 'Полиуретановые нити',
    'option12' => 'Полипропиленовые нити',
    'option13' => 'Полихлорвиниловые нити',
    'option14' => 'Спандексные нити',
    'option15' => 'Текстурированный эластик',
    'option16' => 'Полиэфирные текстурированные'
];

$weaving = $weavingNames[$row['weaving']] ?? $row['weaving'];
$typeName = $typeNames[$row['type']] ?? $row['type'];
$date = date('d.m.Y H:i', strtotime($row['created_at']));

function fmt($value, $decimals = 4) {
    return number_format(floatval($value), $decimals, ',', ' ');
}

header('Content-Type: application/msword; charset=utf-8');
header('Content-Disposition: attachment; filename="raschet_' . $calc_id . '.doc"');
?>
<html xmlns:o='urn:schemas-microsoft-com:office:office' xmlns:w='urn:schemas-microsoft-com:office:word' xmlns='http://www.w3.org/TR/REC-html40'>
<head>
<meta charset="utf-8">
<title>Расчёт трикотажного переплетения</title>
<style>
    @page {
        size: A4;
        margin: 2cm 1.5cm 2cm 3cm;
    }
    body {
        font-family: 'Times New Roman', serif;
        font-size: 14pt;
        line-height: 1.5;
        color: #000;
    }
    h1 {
        font-size: 16pt;
        font-weight: bold;
        text-align: center;
        margin-bottom: 20pt;
    }
    h2 {
        font-size: 14pt;
        font-weight: bold;
        margin-top: 15pt;
        margin-bottom: 10pt;
    }
    table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 10pt;
        margin-bottom: 15pt;
    }
    table, th, td {
        border: 1px solid #000;
    }
    th, td {
        padding: 6pt 8pt;
        font-size: 12pt;
    }
    th {
        background-color: #f0f0f0;
        font-weight: bold;
    }
    .param-row td {
        padding: 4pt 8pt;
    }
    .label {
        font-weight: normal;
    }
    .value {
        font-weight: bold;
        text-align: right;
    }
    .footer {
        margin-top: 30pt;
        font-size: 11pt;
        color: #666;
        text-align: right;
    }
</style>
</head>
<body>

<h1>Параметрический расчёт трикотажного переплетения</h1>

<h2>Исходные данные</h2>
<table class="param-row">
    <tr><td class="label">Переплетение:</td><td class="value"><?= htmlspecialchars($weaving) ?></td></tr>
    <tr><td class="label">Тип нити:</td><td class="value"><?= htmlspecialchars($typeName) ?></td></tr>
    <tr><td class="label">Линейная плотность покровной нити (T):</td><td class="value"><?= fmt($row['T'], 2) ?> текс</td></tr>
    <?php if ($row['weaving'] === 'plated' || $row['weaving'] === 'plush'): ?>
    <tr><td class="label">Линейная плотность грунтовой нити (Tg):</td><td class="value"><?= fmt($row['Tg'], 2) ?> текс</td></tr>
    <?php endif; ?>
    <?php if ($row['weaving'] === 'plush'): ?>
    <tr><td class="label">Высота ворса (V):</td><td class="value"><?= fmt($row['V'], 2) ?> мм</td></tr>
    <?php endif; ?>
</table>

<h2>Геометрия петли</h2>
<table>
    <tr><th>Параметр</th><th>Обозначение</th><th>Значение</th><th>Единица</th></tr>
    <tr><td>Условный диаметр</td><td>d<sub>y</sub></td><td class="value"><?= fmt($row['dy']) ?></td><td>мм</td></tr>
    <tr><td>Расчётный диаметр</td><td>d<sub>p</sub></td><td class="value"><?= fmt($row['dp']) ?></td><td>мм</td></tr>
    <tr><td>Средний диаметр</td><td>d</td><td class="value"><?= fmt($row['d']) ?></td><td>мм</td></tr>
    <tr><td>Длина нити в петле</td><td>l</td><td class="value"><?= fmt($row['l']) ?></td><td>мм</td></tr>
</table>

<h2>Плотности и коэффициент соотношения</h2>
<table>
    <tr><th>Параметр</th><th>Обозначение</th><th>Значение</th><th>Единица</th></tr>
    <tr><td>Плотность по горизонтали</td><td>P<sub>г</sub></td><td class="value"><?= fmt($row['pg'], 2) ?></td><td>пет/100мм</td></tr>
    <tr><td>Плотность по вертикали</td><td>P<sub>в</sub></td><td class="value"><?= fmt($row['pv'], 2) ?></td><td>пет/100мм</td></tr>
    <tr><td>Коэффициент соотношения</td><td>C = B/A</td><td class="value"><?= fmt($row['c'], 3) ?></td><td>—</td></tr>
</table>

<h2>Модули</h2>
<table>
    <tr><th>Параметр</th><th>Обозначение</th><th>Значение</th></tr>
    <tr><td>Линейный модуль</td><td>σ<sub>л</sub></td><td class="value"><?= fmt($row['ql'], 2) ?></td></tr>
    <tr><td>Поверхностный модуль</td><td>σ<sub>п</sub></td><td class="value"><?= fmt($row['qp'], 4) ?></td></tr>
    <tr><td>Объёмный модуль</td><td>σ<sub>о</sub></td><td class="value"><?= fmt($row['qo'], 4) ?></td></tr>
</table>

<h2>Рыхлость и заполнение</h2>
<table>
    <tr><th>Параметр</th><th>Обозначение</th><th>Значение</th></tr>
    <tr><td>Заполнение по вертикали</td><td>E<sub>в</sub></td><td class="value"><?= fmt($row['ev'], 3) ?></td></tr>
    <tr><td>Заполнение по горизонтали</td><td>E<sub>г</sub></td><td class="value"><?= fmt($row['eg'], 3) ?></td></tr>
    <tr><td>Рыхлость нити</td><td>P<sub>н</sub></td><td class="value"><?= fmt($row['ph'], 4) ?></td></tr>
    <tr><td>Рыхлость трикотажа</td><td>P<sub>т</sub></td><td class="value"><?= fmt($row['pt'], 4) ?></td></tr>
</table>

<h2>Поверхностная плотность</h2>
<table>
    <tr><th>Переплетение</th><th>Обозначение</th><th>Значение</th><th>Единица</th></tr>
    <tr><td>Кулирная гладь</td><td>PP<sub>1</sub></td><td class="value"><?= fmt($row['p1']) ?></td><td>г/м²</td></tr>
    <tr><td>Платированная гладь</td><td>PP<sub>2</sub></td><td class="value"><?= fmt($row['p2']) ?></td><td>г/м²</td></tr>
    <tr><td>Плюшевое переплетение</td><td>PP<sub>3</sub></td><td class="value"><?= fmt($row['p3']) ?></td><td>г/м²</td></tr>
</table>

<div class="footer">
    Расчёт выполнен <?= $date ?>
</div>

</body>
</html>