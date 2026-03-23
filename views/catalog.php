<?php
$title = 'Каталог книг';
require 'layouts/header.php';
$search = $_GET['search'] ?? '';

$title = 'Каталог книг для обмена и аренды | BookSwap';
$description = 'Ищите книги для бесплатного обмена или аренды. Более 1000 книг от пользователей в вашем городе.';
?>

<div class="catalog-page">
    <div class="container">
        <h1 class="page-title">Каталог книг</h1>

        <div class="catalog-controls">
            <div class="search-bar">
                <div class="search-input-wrapper">
                    <input type="text" id="search-input" placeholder="Поиск по названию, автору..."
                        value="<?= htmlspecialchars($search) ?>">
                </div>
            </div>
        </div>

        <div id="books-container" class="books-grid">
            <div class="loading-spinner">Загрузка...</div>
        </div>

        <div id="pagination" class="pagination"></div>
    </div>
</div>

<script src="/assets/js/catalog.js"></script>
<?php require 'layouts/footer.php'; ?>