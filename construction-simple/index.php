<?php
// construction-simple/index.php
session_start();

// Определяем что делать
$action = $_GET['action'] ?? 'form';

// Если нажали кнопку "Рассчитать"
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = 'calculate';
}

// Выбираем действие
switch ($action) {
    case 'form':
        showForm();
        break;
    case 'calculate':
        calculateRepair();
        break;
    case 'result':
        showResult();
        break;
    default:
        showForm();
}

// Функция показа формы
function showForm() {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Калькулятор ремонта</title>
        <meta charset="UTF-8">
        <style>
            body { font-family: Arial; max-width: 600px; margin: 50px auto; padding: 20px; }
            .form-group { margin: 15px 0; }
            input, select, button { padding: 10px; width: 200px; }
            .result { margin-top: 20px; padding: 15px; border: 1px solid #ccc; }
        </style>
    </head>
    <body>
        <h1>Калькулятор стоимости ремонта</h1>
        
        <form method="POST" action="?action=calculate">
            <div class="form-group">
                <label>Площадь комнаты (м²):</label><br>
                <input type="number" name="area" step="0.1" min="5" max="200" value="25" required>
            </div>
            
            <div class="form-group">
                <label>Тип комнаты:</label><br>
                <select name="room_type" required>
                    <option value="living">Гостиная (3000 руб./м²)</option>
                    <option value="bedroom">Спальня (2500 руб./м²)</option>
                    <option value="kitchen">Кухня (4000 руб./м²)</option>
                    <option value="bathroom">Ванная (3500 руб./м²)</option>
                </select>
            </div>
            
            <div class="form-group">
                <label>Тип отделки:</label><br>
                <select name="material" required>
                    <option value="economy">Эконом (коэфф. 1.0)</option>
                    <option value="standard" selected>Стандарт (коэфф. 1.3)</option>
                    <option value="premium">Премиум (коэфф. 1.7)</option>
                </select>
            </div>
            
            <div class="form-group">
                <label>Дополнительные работы:</label><br>
                <input type="checkbox" name="electric"> Электромонтаж (+5000 руб.)<br>
                <input type="checkbox" name="plumbing"> Сантехника (+8000 руб.)
            </div>
            
            <button type="submit">Рассчитать</button>
        </form>
        

    </body>
    </html>
    <?php
}

// Функция расчета
function calculateRepair() {
    $area = (float)$_POST['area'];
    $room_type = $_POST['room_type'];
    $material = $_POST['material'];
    $electric = isset($_POST['electric']);
    $plumbing = isset($_POST['plumbing']);
    
    // Проверка
    if ($area < 5 || $area > 200) {
        echo "<p style='color: red;'>Ошибка: площадь должна быть от 5 до 200 м²</p>";
        showForm();
        return;
    }
    
    // Цены
    $pricePerM2 = [
        'living' => 3000,
        'bedroom' => 2500,
        'kitchen' => 4000,
        'bathroom' => 3500,
    ];
    
    // Коэффициенты
    $materialCoeff = [
        'economy' => 1.0,
        'standard' => 1.3,
        'premium' => 1.7,
    ];
    
    // Расчет
    $basePrice = $area * $pricePerM2[$room_type];
    $materialPrice = $basePrice * $materialCoeff[$material];
    
    $extras = 0;
    if ($electric) $extras += 5000;
    if ($plumbing) $extras += 8000;
    
    $total = $materialPrice + $extras;
    
    // Сохраняем в сессию для показа результата
    $_SESSION['calculation'] = [
        'area' => $area,
        'room_type' => $room_type,
        'material' => $material,
        'electric' => $electric,
        'plumbing' => $plumbing,
        'base_price' => $basePrice,
        'material_coeff' => $materialCoeff[$material],
        'material_price' => $materialPrice,
        'extras' => $extras,
        'total' => $total
    ];
    
    // Показываем результат
    showResult();
}

// Функция показа результата
function showResult() {
    $calc = $_SESSION['calculation'] ?? null;
    
    if (!$calc) {
        echo "<p style='color: red;'>Нет данных для расчета</p>";
        echo "<a href='?'>Вернуться</a>";
        return;
    }
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Результат расчета</title>
        <meta charset="UTF-8">
        <style>
            body { font-family: Arial; max-width: 600px; margin: 50px auto; padding: 20px; }
            .result { padding: 20px; background: #f0f0f0; border-radius: 5px; }
        </style>
    </head>
    <body>
        <h2>Результат расчета ремонта</h2>
        
        <div class="result">
            <h3>Общая стоимость: <?= number_format($calc['total'], 0, '', ' ') ?> руб.</h3>
            
            <p><strong>Детали:</strong></p>
            <ul>
                <li>Площадь: <?= $calc['area'] ?> м²</li>
                <li>Тип комнаты: <?= $calc['room_type'] ?></li>
                <li>Материал: <?= $calc['material'] ?></li>
                <li>Электромонтаж: <?= $calc['electric'] ? 'Да' : 'Нет' ?></li>
                <li>Сантехника: <?= $calc['plumbing'] ? 'Да' : 'Нет' ?></li>
            </ul>
            
            <p><strong>Расчет:</strong></p>
            <ul>
                <li>Базовая стоимость: <?= number_format($calc['base_price'], 0, '', ' ') ?> руб.</li>
                <li>Коэффициент материала: <?= $calc['material_coeff'] ?></li>
                <li>Стоимость с материалом: <?= number_format($calc['material_price'], 0, '', ' ') ?> руб.</li>
                <li>Доп. работы: <?= number_format($calc['extras'], 0, '', ' ') ?> руб.</li>
                <li><strong>ИТОГО: <?= number_format($calc['total'], 0, '', ' ') ?> руб.</strong></li>
            </ul>
        </div>
        
        <br>
        <a href="?">Новый расчет</a>
    </body>
    </html>
    <?php
}
?>