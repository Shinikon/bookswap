<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../app/controllers/BookController.php';

$controller = new BookController();
$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

// Получение ID из URL
$requestUri = $_SERVER['REQUEST_URI'];
$pathParts = explode('/', trim(parse_url($requestUri, PHP_URL_PATH), '/'));
$id = null;

foreach ($pathParts as $index => $part) {
    if ($part === 'books' && isset($pathParts[$index + 1]) && is_numeric($pathParts[$index + 1])) {
        $id = (int) $pathParts[$index + 1];
        break;
    }
}

try {
    switch ($method) {
        case 'GET':
            if (isset($_GET['my'])) {
                $controller->getUserBooks();
            } elseif ($id) {
                $controller->show($id);
            } else {
                $controller->index($_GET);
            }
            break;

        case 'POST':
            $controller->store($input);
            break;

        case 'DELETE':
            if ($id) {
                $controller->destroy($id);
            } else {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'ID книги не указан']);
            }
            break;

        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Метод не поддерживается']);
            break;
    }
} catch (Exception $e) {
    error_log("Books API Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Ошибка сервера']);
}
?>