<?php
session_start();

require_once __DIR__ . '/../src/config/db.php';
require_once __DIR__ . '/../src/data/types.php';

// Проверка подключения к БД
if (!isset($conn) || $conn->connect_error) {
    error_log("project2.php: DB connection failed: " . ($conn->connect_error ?? 'unknown'));
    showError('Ошибка подключения к базе данных. Попробуйте позже.');
}

if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) {
    $_SESSION['error_message'] = 'Для выполнения расчёта необходимо авторизоваться.';
    header("Location: index.html");
    exit;
}

$user_id = (int)$_SESSION['user_id'];

// Генерация токена, если его ещё нет
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Проверка токена при POST-запросе
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        error_log("project2.php: CSRF token mismatch for user_id={$user_id}");
        showError('Ошибка безопасности. Обновите страницу и попробуйте снова.');
    }
}

function getWeavingName(string $code): string {
    $names = [
        'cool'   => 'Кулирная гладь',
        'plated' => 'Платированная гладь',
        'plush'  => 'Плюшевое переплетение'
    ];
    return $names[$code] ?? htmlspecialchars($code);
}

function showError(string $message): void {
    echo "<!DOCTYPE html>
<html lang='ru'>
<head><meta charset='UTF-8'><title>Ошибка</title>
<link rel='stylesheet' href='style.css'>
</head><body>
<div class='container'>
    <h2>Ошибка</h2>
    <p>" . htmlspecialchars($message) . "</p>
    <a href='calculator.php' class='btn btn-primary'>← Назад к калькулятору</a>
</div>
</body></html>";
    exit;
}

$weaving = trim($_POST['weaving'] ?? '');
$type    = trim($_POST['type'] ?? '');
$T       = floatval($_POST['T'] ?? 0);
$Tg      = floatval($_POST['Tg'] ?? 0);
$V       = floatval($_POST['V'] ?? 0);

// Базовая валидация
if (empty($weaving) || !in_array($weaving, ['cool', 'plated', 'plush'], true)) {
    showError('Выберите корректное переплетение (кулирная / платированная / плюшевая).');
}

if (empty($type) || !isset($types[$type])) {
    showError('Выберите корректный тип нити.');
}

if ($T <= 0) {
    showError('Линейная плотность покровной нити (T) должна быть больше 0.');
}

if ($T > 500) {
    showError('Линейная плотность покровной нити (T) не должна превышать 500 текс.');
}

// Валидация в зависимости от переплетения
if ($weaving === 'plated' && $Tg <= 0) {
    showError('Для платированной глади необходимо указать линейную плотность грунтовой нити (Tg).');
}

if ($weaving === 'plated' && $Tg > 200) {
    showError('Линейная плотность грунтовой нити (Tg) не должна превышать 200 текс.');
}

if ($weaving === 'plush') {
    if ($Tg <= 0) {
        showError('Для плюшевого переплетения необходимо указать линейную плотность грунтовой нити (Tg).');
    }
    if ($V <= 0) {
        showError('Для плюшевого переплетения необходимо указать высоту ворса (V).');
    }
    if ($V > 50) {
        showError('Высота ворса (V) не должна превышать 50 мм.');
    }
}

$gamma   = $types[$type]['gamma'];
$delta   = $types[$type]['delta'];
$typeName = $types[$type]['name'];

// Диаметры нити
$dy = 0.0357 * sqrt($T / $gamma);   // условный диаметр
$dp = 0.0357 * sqrt($T / $delta);   // расчётный диаметр
$d  = ($dy + $dp) / 2;              // средний диаметр

// Петельный шаг и высота ряда
$A = 4 * $d;
$B = 0.865 * $A;

// Длина нити в петле
$l = 1.57 * $A + 2 * $B + M_PI * $d;

// Плотности (петель на 100 мм)
$pg = 100 / $A;   // по горизонтали
$pv = 100 / $B;   // по вертикали

// Коэффициент соотношения плотностей (по Далидовичу: C = B/A ≈ 0.865)
$c = $B / $A;

// Поверхностная плотность петли (г/м²·пет)
$p = ($l * $T) / ($A * $B);

// Модули
$ql = $l / $dy;                                           // линейный
$qp = ($A * $B) / ($l * $dy);                             // поверхностный
$qo = (4 * $A * $B * 2 * $d) / (M_PI * $l * $dy);        // объёмный

// Коэффициенты заполнения
$ev = $d / $B;   // по вертикали
$eg = $d / $A;   // по горизонтали

