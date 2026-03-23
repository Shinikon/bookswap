<?php
require_once __DIR__ . '/../config/database.php';

class Book
{
    private $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }

    public function getAll($params = [])
    {
        try {
            $page = max(1, (int) ($params['page'] ?? 1));
            $limit = min(50, max(5, (int) ($params['limit'] ?? 12)));
            $offset = ($page - 1) * $limit;

            $sql = "SELECT 
                        b.id,
                        b.title,
                        b.author,
                        b.cover_image,
                        ub.id as user_book_id,
                        ub.condition_notes,
                        ub.exchange_type,
                        ub.is_available,
                        u.id as owner_id,
                        u.full_name as owner_name,
                        u.rating as owner_rating,
                        u.reviews_count as owner_reviews_count
                    FROM books b
                    JOIN user_books ub ON b.id = ub.book_id AND ub.is_deleted = 0
                    JOIN users u ON ub.user_id = u.id AND u.is_deleted = 0
                    WHERE ub.is_available = 1";

            $countSql = "SELECT COUNT(*) FROM books b
                        JOIN user_books ub ON b.id = ub.book_id
                        WHERE ub.is_available = 1 AND ub.is_deleted = 0";

            $params_bind = [];

            if (!empty($params['search'])) {
                $search = "%{$params['search']}%";
                $sql .= " AND (b.title LIKE ? OR b.author LIKE ?)";
                $countSql .= " AND (b.title LIKE ? OR b.author LIKE ?)";
                $params_bind[] = $search;
                $params_bind[] = $search;
            }

            $sql .= " ORDER BY b.created_at DESC LIMIT ? OFFSET ?";
            $params_bind[] = $limit;
            $params_bind[] = $offset;

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params_bind);
            $books = $stmt->fetchAll();

            $countStmt = $this->pdo->prepare($countSql);
            $countStmt->execute(array_slice($params_bind, 0, -2));
            $total = $countStmt->fetchColumn();

            return [
                'books' => $books,
                'pagination' => [
                    'page' => $page,
                    'limit' => $limit,
                    'total' => (int) $total,
                    'total_pages' => ceil($total / $limit)
                ]
            ];

        } catch (PDOException $e) {
            error_log("Get all books error: " . $e->getMessage());
            return ['books' => [], 'pagination' => ['page' => 1, 'limit' => 12, 'total' => 0, 'total_pages' => 0]];
        }
    }

    public function getById($id)
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT 
                    b.id,
                    b.title,
                    b.author,
                    b.isbn,
                    b.description,
                    b.cover_image,
                    ub.id as user_book_id,
                    ub.condition_notes,
                    ub.exchange_type,
                    ub.is_available,
                    ub.max_rent_days,
                    u.id as owner_id,
                    u.full_name as owner_name,
                    u.rating as owner_rating,
                    u.reviews_count as owner_reviews_count,
                    u.created_at as owner_joined_at
                FROM books b
                JOIN user_books ub ON b.id = ub.book_id AND ub.is_deleted = 0
                JOIN users u ON ub.user_id = u.id AND u.is_deleted = 0
                WHERE b.id = ?
            ");
            $stmt->execute([$id]);
            return $stmt->fetch();

        } catch (PDOException $e) {
            error_log("Get book by id error: " . $e->getMessage());
            return null;
        }
    }

    public function addToLibrary($userId, $data)
    {
        try {
            $this->pdo->beginTransaction();

            // Проверяем, есть ли уже такая книга в общей таблице
            $stmt = $this->pdo->prepare("
                SELECT id FROM books 
                WHERE title = ? AND author = ? AND is_deleted = 0
            ");
            $stmt->execute([$data['title'], $data['author']]);
            $book = $stmt->fetch();

            if (!$book) {
                // Создаем новую книгу
                $stmt = $this->pdo->prepare("
                    INSERT INTO books (title, author, isbn, description, cover_image)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $data['title'],
                    $data['author'],
                    $data['isbn'] ?? null,
                    $data['description'] ?? null,
                    $data['cover_image'] ?? null
                ]);
                $bookId = $this->pdo->lastInsertId();
            } else {
                $bookId = $book['id'];
            }

            // Добавляем книгу в библиотеку пользователя
            $stmt = $this->pdo->prepare("
                INSERT INTO user_books (
                    user_id, book_id, condition_notes, exchange_type, 
                    is_available, max_rent_days
                ) VALUES (?, ?, ?, ?, 1, ?)
            ");

            $success = $stmt->execute([
                $userId,
                $bookId,
                $data['condition_notes'] ?? 'Отличное',
                $data['exchange_type'] ?? 'both',
                $data['max_rent_days'] ?? 28
            ]);

            $userBookId = $this->pdo->lastInsertId();

            $this->pdo->commit();

            return [
                'success' => $success,
                'user_book_id' => $userBookId,
                'book_id' => $bookId
            ];

        } catch (PDOException $e) {
            $this->pdo->rollBack();
            error_log("Add to library error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Ошибка добавления книги'];
        }
    }

    public function softDelete($userBookId, $userId)
    {
        try {
            // Проверяем, что книга принадлежит пользователю
            $stmt = $this->pdo->prepare("
                SELECT id FROM user_books 
                WHERE id = ? AND user_id = ? AND is_deleted = 0
            ");
            $stmt->execute([$userBookId, $userId]);

            if (!$stmt->fetch()) {
                return ['success' => false, 'message' => 'Книга не найдена или нет прав'];
            }

            $stmt = $this->pdo->prepare("
                UPDATE user_books SET is_deleted = 1 WHERE id = ?
            ");
            $success = $stmt->execute([$userBookId]);

            return [
                'success' => $success,
                'message' => $success ? 'Книга удалена' : 'Ошибка удаления'
            ];

        } catch (PDOException $e) {
            error_log("Delete book error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Ошибка базы данных'];
        }
    }

    public function getUserSwapBooks($userId, $excludeBookId = null)
    {
        try {
            $sql = "
                SELECT 
                    ub.id as user_book_id,
                    b.id as book_id,
                    b.title,
                    b.author,
                    b.cover_image,
                    ub.condition_notes
                FROM user_books ub
                JOIN books b ON ub.book_id = b.id
                WHERE ub.user_id = ? 
                    AND ub.is_available = 1 
                    AND ub.is_deleted = 0
                    AND ub.exchange_type IN ('swap', 'both')
            ";

            if ($excludeBookId) {
                $sql .= " AND ub.id != ?";
                $stmt = $this->pdo->prepare($sql);
                $stmt->execute([$userId, $excludeBookId]);
            } else {
                $stmt = $this->pdo->prepare($sql);
                $stmt->execute([$userId]);
            }

            return $stmt->fetchAll();

        } catch (PDOException $e) {
            error_log("Get user swap books error: " . $e->getMessage());
            return [];
        }
    }

    public function uploadCover($file)
    {
        $targetDir = __DIR__ . '/../../assets/uploads/covers/';

        if (!file_exists($targetDir)) {
            mkdir($targetDir, 0777, true);
        }

        $fileName = time() . '_' . basename($file['name']);
        $targetFile = $targetDir . $fileName;
        $imageFileType = strtolower(pathinfo($targetFile, PATHINFO_EXTENSION));

        $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (!in_array($imageFileType, $allowedTypes)) {
            return ['success' => false, 'error' => 'Разрешены только JPG, JPEG, PNG, GIF, WEBP'];
        }

        if ($file['size'] > 5 * 1024 * 1024) {
            return ['success' => false, 'error' => 'Файл слишком большой (макс 5MB)'];
        }

        if (move_uploaded_file($file['tmp_name'], $targetFile)) {
            return [
                'success' => true,
                'path' => '/assets/uploads/covers/' . $fileName
            ];
        }

        return ['success' => false, 'error' => 'Ошибка загрузки файла'];
    }
}
?>