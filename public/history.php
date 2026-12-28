<?php
session_start();
require_once __DIR__ . '/../src/config/db.php';

if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) {
    header("Location: index.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];

$filter = $_GET['filter'] ?? 'all';
if (!in_array($filter, ['all', 'favorite'], true)) {
    $filter = 'all';
}

$per_page = 5;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $per_page;

$whereClause = "user_id = ?";
$whereFavorite = "";
if ($filter === 'favorite') {
    $whereFavorite = " AND is_favorite = 1";
}
$fullWhere = $whereClause . $whereFavorite;

$count_stmt = $conn->prepare("SELECT COUNT(*) as total FROM calculations WHERE $fullWhere");
$count_stmt->bind_param("i", $user_id);
$count_stmt->execute();
$total = (int)$count_stmt->get_result()->fetch_assoc()['total'];
$count_stmt->close();

$total_pages = max(1, ceil($total / $per_page));

if ($page > $total_pages) {
    $page = $total_pages;
    $offset = ($page - 1) * $per_page;
}

$stmt = $conn->prepare("
    SELECT * FROM calculations 
    WHERE $fullWhere
    ORDER BY is_favorite DESC, id DESC
    LIMIT ? OFFSET ?
");

if (!$stmt) {
    error_log("history.php prepare error: " . $conn->error);
    die("Ошибка подготовки запроса");
}

$stmt->bind_param("iii", $user_id, $per_page, $offset);
$stmt->execute();
$result = $stmt->get_result();

function getWeavingName(string $code): string {
    $names = [
        'cool'   => 'Кулирная гладь',
        'plated' => 'Платированная гладь',
        'plush'  => 'Плюшевое переплетение'
    ];
    return $names[$code] ?? htmlspecialchars($code);
}

function getTypeName(string $code): string {
    $names = [
        'option1'  => 'Хлопчатобумажная пряжа',
        'option2'  => 'Шерстяная пряжа',
        'option3'  => 'Полиакрилонитрильная',
        'option4'  => 'Вискозные нити',
        'option5'  => 'Медноаммиачные нити',
        'option6'  => 'Ацетатные нити',
        'option7'  => 'Полиамидные (капрон)',
        'option8'  => 'Полиэфирные (лавсан)',
        'option9'  => 'Триацетатные нити',
        'option10' => 'Полиакрилонитрильные',
        'option11' => 'Полиуретановые нити',
        'option12' => 'Полипропиленовые нити',
        'option13' => 'Полихлорвиниловые нити',
        'option14' => 'Спандексные нити',
        'option15' => 'Текстурир. эластик',
        'option16' => 'Полиэфирные текстур.'
    ];
    return $names[$code] ?? htmlspecialchars($code);
}

function fmt(float $value, int $decimals = 4): string {
    return number_format($value, $decimals, '.', ' ');
}

function esc(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

$fav_count_stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM calculations WHERE user_id = ? AND is_favorite = 1");
$fav_count_stmt->bind_param("i", $user_id);
$fav_count_stmt->execute();
$fav_count = (int)$fav_count_stmt->get_result()->fetch_assoc()['cnt'];
$fav_count_stmt->close();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>История расчётов</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .history-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }
        .history-header h2 {
            margin: 0;
        }
        .filter-bar {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        .filter-btn {
            padding: 8px 18px;
            border-radius: 20px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: 0.2s;
            border: 2px solid transparent;
        }
        .filter-btn-all {
            background: #f0f0f0;
            color: #333;
        }
        .filter-btn-all.active {
            background: #2196F3;
            color: white;
        }
        .filter-btn-fav {
            background: #fff8e1;
            color: #333;
            border-color: #FFC107;
        }
        .filter-btn-fav.active {
            background: #FFC107;
            color: #333;
        }
        .filter-btn:hover {
            transform: translateY(-1px);
        }
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #666;
            background: #f8f9fa;
            border-radius: 10px;
        }
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #4CAF50;
        }
        .card-header .weaving-name {
            font-size: 18px;
            font-weight: 600;
            color: #333;
        }
        .card-header .calc-date {
            font-size: 12px;
            color: #888;
        }
        .card-header .favorite-badge {
            color: #FFC107;
            font-size: 18px;
        }
        .block-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 12px;
            margin-bottom: 15px;
        }
        .block {
            background: #f8f9fa;
            padding: 12px;
            border-radius: 8px;
            border-left: 3px solid #4CAF50;
        }
        .block-title {
            font-weight: 600;
            margin-bottom: 8px;
            color: #333;
            font-size: 14px;
        }
        .block p {
            margin: 4px 0;
            font-size: 13px;
            color: #555;
        }
        .block p strong {
            color: #2196F3;
        }
        .card-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            padding-top: 10px;
            border-top: 1px solid #eee;
        }
        .btn {
            padding: 8px 16px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
            transition: 0.2s;
            display: inline-block;
            border: none;
            cursor: pointer;
        }
        .btn-fav { background: #FFC107; color: #333; }
        .btn-fav:hover { background: #FFB300; }
        .btn-3d { background: linear-gradient(135deg, #9C27B0, #673AB7); color: white; }
        .btn-3d:hover { background: linear-gradient(135deg, #7B1FA2, #512DA8); }
        .btn-delete { background: #f44336; color: white; }
        .btn-delete:hover { background: #d32f2f; }
        .btn-back { background: #2196F3; color: white; }
        .btn-back:hover { background: #1976D2; }
        
        /* Пагинация */
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }
        .pagination a, .pagination span {
            padding: 8px 14px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: 0.2s;
        }
        .pagination a {
            background: #f0f0f0;
            color: #333;
        }
        .pagination a:hover {
            background: #4CAF50;
            color: white;
        }
        .pagination .active {
            background: #4CAF50;
            color: white;
            cursor: default;
        }
        .pagination .disabled {
            background: #e0e0e0;
            color: #999;
            cursor: not-allowed;
            pointer-events: none;
        }
        .pagination-info {
            text-align: center;
            color: #888;
            font-size: 13px;
            margin-top: 10px;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="history-header">
        <h2>История расчётов</h2>
        <a href="calculator.php" class="btn btn-back">Новый расчёт</a>
    </div>

    <!-- Фильтр -->
    <div class="filter-bar">
        <a href="?filter=all" class="filter-btn filter-btn-all <?= $filter === 'all' ? 'active' : '' ?>">
            Все расчёты (<?= $total ?>)
        </a>
        <a href="?filter=favorite" class="filter-btn filter-btn-fav <?= $filter === 'favorite' ? 'active' : '' ?>">
            ★ Избранное (<?= $fav_count ?>)
        </a>
    </div>

    <?php if ($total === 0): ?>
        <div class="empty-state">
            <?php if ($filter === 'favorite'): ?>
                <p>У вас пока нет избранных расчётов</p>
                <p style="font-size: 14px; margin-top: 10px;">
                    Добавьте расчёт в избранное, нажав ☆ в списке «Все расчёты»
                </p>
            <?php else: ?>
                <p>Пока нет сохранённых расчётов</p>
                <p style="font-size: 14px; margin-top: 10px;">
                    <a href="calculator.php" style="color: #4CAF50;">Сделать первый расчёт →</a>
                </p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <?php while ($row = $result->fetch_assoc()): ?>
            <div class="card">
                <div class="card-header">
                    <div>
                        <span class="weaving-name"><?= esc(getWeavingName($row['weaving'])) ?></span>
                        <span style="color: #888; font-size: 13px; margin-left: 10px;">
                            <?= esc(getTypeName($row['type'])) ?>
                        </span>
                        <span style="color: #888; font-size: 13px; margin-left: 10px;">
                            T = <?= esc(fmt((float)$row['T'], 1)) ?> текс
                        </span>
                    </div>
                    <div>
                        <?php if ($row['is_favorite']): ?>
                            <span class="favorite-badge" title="В избранном">★</span>
                        <?php endif; ?>
                        <span class="calc-date">
                            <?= esc(date('d.m.Y H:i', strtotime($row['created_at']))) ?>
                        </span>
                    </div>
                </div>

                <div class="block-grid">
                    <div class="block">
                        <div class="block-title">Геометрия петли</div>
                        <p>Условный диаметр (d<sub>y</sub>): <strong><?= esc(fmt((float)$row['dy'])) ?> мм</strong></p>
                        <p>Расчётный диаметр (d<sub>p</sub>): <strong><?= esc(fmt((float)$row['dp'])) ?> мм</strong></p>
                        <p>Средний диаметр (d): <strong><?= esc(fmt((float)$row['d'])) ?> мм</strong></p>
                        <p>Длина нити в петле (l): <strong><?= esc(fmt((float)$row['l'])) ?> мм</strong></p>
                    </div>

                    <div class="block">
                        <div class="block-title">Плотности</div>
                        <p>По горизонтали (P<sub>г</sub>): <strong><?= esc(fmt((float)$row['pg'], 2)) ?> пет/100мм</strong></p>
                        <p>По вертикали (P<sub>в</sub>): <strong><?= esc(fmt((float)$row['pv'], 2)) ?> пет/100мм</strong></p>
                        <p>Коэффициент соотношения (C): <strong><?= esc(fmt((float)$row['c'], 3)) ?></strong></p>
                    </div>

                    <div class="block">
                        <div class="block-title">Модули</div>
                        <p>Линейный (σ<sub>л</sub>): <strong><?= esc(fmt((float)$row['ql'], 2)) ?></strong></p>
                        <p>Поверхностный (σ<sub>п</sub>): <strong><?= esc(fmt((float)$row['qp'], 4)) ?></strong></p>
                        <p>Объёмный (σ<sub>о</sub>): <strong><?= esc(fmt((float)$row['qo'], 4)) ?></strong></p>
                    </div>

                    <div class="block">
                        <div class="block-title">Рыхлость</div>
                        <p>Заполнение по верт. (E<sub>в</sub>): <strong><?= esc(fmt((float)$row['ev'], 3)) ?></strong></p>
                        <p>Заполнение по гор. (E<sub>г</sub>): <strong><?= esc(fmt((float)$row['eg'], 3)) ?></strong></p>
                        <p>Рыхлость нити (P<sub>н</sub>): <strong><?= esc(fmt((float)$row['ph'], 4)) ?></strong></p>
                        <p>Рыхлость трикотажа (P<sub>т</sub>): <strong><?= esc(fmt((float)$row['pt'], 4)) ?></strong></p>
                    </div>

                    <div class="block" style="border-left-color: #2196F3;">
                        <div class="block-title">Поверхностная плотность</div>
                        <?php if ($row['weaving'] === 'cool'): ?>
                            <p>Кулирная (PP<sub>1</sub>): <strong><?= esc(fmt((float)$row['p1'])) ?> г/м²</strong></p>
                        <?php elseif ($row['weaving'] === 'plated'): ?>
                            <p>Платированная (PP<sub>2</sub>): <strong><?= esc(fmt((float)$row['p2'])) ?> г/м²</strong></p>
                        <?php elseif ($row['weaving'] === 'plush'): ?>
                            <p>Плюшевая (PP<sub>3</sub>): <strong><?= esc(fmt((float)$row['p3'])) ?> г/м²</strong></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card-actions">
                    <?php if ($row['is_favorite']): ?>
                        <a href="favorite.php?id=<?= (int)$row['id'] ?>&action=remove" class="btn btn-fav">★ Убрать из избранного</a>
                    <?php else: ?>
                        <a href="favorite.php?id=<?= (int)$row['id'] ?>&action=add" class="btn btn-fav">☆ В избранное</a>
                    <?php endif; ?>

                    <a href="visualize.html?id=<?= (int)$row['id'] ?>" class="btn btn-3d">3D-визуализация</a>

                    <a href="delete.php?id=<?= (int)$row['id'] ?>" 
                       class="btn btn-delete"
                       onclick="return confirm('Удалить этот расчёт?');">Удалить</a>
                </div>
            </div>
        <?php endwhile; ?>

        <!-- Пагинация -->
        <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?filter=<?= $filter ?>&page=<?= $page - 1 ?>">&laquo; Назад</a>
                <?php else: ?>
                    <span class="disabled">&laquo; Назад</span>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <?php if ($i === $page): ?>
                        <span class="active"><?= $i ?></span>
                    <?php else: ?>
                        <a href="?filter=<?= $filter ?>&page=<?= $i ?>"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($page < $total_pages): ?>
                    <a href="?filter=<?= $filter ?>&page=<?= $page + 1 ?>">Вперёд &raquo;</a>
                <?php else: ?>
                    <span class="disabled">Вперёд &raquo;</span>
                <?php endif; ?>
            </div>
            <div class="pagination-info">
                Страница <?= $page ?> из <?= $total_pages ?> (всего <?= $total ?> расчётов<?= $filter === 'favorite' ? ' в избранном' : '' ?>)
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
</body>
</html>