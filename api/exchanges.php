<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../app/controllers/ExchangeController.php';

$controller = new ExchangeController();
$action = $_GET['action'] ?? null;
$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$id = $_GET['id'] ?? null;

try {
    switch ($action) {
        case 'rent':
            $controller->createRentRequest($input);
            break;

        case 'swap':
            $controller->createSwapRequest($input);
            break;

        case 'user-books':
            $bookId = $_GET['book_id'] ?? null;
            if ($bookId) {
                $controller->getUserSwapBooks($bookId);
            } else {
                throw new Exception('Book ID required');
            }
            break;

        case 'my-requests':
            $controller->getUserRequests();
            break;

        case 'my-rents':
            $controller->getUserRents();
            break;

        case 'update-status':
            if ($id) {
                $controller->updateStatus($id, $input);
            } else {
                throw new Exception('Exchange ID required');
            }
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Неизвестное действие']);
            break;
    }
} catch (Exception $e) {
    error_log("Exchange API Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Ошибка сервера']);
}
?>