// Рыхлость
$ph = (M_PI * $dy * $dp * $gamma) / 4;
$pt = (4 * $A * $B * 2 * $d * $ph) / (M_PI * pow($d, 2) * $l);
$p1 = 0;
$p2 = 0;
$p3 = 0;

if ($weaving === 'cool') {
    // Кулирная гладь: одна нить
    $p1 = pow(10, -4) * $pg * $pv * $l * $T;
    
} elseif ($weaving === 'plated') {
    // Платированная гладь: покровная + грунтовая нити
    $dyg = 0.0357 * sqrt($Tg / $gamma);
    $dpg = 0.0357 * sqrt($Tg / $delta);
    $dg  = ($dyg + $dpg) / 2;
    
    // Длина грунтовой нити в петле (упрощённая модель)
    $lg = 1.57 * 4 * $dg + 2 * 0.865 * 4 * $dg + M_PI * $dg;
    
    $p2 = pow(10, -4) * $pg * $pv * ($lg * $Tg + $l * $T);
    
} elseif ($weaving === 'plush') {
    // Плюшевое переплетение: покровная + грунтовая + ворс
    $ds = 2 * $d;  // суммарный диаметр
    
    $dyg = 0.0357 * sqrt($Tg / $gamma);
    $dpg = 0.0357 * sqrt($Tg / $delta);
    $dg  = ($dyg + $dpg) / 2;
    
    // Длина грунтовой нити с учётом суммарного диаметра
    $lg1 = 1.57 * 4 * $dg + 2 * 0.865 * 4 * $dg + M_PI * $ds;
    
    // Длина покровной нити с учётом ворса
    $lpl = $l + 2 * $V;
    
    $p3 = pow(10, -4) * $pg * $pv * ($lg1 * $Tg + $lpl * $T);
}

