<?php
require_once __DIR__ . '/../models/Exchange.php';
require_once __DIR__ . '/../models/Book.php';
require_once __DIR__ . '/../core/Response.php';

class ExchangeController
{
    private $exchangeModel;
    private $bookModel;

    public function __construct()
    {
        $this->exchangeModel = new Exchange();
        $this->bookModel = new Book();
    }

    public function createRentRequest($data)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['user_id'])) {
            return Response::error('Требуется авторизация', 401);
        }

        if (empty($data['book_id']) || empty($data['rent_days'])) {
            return Response::error('Не указана книга или срок аренды', 400);
        }

        $result = $this->exchangeModel->createRentRequest(
            $_SESSION['user_id'],
            $data['book_id'],
            $data['rent_days'],
            $data['comment'] ?? null
        );

        if ($result['success']) {
            return Response::success($result['message'], ['exchange_id' => $result['exchange_id']], 201);
        } else {
            return Response::error($result['message'], 400);
        }
    }

    public function createSwapRequest($data)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['user_id'])) {
            return Response::error('Требуется авторизация', 401);
        }

        if (empty($data['book_id']) || empty($data['swap_book_id'])) {
            return Response::error('Не указаны книги для обмена', 400);
        }

        $result = $this->exchangeModel->createSwapRequest(
            $_SESSION['user_id'],
            $data['book_id'],
            $data['swap_book_id'],
            $data['comment'] ?? null
        );

        if ($result['success']) {
            return Response::success($result['message'], ['exchange_id' => $result['exchange_id']], 201);
        } else {
            return Response::error($result['message'], 400);
        }
    }

    public function getUserSwapBooks($bookId)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['user_id'])) {
            return Response::error('Требуется авторизация', 401);
        }

        $books = $this->bookModel->getUserSwapBooks($_SESSION['user_id'], $bookId);
        return Response::success('ok', ['books' => $books]);
    }

    public function getUserRequests()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['user_id'])) {
            return Response::error('Требуется авторизация', 401);
        }

        $requests = $this->exchangeModel->getUserRequests($_SESSION['user_id']);
        return Response::success('ok', $requests);
    }

    public function getUserRents()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['user_id'])) {
            return Response::error('Требуется авторизация', 401);
        }

        $rents = $this->exchangeModel->getUserRents($_SESSION['user_id']);
        return Response::success('ok', ['rents' => $rents]);
    }

    public function updateStatus($id, $data)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['user_id'])) {
            return Response::error('Требуется авторизация', 401);
        }

        if (empty($data['status_id'])) {
            return Response::error('Не указан статус', 400);
        }

        $result = $this->exchangeModel->updateStatus($id, $_SESSION['user_id'], $data['status_id']);

        if ($result['success']) {
            return Response::success($result['message']);
        } else {
            return Response::error($result['message'], 400);
        }
    }
}
?>