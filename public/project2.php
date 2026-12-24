<?php
session_start();
require_once __DIR__ . '/../src/config/db.php';
require_once __DIR__ . '/../src/data/types.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.html");
    exit;
}

function getWeavingName($code) {
    $names = [
        'cool'   => 'Кулирная гладь',
        'plated' => 'Платированная гладь',
        'plush'  => 'Плюшевое переплетение'
    ];
    return $names[$code] ?? $code;
}

$weaving = $_POST['weaving'] ?? '';
$type = $_POST['type'] ?? '';
$T = floatval($_POST['T'] ?? 0);
$Tg = floatval($_POST['Tg'] ?? 0);
$V = floatval($_POST['V'] ?? 0);

if (empty($weaving) || empty($type) || $T <= 0) {
    die("<div class='container'><h2>Ошибка</h2><p>Заполните все обязательные поля корректно.</p><a href='project2.html'>← Назад</a></div>");
}

if (!isset($types[$type])) {
    die("<div class='container'><h2>Ошибка</h2><p>Неверный тип пряжи.</p><a href='project2.html'>← Назад</a></div>");
}

$gamma = $types[$type]['gamma'];
$delta = $types[$type]['delta'];
$typeName = $types[$type]['name'];

// Расчёт геометрических параметров (по Далидовичу)
$dy = 0.0357 * sqrt($T / $gamma);
$dp = 0.0357 * sqrt($T / $delta);
$d  = ($dy + $dp) / 2;
$A = 4 * $d;
$B = 0.865 * $A;
$l = 1.57 * $A + 2 * $B + M_PI * $d;

// Плотности и модули
$pg = 100 / $A;
$pv = 100 / $B;
$c  = $A / $B;
$p  = ($l * $T) / ($A * $B);
$ql = $l / $dy;
$qp = ($A * $B) / ($l * $dy);
$qo = (4 * $A * $B * 2 * $d) / (M_PI * $l * $dy);
$ev = $d / $B;
$eg = $d / $A;
$ph = (M_PI * $dy * $dp * $gamma) / 4;
$pt = (4 * $A * $B * 2 * $d * $ph) / (M_PI * pow($d, 2) * $l);

// Поверхностная плотность
$p1 = 0; $p2 = 0; $p3 = 0;
if ($weaving === 'cool') {
    $p1 = pow(10, -4) * $pg * $pv * $l * $T;
} elseif ($weaving === 'plated') {
    $dyg = 0.0357 * sqrt($Tg / $gamma);
    $dpg = 0.0357 * sqrt($Tg / $delta);
    $dg  = ($dyg + $dpg) / 2;
    $lg = 1.57 * 4 * $dg + 2 * 0.865 * 4 * $dg + M_PI * $dg;
    $p2 = pow(10, -4) * $pg * $pv * ($lg * $Tg + $l * $T);
} elseif ($weaving === 'plush') {
    $ds = 2 * $d;
    $dyg = 0.0357 * sqrt($Tg / $gamma);
    $dpg = 0.0357 * sqrt($Tg / $delta);
    $dg  = ($dyg + $dpg) / 2;
    $lg1 = 1.57 * 4 * $dg + 2 * 0.865 * 4 * $dg + M_PI * $ds;
    $lpl = $l + 2 * $V;
    $p3 = pow(10, -4) * $pg * $pv * ($lg1 * $Tg + $lpl * $T);
}

$user_id = $_SESSION['user_id'];

$dbData = [
    'user_id' => $user_id, 'weaving' => $weaving, 'type' => $type,
    'T' => $T, 'Tg' => $Tg, 'V' => $V,
    'dy' => $dy, 'dp' => $dp, 'd' => $d, 'l' => $l,
    'pg' => $pg, 'pv' => $pv, 'c' => $c, 'p' => $p,
    'ql' => $ql, 'qp' => $qp, 'qo' => $qo,
    'ev' => $ev, 'eg' => $eg, 'ph' => $ph, 'pt' => $pt,
    'p1' => $p1, 'p2' => $p2, 'p3' => $p3
];