$stmt = $conn->prepare("
    INSERT INTO calculations 
    (user_id, weaving, type, T, Tg, V, dy, dp, d, l, pg, pv, c, p, ql, qp, qo, ev, eg, ph, pt, p1, p2, p3)
    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
");

if (!$stmt) {
    error_log("project2.php: DB prepare error: " . $conn->error);
    showError('Ошибка подготовки запроса к базе данных.');
}

$stmt->bind_param(
    "iss" . str_repeat("d", 21),
    $user_id, $weaving, $type,
    $T, $Tg, $V,
    $dy, $dp, $d, $l,
    $pg, $pv, $c, $p,
    $ql, $qp, $qo,
    $ev, $eg,
    $ph, $pt,
    $p1, $p2, $p3
);

if (!$stmt->execute()) {
    error_log("project2.php: DB execute error: " . $stmt->error);
    $stmt->close();
    showError('Не удалось сохранить расчёт: ' . $stmt->error);
}

$last_calc_id = (int)$stmt->insert_id;
$stmt->close();

// Проверка, что расчёт действительно сохранён
if ($last_calc_id <= 0) {
    error_log("project2.php: insert_id is 0 or negative after successful execute for user_id={$user_id}");
    showError('Расчёт не был сохранён в базу данных.');
}

$_SESSION['last_calc_id'] = $last_calc_id;

// Логирование успешного сохранения
error_log("project2.php: Calculation saved successfully. ID: {$last_calc_id}, User: {$user_id}, Weaving: {$weaving}, Type: {$type}, T: {$T}");

?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Результаты расчёта</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .result-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 12px;
            margin: 15px 0;
        }
        .result-block {
            background: #f8f9fa;
            padding: 12px;
            border-radius: 8px;
            border-left: 4px solid #4CAF50;
        }
        .result-block h4 {
            margin: 0 0 8px 0;
            color: #333;
            font-size: 16px;
        }
        .result-block p {
            margin: 4px 0;
            font-size: 14px;
            line-height: 1.4;
        }
        .highlight {
            font-weight: bold;
            color: #2196F3;
        }
        .actions {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-top: 20px;
        }
        .btn {
            padding: 12px 20px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 500;
            transition: 0.2s;
            display: inline-block;
            text-align: center;
            min-height: 44px;
            line-height: 20px;
            box-sizing: border-box;
        }
        .btn-primary { background: #4CAF50; color: white; }
        .btn-primary:hover { background: #45a049; }
        .btn-secondary { background: #2196F3; color: white; }
        .btn-secondary:hover { background: #1976D2; }
        .btn-3d {
            background: linear-gradient(135deg, #9C27B0, #673AB7);
            color: white;
        }
        .btn-3d:hover {
            background: linear-gradient(135deg, #7B1FA2, #512DA8);
            transform: translateY(-2px);
        }
        .result-summary {
            background: #e8f5e9;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 15px;
        }
        .result-summary p {
            margin: 5px 0;
            font-size: 14px;
        }

        /* Tablet (768px+) */
        @media (min-width: 768px) {
            .result-grid {
                grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
                gap: 15px;
                margin: 20px 0;
            }
            .result-block {
                padding: 15px;
            }
            .actions {
                flex-direction: row;
                flex-wrap: wrap;
                margin-top: 25px;
            }
            .btn {
                flex: 1;
                min-width: 150px;
            }
        }
    </style>
</head>
<body>
<div class="container">
    <h2>Результаты расчёта</h2>
    
    <div class="result-summary">
        <p><strong>Переплетение:</strong> <?= htmlspecialchars(getWeavingName($weaving)) ?></p>
        <p><strong>Тип нити:</strong> <?= htmlspecialchars($typeName) ?></p>
        <p><strong>Линейная плотность покровной нити (T):</strong> <?= htmlspecialchars((string)$T) ?> текс</p>
        <?php if ($weaving === 'plated' || $weaving === 'plush'): ?>
        <p><strong>Линейная плотность грунтовой нити (Tg):</strong> <?= htmlspecialchars((string)$Tg) ?> текс</p>
        <?php endif; ?>
        <?php if ($weaving === 'plush'): ?>
        <p><strong>Высота ворса (V):</strong> <?= htmlspecialchars((string)$V) ?> мм</p>
        <?php endif; ?>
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
            <p>Плотность по горизонтали (P<sub>г</sub>): <span class="highlight"><?= number_format($pg, 2) ?> пет/100мм</span></p>
            <p>Плотность по вертикали (P<sub>в</sub>): <span class="highlight"><?= number_format($pv, 2) ?> пет/100мм</span></p>
            <p>Коэффициент соотношения (C = B/A): <span class="highlight"><?= number_format($c, 4) ?></span></p>
        </div>
        
        <div class="result-block">
            <h4>Модули</h4>
            <p>Линейный модуль (σ<sub>л</sub>): <span class="highlight"><?= number_format($ql, 2) ?></span></p>
            <p>Поверхностный модуль (σ<sub>п</sub>): <span class="highlight"><?= number_format($qp, 4) ?></span></p>
            <p>Объёмный модуль (σ<sub>о</sub>): <span class="highlight"><?= number_format($qo, 4) ?></span></p>
        </div>
        
        <div class="result-block">
            <h4>Рыхлость</h4>
            <p>Заполнение по вертикали (E<sub>в</sub>): <span class="highlight"><?= number_format($ev, 3) ?></span></p>
            <p>Заполнение по горизонтали (E<sub>г</sub>): <span class="highlight"><?= number_format($eg, 3) ?></span></p>
            <p>Рыхлость нити (P<sub>н</sub>): <span class="highlight"><?= number_format($ph, 4) ?></span></p>
            <p>Рыхлость трикотажа (P<sub>т</sub>): <span class="highlight"><?= number_format($pt, 4) ?></span></p>
        </div>
    </div>

    <div class="result-block" style="border-left-color: #2196F3;">
        <h4>Поверхностная плотность</h4>
        <?php if ($weaving === 'cool'): ?>
            <p>Кулирная гладь (PP<sub>1</sub>): <span class="highlight"><?= number_format($p1, 4) ?> г/м²</span></p>
        <?php elseif ($weaving === 'plated'): ?>
            <p>Платированная гладь (PP<sub>2</sub>): <span class="highlight"><?= number_format($p2, 4) ?> г/м²</span></p>
        <?php elseif ($weaving === 'plush'): ?>
            <p>Плюшевое переплетение (PP<sub>3</sub>): <span class="highlight"><?= number_format($p3, 4) ?> г/м²</span></p>
        <?php endif; ?>
    </div>

    <div class="actions">
        <a href="calculator.php" class="btn btn-primary">Новый расчёт</a>
        <a href="history.php" class="btn btn-secondary">История расчётов</a>
        <?php if ($last_calc_id > 0): ?>
            <a href="visualize.html?id=<?= $last_calc_id ?>" class="btn btn-3d">3D-визуализация</a>
            <a href="export_word.php?id=<?= $last_calc_id ?>" class="btn" style="background:#2B579A;color:white;">Экспорт в Word</a>
        <?php else: ?>
            <span class="btn btn-3d" style="opacity:0.5;cursor:not-allowed;">3D-визуализация недоступна</span>
        <?php endif; ?>
    </div>
</div>
</body>
</html>