<?php
// Всегда запускаем сессию в начале
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$title = 'Мой кабинет | Управление книгами и арендами | BookSwap';
$description = 'Управляйте своей библиотекой, отслеживайте аренды и отвечайте на запросы обмена книг.';

// Проверяем авторизацию
if (!isset($_SESSION['user_id'])) {
    error_log("Profile access denied - no user_id in session");
    // Сохраняем URL, куда хотели перейти
    $_SESSION['redirect_after_login'] = '/profile';
    header('Location: /auth');
    exit;
}

error_log("Profile accessed by user ID: " . $_SESSION['user_id']);

$title = 'Мой кабинет';
require 'layouts/header.php';
$activeTab = $_GET['tab'] ?? 'library';
?>

<div class="profile-page">
    <div class="container">
        <div class="profile-header">
            <h1>Мой кабинет</h1>
            <p>Добро пожаловать, <?= htmlspecialchars($_SESSION['user_name'] ?? 'пользователь') ?>!</p>
        </div>

        <div class="profile-stats">
            <div class="stat-card">
                <div class="stat-value" id="books-count">0</div>
                <div class="stat-label">Мои книги</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" id="active-rents">0</div>
                <div class="stat-label">Активные аренды</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" id="rating">0.0</div>
                <div class="stat-label">Рейтинг</div>
            </div>
        </div>

        <div class="profile-tabs">
            <button class="tab-btn <?= $activeTab === 'library' ? 'active' : '' ?>" data-tab="library">
                Моя библиотека
            </button>
            <button class="tab-btn <?= $activeTab === 'rents' ? 'active' : '' ?>" data-tab="rents">
                Мои аренды
            </button>
            <button class="tab-btn <?= $activeTab === 'requests' ? 'active' : '' ?>" data-tab="requests">
                Запросы
            </button>
        </div>

        <div id="tab-library" class="tab-content <?= $activeTab === 'library' ? 'active' : '' ?>">
            <div class="tab-header">
                <h2>Моя библиотека</h2>
                <a href="/add-book" class="btn-primary">
                    + Добавить книгу
                </a>
            </div>
            <div id="user-books" class="books-grid">
                <div class="loading-spinner">Загрузка...</div>
            </div>
        </div>

        <div id="tab-rents" class="tab-content <?= $activeTab === 'rents' ? 'active' : '' ?>">
            <h2>Мои аренды</h2>
            <div id="user-rents" class="rents-list">
                <div class="loading-spinner">Загрузка...</div>
            </div>
        </div>

        <div id="tab-requests" class="tab-content <?= $activeTab === 'requests' ? 'active' : '' ?>">
            <h2>Запросы</h2>
            <div id="incoming-requests" class="requests-list">
                <h3>Входящие запросы</h3>
                <div class="loading-spinner">Загрузка...</div>
            </div>

            <div id="outgoing-requests" class="requests-list">
                <h3>Исходящие запросы</h3>
                <div class="loading-spinner">Загрузка...</div>
            </div>
        </div>
    </div>
</div>

<script src="/assets/js/profile.js"></script>
<?php require 'layouts/footer.php'; ?>