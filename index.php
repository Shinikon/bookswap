<?php
// Включаем отображение ошибок для разработки
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$title = 'BookSwap — Бесплатный обмен и аренда книг онлайн';
$description = 'Платформа для локального обмена и краткосрочной аренды книг между частными лицами. Найди книгу рядом бесплатно!';

// Запускаем сессию в самом начале для всего сайта
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Автозагрузка классов
spl_autoload_register(function ($class) {
    $paths = [
        __DIR__ . '/app/controllers/' . $class . '.php',
        __DIR__ . '/app/models/' . $class . '.php',
        __DIR__ . '/app/core/' . $class . '.php'
    ];

    foreach ($paths as $path) {
        if (file_exists($path)) {
            require_once $path;
            return;
        }
    }
});

require_once __DIR__ . '/app/core/Router.php';
require_once __DIR__ . '/app/core/Response.php';
require_once __DIR__ . '/app/config/database.php';

$router = new Router();

// ==================== СТРАНИЦЫ ====================
$router->add('GET', '/', function () {
    require __DIR__ . '/views/index.php';
});

$router->add('GET', '/catalog', function () {
    require __DIR__ . '/views/catalog.php';
});

// Маршрут с параметром ID - исправлено!
$router->add('GET', '/book/([0-9]+)', function ($id) {
    $_GET['id'] = $id;
    require __DIR__ . '/views/book-detail.php';
});

$router->add('GET', '/profile', function () {
    require __DIR__ . '/views/profile.php';
});

$router->add('GET', '/add-book', function () {
    require __DIR__ . '/views/add-book.php';
});

$router->add('GET', '/edit-book/([0-9]+)', function ($id) {
    $_GET['id'] = $id;
    require __DIR__ . '/views/edit-book.php';
});

$router->add('GET', '/auth', function () {
    require __DIR__ . '/views/auth.php';
});

$router->add('GET', '/register', function () {
    require __DIR__ . '/views/register.php';
});

$router->add('GET', '/logout', function () {
    session_start();
    session_destroy();
    header('Location: /');
    exit;
});

// ==================== API ====================
$router->add('POST', '/api/auth/register', function () {
    $_GET['action'] = 'register';
    require __DIR__ . '/api/auth.php';
});

$router->add('POST', '/api/auth/login', function () {
    $_GET['action'] = 'login';
    require __DIR__ . '/api/auth.php';
});

$router->add('GET', '/api/auth/me', function () {
    $_GET['action'] = 'me';
    require __DIR__ . '/api/auth.php';
});

$router->add('GET', '/api/books', function () {
    require __DIR__ . '/api/books.php';
});

$router->add('GET', '/api/books/my', function () {
    $_GET['my'] = 1;
    require __DIR__ . '/api/books.php';
});

$router->add('GET', '/api/books/([0-9]+)', function ($id) {
    $_GET['id'] = $id;
    require __DIR__ . '/api/books.php';
});

$router->add('POST', '/api/books', function () {
    require __DIR__ . '/api/books.php';
});

$router->add('POST', '/api/books/upload', function () {
    require __DIR__ . '/api/upload.php';
});

$router->add('DELETE', '/api/books/([0-9]+)', function ($id) {
    $_GET['id'] = $id;
    $_SERVER['REQUEST_METHOD'] = 'DELETE';
    require __DIR__ . '/api/books.php';
});

$router->add('POST', '/api/exchanges/rent', function () {
    $_GET['action'] = 'rent';
    require __DIR__ . '/api/exchanges.php';
});

$router->add('POST', '/api/exchanges/swap', function () {
    $_GET['action'] = 'swap';
    require __DIR__ . '/api/exchanges.php';
});

$router->add('GET', '/api/exchanges/user-books', function () {
    $_GET['action'] = 'user-books';
    require __DIR__ . '/api/exchanges.php';
});

$router->add('POST', '/api/exchanges/([0-9]+)/status', function ($id) {
    $_GET['id'] = $id;
    $_GET['action'] = 'update-status';
    require __DIR__ . '/api/exchanges.php';
});

$router->add('GET', '/api/exchanges/my-requests', function () {
    $_GET['action'] = 'my-requests';
    require __DIR__ . '/api/exchanges.php';
});

$router->add('GET', '/api/exchanges/my-rents', function () {
    $_GET['action'] = 'my-rents';
    require __DIR__ . '/api/exchanges.php';
});

$router->add('POST', '/api/favorites', function () {
    require __DIR__ . '/api/favorites.php';
});

$router->add('DELETE', '/api/favorites/([0-9]+)', function ($id) {
    $_GET['id'] = $id;
    $_SERVER['REQUEST_METHOD'] = 'DELETE';
    require __DIR__ . '/api/favorites.php';
});

// Запуск маршрутизации
$router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);