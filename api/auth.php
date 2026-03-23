<?php
// Включаем отображение ошибок ТОЛЬКО для отладки
ini_set('display_errors', 0);
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Обработка preflight запросов
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../app/controllers/AuthController.php';

$controller = new AuthController();
$input = json_decode(file_get_contents('php://input'), true);

// Если JSON не распарсился, пробуем получить из POST
if (!$input) {
    $input = $_POST;
}

$action = $_GET['action'] ?? $_POST['action'] ?? null;

// Логируем запрос для отладки
error_log("Auth API called. Method: " . $_SERVER['REQUEST_METHOD'] . ", Action: " . ($action ?? 'null'));
error_log("Input data: " . print_r($input, true));

try {
    if (!$action) {
        throw new Exception('Не указано действие');
    }

    switch ($action) {
        case 'register':
            $controller->register($input);
            break;
        case 'login':
            $controller->login($input);
            break;
        case 'me':
            $controller->me();
            break;
        default:
            throw new Exception('Неизвестное действие: ' . $action);
    }
} catch (Exception $e) {
    error_log("Auth API Error: " . $e->getMessage());
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>