$stmt = $conn->prepare("
INSERT INTO calculations (user_id, weaving, type, T, Tg, V, dy, dp, d, l, pg, pv, c, p, ql, qp, qo, ev, eg, ph, pt, p1, p2, p3)
VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
");
$stmt->bind_param(
    "iss" . str_repeat("d", 21),
    $dbData['user_id'], $dbData['weaving'], $dbData['type'],
    $dbData['T'], $dbData['Tg'], $dbData['V'],
    $dbData['dy'], $dbData['dp'], $dbData['d'], $dbData['l'],
    $dbData['pg'], $dbData['pv'], $dbData['c'], $dbData['p'],
    $dbData['ql'], $dbData['qp'], $dbData['qo'],
    $dbData['ev'], $dbData['eg'],
    $dbData['ph'], $dbData['pt'],
    $dbData['p1'], $dbData['p2'], $dbData['p3']
);

if (!$stmt->execute()) {
    die("<div class='container'><h2>Ошибка</h2><p>Не удалось сохранить расчёт: " . $stmt->error . "</p><a href='project2.html'>← Назад</a></div>");
}

$last_calc_id = $stmt->insert_id;
$_SESSION['last_calc_id'] = $last_calc_id;
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Результаты расчёта</title>
<link rel="stylesheet" href="style.css">
<style>
.result-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 15px; margin: 20px 0; }
.result-block { background: #f8f9fa; padding: 15px; border-radius: 8px; border-left: 4px solid #4CAF50; }
.result-block h4 { margin: 0 0 10px 0; color: #333; }
.result-block p { margin: 5px 0; font-size: 14px; }
.highlight { font-weight: bold; color: #2196F3; }
.actions { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 25px; }
.btn { padding: 10px 20px; border-radius: 6px; text-decoration: none; font-weight: 500; transition: 0.2s; display: inline-block; }
.btn-primary { background: #4CAF50; color: white; }
.btn-primary:hover { background: #45a049; }
.btn-secondary { background: #2196F3; color: white; }
.btn-secondary:hover { background: #1976D2; }
.btn-3d { background: linear-gradient(135deg, #9C27B0, #673AB7); color: white; }
.btn-3d:hover { background: linear-gradient(135deg, #7B1FA2, #512DA8); transform: translateY(-2px); }
</style>
</head>
<body>
<div class="container">
<h2>Результаты расчёта</h2>
<div class="result">
<p><strong>Переплетение:</strong> <?= getWeavingName($weaving) ?></p>
<p><strong>Тип нити:</strong> <?= $typeName ?></p>
<p><strong>Линейная плотность (T):</strong> <?= $T ?> текс</p>
</div>
<div class="result-grid">
<div class="result-block">
<h4>Геометрия петли</h4>
<p>Условный диаметр (d<sub>y</sub>): <span class="highlight"><?= number_format($dy, 4) ?> мм</span></p>
<p>Расчётный диаметр (d<sub>p</sub>): <span class="highlight"><?= number_format($dp, 4) ?> мм</span></p>
<p>Средний диаметр (d): <span class="highlight"><?= number_format($d, 4) ?> мм</span></p>
<p>Длина нити в петле (l): <span class="highlight"><?= number_format($l, 4) ?> мм</span></p>
</div>
<div class="result-block">
<h4>Плотности</h4>
<p>Плотность гориз. (P<sub>г</sub>): <span class="highlight"><?= number_format($pg, 2) ?> пет/100мм</span></p>
<p>Плотность верт. (P<sub>в</sub>): <span class="highlight"><?= number_format($pv, 2) ?> пет/100мм</span></p>
<p>Коэфф. соотношения: <span class="highlight"><?= number_format($c, 3) ?></span></p>
</div>
<div class="result-block">
<h4>Модули</h4>
<p>Линейный (σ<sub>л</sub>): <span class="highlight"><?= number_format($ql, 2) ?></span></p>
<p>Поверхностный (σ<sub>п</sub>): <span class="highlight"><?= number_format($qp, 4) ?></span></p>
<p>Объёмный (σ<sub>о</sub>): <span class="highlight"><?= number_format($qo, 4) ?></span></p>
</div>
<div class="result-block">
<h4>Рыхлость</h4>
<p>Заполнение верт.: <span class="highlight"><?= number_format($ev, 3) ?></span></p>
<p>Заполнение гор.: <span class="highlight"><?= number_format($eg, 3) ?></span></p>
<p>Рыхлость нити: <span class="highlight"><?= number_format($ph, 4) ?></span></p>
<p>Рыхлость трикотажа: <span class="highlight"><?= number_format($pt, 4) ?></span></p>
</div>
</div>
<div class="result-block" style="border-left-color: #2196F3;">
<h4>Поверхностная плотность</h4>
<?php if ($weaving === 'cool'): ?>
<p>Кулирная (PP<sub>1</sub>): <span class="highlight"><?= number_format($p1, 4) ?> г/м²</span></p>
<?php elseif ($weaving === 'plated'): ?>
<p>Платированная (PP<sub>2</sub>): <span class="highlight"><?= number_format($p2, 4) ?> г/м²</span></p>
<?php elseif ($weaving === 'plush'): ?>
<p>Плюшевая (PP<sub>3</sub>): <span class="highlight"><?= number_format($p3, 4) ?> г/м²</span></p>
<?php endif; ?>
</div>
<div class="actions">
<a href="project2.html" class="btn btn-primary">Новый расчёт</a>
<a href="history.php" class="btn btn-secondary">История</a>
<a href="visualize.html?id=<?= $last_calc_id ?>" class="btn btn-3d">3D-визуализация</a>
</div>
</div>
</body>
</html>