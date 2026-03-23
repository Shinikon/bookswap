<?php
// Сессия запускается ТОЛЬКО здесь
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'BookSwap' ?></title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>

<body>
    <header class="header">
        <div class="container">
            <a href="/" class="logo">BookSwap</a>
            <nav class="nav">
                <a href="/catalog"
                    class="nav-link <?= strpos($_SERVER['REQUEST_URI'], '/catalog') === 0 ? 'active' : '' ?>">
                    Каталог
                </a>

                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="/profile"
                        class="nav-link <?= strpos($_SERVER['REQUEST_URI'], '/profile') === 0 ? 'active' : '' ?>">
                        Мой кабинет
                    </a>
                    <a href="/add-book" class="btn-primary">
                        + Добавить книгу
                    </a>
                    <a href="/logout" class="nav-link">Выйти (<?= htmlspecialchars($_SESSION['user_name'] ?? '') ?>)</a>
                <?php else: ?>
                    <a href="/auth" class="nav-link <?= strpos($_SERVER['REQUEST_URI'], '/auth') === 0 ? 'active' : '' ?>">
                        Вход
                    </a>
                    <a href="/register" class="btn-primary">Регистрация</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>
    <main class="main">