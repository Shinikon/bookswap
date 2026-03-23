<?php
header('Content-Type: application/json; charset=utf-8');

session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Требуется авторизация']);
    exit;
}

require_once __DIR__ . '/../app/config/database.php';

$userId = $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];
$pdo = Database::getConnection();

try {
    switch ($method) {
        case 'GET':
            $stmt = $pdo->prepare("
                SELECT 
                    f.*,
                    b.id as book_id,
                    b.title,
                    b.author,
                    b.cover_image
                FROM favorites f
                JOIN books b ON f.book_id = b.id
                WHERE f.user_id = ?
                ORDER BY f.created_at DESC
            ");
            $stmt->execute([$userId]);
            $favorites = $stmt->fetchAll();

            echo json_encode([
                'success' => true,
                'data' => $favorites
            ]);
            break;

        case 'POST':
            $input = json_decode(file_get_contents('php://input'), true);

            if (empty($input['book_id'])) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'ID книги не указан']);
                break;
            }

            $stmt = $pdo->prepare("
                INSERT IGNORE INTO favorites (user_id, book_id, created_at)
                VALUES (?, ?, NOW())
            ");
            $success = $stmt->execute([$userId, $input['book_id']]);

            echo json_encode([
                'success' => $success,
                'message' => $success ? 'Добавлено в избранное' : 'Уже в избранном'
            ]);
            break;

        case 'DELETE':
            $requestUri = $_SERVER['REQUEST_URI'];
            $pathParts = explode('/', trim(parse_url($requestUri, PHP_URL_PATH), '/'));
            $bookId = null;

            foreach ($pathParts as $index => $part) {
                if ($part === 'favorites' && isset($pathParts[$index + 1]) && is_numeric($pathParts[$index + 1])) {
                    $bookId = (int) $pathParts[$index + 1];
                    break;
                }
            }

            if (!$bookId) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'ID книги не указан']);
                break;
            }

            $stmt = $pdo->prepare("DELETE FROM favorites WHERE user_id = ? AND book_id = ?");
            $success = $stmt->execute([$userId, $bookId]);

            echo json_encode([
                'success' => $success,
                'message' => $success ? 'Удалено из избранного' : 'Книга не найдена в избранном'
            ]);
            break;

        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Метод не поддерживается']);
            break;
    }
} catch (PDOException $e) {
    error_log("Favorites API Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Ошибка базы данных']);
}
?>