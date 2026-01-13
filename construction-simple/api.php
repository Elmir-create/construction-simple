<?php
// construction-simple/api.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Если OPTIONS запрос - просто выходим
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Получаем данные
$input = json_decode(file_get_contents('php://input'), true);

// Если нет JSON, пробуем POST/GET
if (!$input) {
    $input = $_POST ?: $_GET;
}

// Проверяем обязательные поля
if (empty($input['area']) || empty($input['room_type']) || empty($input['material'])) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => 'Не все параметры переданы',
        'required' => ['area', 'room_type', 'material']
    ]);
    exit;
}

// Параметры
$area = (float)$input['area'];
$room_type = $input['room_type'];
$material = $input['material'];
$electric = !empty($input['electric']);
$plumbing = !empty($input['plumbing']);

// Проверка значений
$errors = [];
if ($area < 5 || $area > 200) $errors[] = 'Площадь должна быть 5-200 м²';
if (!in_array($room_type, ['living', 'bedroom', 'kitchen', 'bathroom'])) {
    $errors[] = 'Неверный тип комнаты';
}
if (!in_array($material, ['economy', 'standard', 'premium'])) {
    $errors[] = 'Неверный тип материала';
}

if (!empty($errors)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'errors' => $errors
    ]);
    exit;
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

// Ответ
echo json_encode([
    'success' => true,
    'data' => [
        'area' => $area,
        'room_type' => $room_type,
        'material' => $material,
        'electric' => $electric,
        'plumbing' => $plumbing,
    ],
    'calculation' => [
        'base_price' => $basePrice,
        'material_coeff' => $materialCoeff[$material],
        'material_price' => $materialPrice,
        'extras' => $extras,
        'total' => $total
    ],
    'message' => "Стоимость ремонта: $total руб.",
    'timestamp' => date('Y-m-d H:i:s')
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
?>