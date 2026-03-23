<?php
require_once __DIR__ . '/../models/Book.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../core/Response.php';

class BookController
{
    private $bookModel;

    public function __construct()
    {
        $this->bookModel = new Book();
    }

    public function index($params)
    {
        $result = $this->bookModel->getAll($params);
        return Response::success('ok', $result);
    }

    public function show($id)
    {
        $book = $this->bookModel->getById($id);

        if ($book) {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }

            if (isset($_SESSION['user_id'])) {
                try {
                    $pdo = Database::getConnection();
                    $stmt = $pdo->prepare("SELECT 1 FROM favorites WHERE user_id = ? AND book_id = ?");
                    $stmt->execute([$_SESSION['user_id'], $id]);
                    $book['is_favorite'] = $stmt->fetch() !== false;
                } catch (Exception $e) {
                    $book['is_favorite'] = false;
                }
            }

            return Response::success('ok', ['book' => $book]);
        } else {
            return Response::error('Книга не найдена', 404);
        }
    }
    public function getPopularGenres()
    {
        $cache = new Cache();
        $cacheKey = 'popular_genres';

        // Попытка получить из кэша
        $genres = $cache->get($cacheKey);

        if ($genres === null) {
            // Замер времени до кэширования
            $start = microtime(true);

            $genres = $this->bookModel->getPopularGenres();

            $end = microtime(true);
            $timeWithoutCache = ($end - $start) * 1000;

            // Сохраняем в кэш на 1 час
            $cache->set($cacheKey, $genres, 3600);

            // Логируем время выполнения
            error_log("Без кэша: {$timeWithoutCache}ms");
        } else {
            $end = microtime(true);
            error_log("С кэшем: {$end}ms");
        }

        return Response::success('ok', ['genres' => $genres]);
    }
    public function store($data)
    {
        // Запускаем сессию
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Проверяем авторизацию
        if (!isset($_SESSION['user_id'])) {
            return Response::error('Требуется авторизация', 401);
        }

        // Валидация
        if (empty($data['title'])) {
            return Response::error('Название книги обязательно', 400);
        }

        if (empty($data['author'])) {
            return Response::error('Автор обязателен', 400);
        }

        // Добавляем книгу
        $result = $this->bookModel->addToLibrary($_SESSION['user_id'], $data);

        if ($result['success']) {
            return Response::success('Книга добавлена в библиотеку', [
                'book_id' => $result['book_id'],
                'user_book_id' => $result['user_book_id']
            ], 201);
        } else {
            return Response::error($result['message'] ?? 'Ошибка добавления книги', 500);
        }
    }

    public function destroy($id)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['user_id'])) {
            return Response::error('Требуется авторизация', 401);
        }

        $result = $this->bookModel->softDelete($id, $_SESSION['user_id']);

        if ($result['success']) {
            return Response::success($result['message']);
        } else {
            return Response::error($result['message'], 400);
        }
    }

    public function getUserBooks()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['user_id'])) {
            return Response::error('Требуется авторизация', 401);
        }

        $userModel = new User();
        $books = $userModel->getUserBooks($_SESSION['user_id']);

        return Response::success('ok', ['books' => $books]);
    }
}
?>