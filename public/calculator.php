<?php
session_start();
// Проверка авторизации
if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) {
    header("Location: index.html");
    exit;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Калькулятор трикотажа</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .tooltip {
            position: relative;
            display: inline-block;
            cursor: help;
            color: #2196F3;
            margin-left: 5px;
            font-size: 13px;
        }
        .tooltip .tooltip-text {
            visibility: hidden;
            width: 220px;
            background-color: #333;
            color: #fff;
            text-align: center;
            border-radius: 6px;
            padding: 8px;
            position: absolute;
            z-index: 1;
            bottom: 125%;
            left: 50%;
            margin-left: -110px;
            opacity: 0;
            transition: opacity 0.3s;
            font-size: 12px;
            font-weight: normal;
        }
        .tooltip:hover .tooltip-text {
            visibility: visible;
            opacity: 1;
        }
        .field-group {
            margin-bottom: 15px;
        }
        .field-group label {
            display: flex;
            align-items: center;
            margin-bottom: 6px;
        }
    </style>
</head>
<body>
<div class="container">
    <h2>Калькулятор трикотажа</h2>
    <form action="project2.php" method="POST">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
        <div class="field-group">
            <label>Переплетение:</label>
            <select name="weaving" id="weaving" required>
                <option value="cool">Кулирная гладь</option>
                <option value="plated">Платированная гладь</option>
                <option value="plush">Плюшевое переплетение</option>
            </select>
        </div>

        <div class="field-group">
            <label>
                Тип нити (16 опций)
                <span class="tooltip">?
                    <span class="tooltip-text">Выберите материал нити из справочника физико-механических характеристик</span>
                </span>
            </label>
            <select name="type" required>
                <option value="option1">хлопчатобумажная пряжа</option>
                <option value="option2">шерстяная пряжа</option>
                <option value="option3">полиакрилонитрильная пряжа</option>
                <option value="option4">вискозные нити</option>
                <option value="option5">медноаммиачные нити</option>
                <option value="option6">ацетатные нити</option>
                <option value="option7">полиамидные (капроновые) нити</option>
                <option value="option8">полиэфирные (лавсановые) нити</option>
                <option value="option9">триацетатные нити</option>
                <option value="option10">полиакрилонитрильные нити</option>
                <option value="option11">полиуретановые нити</option>
                <option value="option12">полипропиленовые нити</option>
                <option value="option13">полихлорвиниловые нити</option>
                <option value="option14">спандексные нити</option>
                <option value="option15">текстурированные эластик нити</option>
                <option value="option16">полиэфирные текстурированные нити</option>
            </select>
        </div>

        <div class="field-group">
            <label>
                Линейная плотность покровной нити (T), текс:
                <span class="tooltip">?
                    <span class="tooltip-text">Масса 1 км нити в граммах. Диапазон: 1–500 текс</span>
                </span>
            </label>
            <input type="number" name="T" step="0.1" min="1" max="500" required
                   title="Линейная плотность покровной нити в текс (1–500)">
        </div>

        <div class="field-group" id="tg_block">
            <label>
                Линейная плотность грунтовой нити (Tg), текс:
                <span class="tooltip">?
                    <span class="tooltip-text">Масса 1 км грунтовой нити в граммах. Требуется для платированной и плюшевой глади</span>
                </span>
            </label>
            <input type="number" name="Tg" step="0.1" min="0.1" max="200"
                   title="Линейная плотность грунтовой нити в текс (0.1–200)">
        </div>

        <div class="field-group" id="v_block">
            <label>
                Высота ворса (V), мм:
                <span class="tooltip">?
                    <span class="tooltip-text">Высота ворсового покрытия в миллиметрах. Требуется только для плюшевого переплетения</span>
                </span>
            </label>
            <input type="number" name="V" step="0.1" min="0.1" max="50"
                   title="Высота ворса в мм (0.1–50)">
        </div>

        <button type="submit">Рассчитать</button>
    </form>
    <a href="history.php">История расчётов</a>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        const weaving = document.getElementById("weaving");
        const tg = document.getElementById("tg_block");
        const v = document.getElementById("v_block");

        function updateFields() {
            if (weaving.value === "cool") {
                tg.style.display = "none";
                v.style.display = "none";
            }
            else if (weaving.value === "plated") {
                tg.style.display = "block";
                v.style.display = "none";
            }
            else if (weaving.value === "plush") {
                tg.style.display = "block";
                v.style.display = "block";
            }
        }

        weaving.addEventListener("change", updateFields);
        updateFields();
    });
</script>
</body>
</html>