<?php
$title = 'BookSwap — Найди книгу рядом';
require 'layouts/header.php';
?>

<section class="hero">
    <div class="container">
        <h1>Найди книгу рядом — <span class="highlight">бесплатно!</span></h1>
        <p class="hero-subtitle">
            Платформа для локального обмена и краткосрочной аренды книг между частными лицами
        </p>

        <div class="search-hero">
            <form action="/catalog" method="GET" class="search-form">
                <div class="search-input-wrapper">
                    <img src="/assets/img/loop.png" alt="поиск" class="search-icon">
                    <input type="text" name="search" placeholder="Поиск по названию, автору или ISBN">
                </div>
                <button type="submit" class="btn-primary">Найти</button>
            </form>
        </div>

        <div class="stats">
            <div class="stat-item">
                <span class="stat-value">1000+</span>
                <span class="stat-label">Книг</span>
            </div>
            <div class="stat-item">
                <span class="stat-value">500+</span>
                <span class="stat-label">Пользователей</span>
            </div>
            <div class="stat-item">
                <span class="stat-value">50+</span>
                <span class="stat-label">Городов</span>
            </div>
        </div>
    </div>
</section>

<section class="categories">
    <div class="container">
        <h2>Популярные категории</h2>
        <div class="category-grid">
            <div class="category-card">
                <div class="category-title">Художественная литература</div>
                <div class="category-count">12 книг</div>
            </div>
            <div class="category-card">
                <div class="category-title">Научпоп</div>
                <div class="category-count">8 книг</div>
            </div>
            <div class="category-card">
                <div class="category-title">Бизнес</div>
                <div class="category-count">15 книг</div>
            </div>
            <div class="category-card">
                <div class="category-title">Образование</div>
                <div class="category-count">10 книг</div>
            </div>
        </div>
    </div>
</section>

<section class="how-it-works">
    <div class="container">
        <h2>Как это работает</h2>
        <div class="steps">
            <div class="step">
                <div class="step-icon">
                    <img src="/assets/img/search-icon.png" alt="поиск">
                </div>
                <div class="step-title">Найдите книгу</div>
                <div class="step-desc">Ищите книги по названию, автору или жанру в каталоге</div>
            </div>

            <div class="step">
                <div class="step-icon">
                    <img src="/assets/img/swap-icon.png" alt="обмен">
                </div>
                <div class="step-title">Договоритесь</div>
                <div class="step-desc">Отправьте запрос владельцу и договоритесь об аренде или обмене</div>
            </div>

            <div class="step">
                <div class="step-icon">
                    <img src="/assets/img/book-icon.png" alt="книга">
                </div>
                <div class="step-title">Читайте</div>
                <div class="step-desc">Получите книгу, читайте и возвращайте в срок</div>
            </div>
        </div>
    </div>
</section>

<section class="cta">
    <div class="container">
        <h2>Готовы начать?</h2>
        <p>Присоединяйтесь к сообществу любителей чтения и начните обмениваться книгами уже сегодня</p>
        <div class="cta-buttons">
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="/add-book" class="btn-primary btn-large">Добавить книгу</a>
                <a href="/catalog" class="btn-outline btn-large">Перейти в каталог</a>
            <?php else: ?>
                <a href="/register" class="btn-primary btn-large">Зарегистрироваться</a>
                <a href="/auth" class="btn-outline btn-large">Войти</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require 'layouts/footer.php'; ?>