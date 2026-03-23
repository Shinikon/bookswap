<?php
require_once __DIR__ . '/../config/database.php';

class User
{
    private $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }

    public function register($data)
    {
        try {
            $stmt = $this->pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$data['email']]);

            if ($stmt->fetch()) {
                return ['success' => false, 'message' => 'Email уже используется'];
            }

            $hash = password_hash($data['password'], PASSWORD_DEFAULT);

            $stmt = $this->pdo->prepare("
                INSERT INTO users (full_name, email, phone, password_hash, role_id, is_active) 
                VALUES (?, ?, ?, ?, 1, 1)
            ");

            $success = $stmt->execute([
                $data['full_name'],
                $data['email'],
                $data['phone'] ?? null,
                $hash
            ]);

            return [
                'success' => $success,
                'message' => $success ? 'Регистрация успешна' : 'Ошибка регистрации',
                'user_id' => $success ? $this->pdo->lastInsertId() : null
            ];

        } catch (PDOException $e) {
            error_log("Register error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Ошибка базы данных'];
        }
    }

    public function login($email, $password)
    {
        try {
            $stmt = $this->pdo->prepare("
            SELECT id, full_name, email, password_hash, role_id, is_active 
            FROM users 
            WHERE email = ? AND is_active = 1
        ");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user) {
                error_log("Login failed: user not found - " . $email);
                return ['success' => false, 'message' => 'Неверный email или пароль'];
            }

            if (!password_verify($password, $user['password_hash'])) {
                error_log("Login failed: wrong password for - " . $email);
                return ['success' => false, 'message' => 'Неверный email или пароль'];
            }

            error_log("Login successful for user: " . $user['id'] . " - " . $user['email']);

            return [
                'success' => true,
                'user' => [
                    'id' => $user['id'],
                    'full_name' => $user['full_name'],
                    'email' => $user['email'],
                    'role_id' => $user['role_id']
                ]
            ];

        } catch (PDOException $e) {
            error_log("Login error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Ошибка базы данных'];
        }
    }

    public function getProfile($userId)
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT 
                    id, full_name, email, phone, created_at,
                    COALESCE(rating, 0) as rating,
                    COALESCE(reviews_count, 0) as reviews_count
                FROM users 
                WHERE id = ? AND is_active = 1
            ");
            $stmt->execute([$userId]);
            $user = $stmt->fetch();

            if (!$user) {
                return null;
            }

            $stmt = $this->pdo->prepare("
                SELECT COUNT(*) as count 
                FROM user_books 
                WHERE user_id = ? AND is_deleted = 0
            ");
            $stmt->execute([$userId]);
            $booksCount = $stmt->fetchColumn();

            $stmt = $this->pdo->prepare("
                SELECT COUNT(*) as count 
                FROM exchanges e
                JOIN user_books ub ON e.owner_book_id = ub.id
                WHERE ub.user_id = ? AND e.status_id IN (2,3)
            ");
            $stmt->execute([$userId]);
            $activeRents = $stmt->fetchColumn();

            $user['books_count'] = (int) $booksCount;
            $user['active_rents_count'] = (int) $activeRents;

            return $user;

        } catch (PDOException $e) {
            error_log("Get profile error: " . $e->getMessage());
            return null;
        }
    }

    public function getUserBooks($userId)
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT 
                    b.id,
                    b.title,
                    b.author,
                    b.cover_image,
                    ub.id as user_book_id,
                    ub.condition_notes,
                    ub.exchange_type,
                    ub.is_available,
                    ub.added_at
                FROM user_books ub
                JOIN books b ON ub.book_id = b.id
                WHERE ub.user_id = ? AND ub.is_deleted = 0
                ORDER BY ub.added_at DESC
            ");
            $stmt->execute([$userId]);
            return $stmt->fetchAll();

        } catch (PDOException $e) {
            error_log("Get user books error: " . $e->getMessage());
            return [];
        }
    }
}
?>