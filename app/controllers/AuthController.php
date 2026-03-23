<?php
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../core/Response.php';

class AuthController
{
    private $userModel;

    public function __construct()
    {
        $this->userModel = new User();
    }

    public function register($data)
    {
        // Валидация
        if (empty($data['full_name'])) {
            return Response::error('Имя обязательно', 400);
        }
        if (empty($data['email'])) {
            return Response::error('Email обязателен', 400);
        }
        if (empty($data['password'])) {
            return Response::error('Пароль обязателен', 400);
        }

        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            return Response::error('Некорректный email', 400);
        }

        if (strlen($data['password']) < 8) {
            return Response::error('Пароль должен быть не менее 8 символов', 400);
        }

        $result = $this->userModel->register($data);

        if ($result['success']) {
            return Response::success('Регистрация успешна', [
                'redirect' => '/auth'
            ], 201);
        } else {
            return Response::error($result['message'], 400);
        }
    }

    public function login($data)
    {
        // Валидация
        if (empty($data['email'])) {
            return Response::error('Email обязателен', 400);
        }
        if (empty($data['password'])) {
            return Response::error('Пароль обязателен', 400);
        }

        // Запускаем сессию
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $result = $this->userModel->login($data['email'], $data['password']);

        if ($result['success']) {
            $_SESSION['user_id'] = $result['user']['id'];
            $_SESSION['user_name'] = $result['user']['full_name'];
            $_SESSION['user_email'] = $result['user']['email'];

            error_log("Login successful. Session: " . print_r($_SESSION, true));

            return Response::success('Вход выполнен', [
                'user' => $result['user'],
                'redirect' => '/profile'
            ]);
        } else {
            return Response::error($result['message'], 401);
        }
    }

    public function me()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['user_id'])) {
            return Response::error('Не авторизован', 401);
        }

        $user = $this->userModel->getProfile($_SESSION['user_id']);

        if ($user) {
            return Response::success('ok', ['user' => $user]);
        } else {
            return Response::error('Пользователь не найден', 404);
        }
    }
}
?>