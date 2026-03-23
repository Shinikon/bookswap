<?php
require_once __DIR__ . '/../config/database.php';

class Exchange
{
    private $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }

    public function createRentRequest($userId, $bookId, $rentDays, $comment = null)
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT ub.*, b.title, u.id as owner_id
                FROM user_books ub
                JOIN books b ON ub.book_id = b.id
                JOIN users u ON ub.user_id = u.id
                WHERE ub.id = ? AND ub.is_available = 1 AND ub.is_deleted = 0
            ");
            $stmt->execute([$bookId]);
            $book = $stmt->fetch();

            if (!$book) {
                return ['success' => false, 'message' => 'Книга не найдена или недоступна'];
            }

            if ($book['user_id'] == $userId) {
                return ['success' => false, 'message' => 'Нельзя арендовать свою книгу'];
            }

            $stmt = $this->pdo->prepare("
                SELECT id FROM exchanges 
                WHERE owner_book_id = ? AND requester_id = ? AND status_id IN (1,2)
            ");
            $stmt->execute([$bookId, $userId]);
            if ($stmt->fetch()) {
                return ['success' => false, 'message' => 'У вас уже есть активный запрос на эту книгу'];
            }

            $this->pdo->beginTransaction();

            $returnDate = date('Y-m-d', strtotime("+$rentDays days"));

            $stmt = $this->pdo->prepare("
                INSERT INTO exchanges (
                    owner_book_id, requester_id, status_id, rent_days, 
                    requester_comment, requested_at, return_date
                ) VALUES (?, ?, 1, ?, ?, NOW(), ?)
            ");

            $success = $stmt->execute([
                $bookId,
                $userId,
                $rentDays,
                $comment,
                $returnDate
            ]);

            $exchangeId = $this->pdo->lastInsertId();

            $this->pdo->commit();

            return [
                'success' => true,
                'exchange_id' => $exchangeId,
                'message' => 'Запрос на аренду отправлен'
            ];

        } catch (PDOException $e) {
            $this->pdo->rollBack();
            error_log("Create rent request error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Ошибка создания запроса'];
        }
    }

    public function createSwapRequest($userId, $ownerBookId, $userBookId, $comment = null)
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT ub.*, b.title, u.id as owner_id
                FROM user_books ub
                JOIN books b ON ub.book_id = b.id
                JOIN users u ON ub.user_id = u.id
                WHERE ub.id = ? AND ub.is_available = 1 AND ub.is_deleted = 0
            ");
            $stmt->execute([$ownerBookId]);
            $ownerBook = $stmt->fetch();

            if (!$ownerBook) {
                return ['success' => false, 'message' => 'Книга не найдена или недоступна'];
            }

            $stmt = $this->pdo->prepare("
                SELECT ub.*, b.title
                FROM user_books ub
                JOIN books b ON ub.book_id = b.id
                WHERE ub.id = ? AND ub.user_id = ? AND ub.is_available = 1 AND ub.is_deleted = 0
            ");
            $stmt->execute([$userBookId, $userId]);
            $userBook = $stmt->fetch();

            if (!$userBook) {
                return ['success' => false, 'message' => 'Ваша книга не найдена или недоступна'];
            }

            $this->pdo->beginTransaction();

            $stmt = $this->pdo->prepare("
                INSERT INTO exchanges (
                    owner_book_id, requester_id, swap_book_id, status_id, 
                    requester_comment, requested_at
                ) VALUES (?, ?, ?, 1, ?, NOW())
            ");

            $success = $stmt->execute([
                $ownerBookId,
                $userId,
                $userBookId,
                $comment
            ]);

            $exchangeId = $this->pdo->lastInsertId();

            $this->pdo->commit();

            return [
                'success' => true,
                'exchange_id' => $exchangeId,
                'message' => 'Предложение обмена отправлено'
            ];

        } catch (PDOException $e) {
            $this->pdo->rollBack();
            error_log("Create swap request error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Ошибка создания предложения'];
        }
    }

    public function getUserRequests($userId)
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT 
                    e.id,
                    e.rent_days,
                    e.requested_at,
                    e.swap_book_id,
                    b.id as book_id,
                    b.title as book_title,
                    b.author as book_author,
                    b.cover_image,
                    u.id as requester_id,
                    u.full_name as requester_name,
                    es.name as status_name,
                    'incoming' as type,
                    CASE WHEN e.swap_book_id IS NOT NULL THEN 'swap' ELSE 'rent' END as exchange_type
                FROM exchanges e
                JOIN user_books ub ON e.owner_book_id = ub.id
                JOIN books b ON ub.book_id = b.id
                JOIN users u ON e.requester_id = u.id
                JOIN exchange_statuses es ON e.status_id = es.id
                WHERE ub.user_id = ? AND e.status_id = 1
                ORDER BY e.requested_at DESC
            ");
            $stmt->execute([$userId]);
            $incoming = $stmt->fetchAll();

            $stmt = $this->pdo->prepare("
                SELECT 
                    e.id,
                    e.rent_days,
                    e.requested_at,
                    e.swap_book_id,
                    b.id as book_id,
                    b.title as book_title,
                    b.author as book_author,
                    b.cover_image,
                    u.id as owner_id,
                    u.full_name as owner_name,
                    es.name as status_name,
                    'outgoing' as type,
                    CASE WHEN e.swap_book_id IS NOT NULL THEN 'swap' ELSE 'rent' END as exchange_type
                FROM exchanges e
                JOIN user_books ub ON e.owner_book_id = ub.id
                JOIN books b ON ub.book_id = b.id
                JOIN users u ON ub.user_id = u.id
                JOIN exchange_statuses es ON e.status_id = es.id
                WHERE e.requester_id = ? AND e.status_id = 1
                ORDER BY e.requested_at DESC
            ");
            $stmt->execute([$userId]);
            $outgoing = $stmt->fetchAll();

            return [
                'incoming' => $incoming,
                'outgoing' => $outgoing
            ];

        } catch (PDOException $e) {
            error_log("Get user requests error: " . $e->getMessage());
            return ['incoming' => [], 'outgoing' => []];
        }
    }

    public function getUserRents($userId)
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT 
                    e.id,
                    e.rent_days,
                    e.requested_at as start_date,
                    e.return_date as end_date,
                    e.status_id,
                    b.id as book_id,
                    b.title,
                    b.author,
                    b.cover_image,
                    u.id as owner_id,
                    u.full_name as owner_name,
                    es.name as status_name,
                    DATEDIFF(e.return_date, CURDATE()) as days_left
                FROM exchanges e
                JOIN user_books ub ON e.owner_book_id = ub.id
                JOIN books b ON ub.book_id = b.id
                JOIN users u ON ub.user_id = u.id
                JOIN exchange_statuses es ON e.status_id = es.id
                WHERE e.requester_id = ? AND e.status_id IN (2,3,4)
                ORDER BY e.return_date ASC
            ");
            $stmt->execute([$userId]);
            return $stmt->fetchAll();

        } catch (PDOException $e) {
            error_log("Get user rents error: " . $e->getMessage());
            return [];
        }
    }

    public function updateStatus($exchangeId, $userId, $statusId)
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT e.*, ub.user_id as owner_id
                FROM exchanges e
                JOIN user_books ub ON e.owner_book_id = ub.id
                WHERE e.id = ?
            ");
            $stmt->execute([$exchangeId]);
            $exchange = $stmt->fetch();

            if (!$exchange) {
                return ['success' => false, 'message' => 'Запрос не найден'];
            }

            if ($exchange['owner_id'] != $userId) {
                return ['success' => false, 'message' => 'Нет прав на выполнение этого действия'];
            }

            $this->pdo->beginTransaction();

            if ($statusId == 2) {
                $stmt = $this->pdo->prepare("UPDATE user_books SET is_available = 0 WHERE id = ?");
                $stmt->execute([$exchange['owner_book_id']]);

                if ($exchange['swap_book_id']) {
                    $stmt->execute([$exchange['swap_book_id']]);
                }

                $updateStmt = $this->pdo->prepare("
                    UPDATE exchanges SET status_id = 2, confirmed_at = NOW() WHERE id = ?
                ");

            } elseif ($statusId == 5) {
                $updateStmt = $this->pdo->prepare("
                    UPDATE exchanges SET status_id = 5, cancelled_at = NOW() WHERE id = ?
                ");
            } else {
                $updateStmt = $this->pdo->prepare("
                    UPDATE exchanges SET status_id = ? WHERE id = ?
                ");
            }

            if (isset($updateStmt)) {
                if ($statusId == 2 || $statusId == 5) {
                    $updateStmt->execute([$exchangeId]);
                } else {
                    $updateStmt->execute([$statusId, $exchangeId]);
                }
            }

            $this->pdo->commit();

            return ['success' => true, 'message' => 'Статус обновлен'];

        } catch (PDOException $e) {
            $this->pdo->rollBack();
            error_log("Update status error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Ошибка обновления статуса'];
        }
    }
}
?>