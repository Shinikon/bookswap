<?php
// Убираем session_start() - он уже есть в header.php
$id = $_GET['id'] ?? 0;

// Если ID не передан, перенаправляем на каталог
if (!$id) {
    header('Location: /catalog');
    exit;
}

// Получаем данные книги через API
$book = null;
$apiUrl = 'http://' . $_SERVER['HTTP_HOST'] . '/api/books/' . $id;

// Используем file_get_contents с контекстом для таймаута
$context = stream_context_create(['http' => ['timeout' => 3]]);
$response = @file_get_contents($apiUrl, false, $context);

if ($response) {
    $data = json_decode($response, true);
    if ($data && isset($data['success']) && $data['success'] && isset($data['data']['book'])) {
        $book = $data['data']['book'];
    }
}

// Если книга не найдена через API, показываем тестовые данные
if (!$book) {
    // Массив тестовых книг
    $testBooks = [
        1 => [
            'id' => 1,
            'title' => 'Мастер и Маргарита',
            'author' => 'Михаил Булгаков',
            'isbn' => '978-5-17-059803-5',
            'cover_image' => 'https://via.placeholder.com/400x600/0caf45/ffffff?text=ММ',
            'description' => 'Роман русского писателя Михаила Афанасьевича Булгакова, работа над которым началась в декабре 1928 и продолжалась вплоть до смерти писателя в марте 1940 года.',
            'owner_name' => 'Анна Петрова',
            'owner_rating' => 4.8,
            'owner_reviews_count' => 24,
            'exchange_type' => 'both',
            'condition_notes' => 'Отличное',
            'user_book_id' => $id,
            'owner_id' => 2,
            'is_available' => true
        ],
        2 => [
            'id' => 2,
            'title' => '1984',
            'author' => 'Джордж Оруэлл',
            'isbn' => '978-5-04-088649-7',
            'cover_image' => 'https://via.placeholder.com/400x600/2196f3/ffffff?text=84',
            'description' => 'Роман-антиутопия Джорджа Оруэлла, описывающий тоталитарное общество будущего.',
            'owner_name' => 'Иван Петров',
            'owner_rating' => 4.9,
            'owner_reviews_count' => 31,
            'exchange_type' => 'rent',
            'condition_notes' => 'Хорошее',
            'user_book_id' => $id,
            'owner_id' => 3,
            'is_available' => true
        ]
    ];

    $book = $testBooks[$id] ?? $testBooks[1];
}

$title = $book['title'];
require 'layouts/header.php';
?>

<div class="book-detail-page">
    <div class="container">
        <div class="book-nav">
            <a href="/catalog" class="back-link">
                <svg width="20" height="20" viewBox="0 0 20 20" fill="currentColor">
                    <path d="M4 10L16 10M4 10L8 6M4 10L8 14" stroke="currentColor" stroke-width="2" />
                </svg>
                Вернуться в каталог
            </a>

            <?php if (isset($_SESSION['user_id']) && $_SESSION['user_id'] != $book['owner_id']): ?>
                <button class="btn-favorite" data-book-id="<?= $book['id'] ?>">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                        <path
                            d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                    </svg>
                    <span>В избранное</span>
                </button>
            <?php endif; ?>
        </div>

        <div class="book-detail-grid">
            <div class="book-cover-large">
                <img src="<?= $book['cover_image'] ?>" alt="<?= htmlspecialchars($book['title']) ?>">
            </div>

            <div class="book-info-large">
                <h1><?= htmlspecialchars($book['title']) ?></h1>
                <p class="book-author"><?= htmlspecialchars($book['author']) ?></p>
                <p class="book-isbn">ISBN: <?= htmlspecialchars($book['isbn']) ?></p>

                <div class="book-statuses">
                    <span class="status-tag status-available">Доступна</span>
                    <span class="status-tag"><?= htmlspecialchars($book['condition_notes']) ?></span>
                    <?php if ($book['exchange_type'] === 'both'): ?>
                        <span class="status-tag">Аренда и обмен</span>
                    <?php elseif ($book['exchange_type'] === 'rent'): ?>
                        <span class="status-tag">Только аренда</span>
                    <?php else: ?>
                        <span class="status-tag">Только обмен</span>
                    <?php endif; ?>
                </div>

                <div class="book-description">
                    <h3>Описание</h3>
                    <p><?= nl2br(htmlspecialchars($book['description'])) ?></p>
                </div>

                <div class="owner-section">
                    <h3>Информация о владельце</h3>
                    <div class="owner-card">
                        <div class="owner-avatar-large">
                            <?= mb_substr($book['owner_name'], 0, 1, 'UTF-8') ?>
                        </div>
                        <div class="owner-details">
                            <div class="owner-name">
                                <strong><?= htmlspecialchars($book['owner_name']) ?></strong>
                            </div>
                            <div class="owner-rating">
                                <svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor"
                                    style="color: #ffb400;">
                                    <path
                                        d="M3.612 15.443c-.386.198-.824-.149-.746-.592l.83-4.73L.173 6.765c-.329-.314-.158-.888.283-.95l4.898-.696L7.538.792c.197-.39.73-.39.927 0l2.184 4.327 4.898.696c.441.062.612.636.282.95l-3.522 3.356.83 4.73c.078.443-.36.79-.746.592L8 13.187l-4.389 2.256z" />
                                </svg>
                                <span><?= $book['owner_rating'] ?> (<?= $book['owner_reviews_count'] ?> отзывов)</span>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if (isset($_SESSION['user_id'])): ?>
                    <?php if ($_SESSION['user_id'] != $book['owner_id']): ?>
                        <div class="book-actions">
                            <?php if (in_array($book['exchange_type'], ['rent', 'both'])): ?>
                                <button class="btn-primary btn-large" id="btn-rent" data-book-id="<?= $book['user_book_id'] ?>">
                                    Взять в аренду
                                </button>
                            <?php endif; ?>

                            <?php if (in_array($book['exchange_type'], ['swap', 'both'])): ?>
                                <button class="btn-outline btn-large" id="btn-swap" data-book-id="<?= $book['user_book_id'] ?>">
                                    Предложить обмен
                                </button>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="book-actions">
                            <button class="btn-outline btn-large" id="btn-delete" data-book-id="<?= $book['user_book_id'] ?>">
                                Удалить из библиотеки
                            </button>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="book-actions">
                        <a href="/auth" class="btn-primary btn-large">
                            Войдите, чтобы взять книгу
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Модальное окно: Запрос на аренду -->
<div id="modal-rent" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Запрос на аренду</h3>
            <button class="modal-close">&times;</button>
        </div>
        <div class="modal-body">
            <p class="modal-subtitle">Укажите желаемый срок аренды</p>
            <form id="rent-form">
                <input type="hidden" name="book_id" id="rent-book-id" value="<?= $book['user_book_id'] ?>">

                <div class="form-group">
                    <label>Срок аренды</label>
                    <select name="rent_days" class="form-control" required>
                        <option value="7">1 неделя (7 дней)</option>
                        <option value="14" selected>2 недели (14 дней)</option>
                        <option value="21">3 недели (21 день)</option>
                        <option value="28">4 недели (28 дней)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Комментарий (необязательно)</label>
                    <textarea name="comment" rows="4" placeholder="Дополнительная информация..."></textarea>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn-outline modal-cancel">Отмена</button>
            <button class="btn-primary" id="btn-send-rent">Отправить запрос</button>
        </div>
    </div>
</div>

<!-- Модальное окно: Предложение обмена -->
<div id="modal-swap" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Предложение обмена</h3>
            <button class="modal-close">&times;</button>
        </div>
        <div class="modal-body">
            <p class="modal-subtitle">Выберите книгу из своей библиотеки для обмена</p>
            <form id="swap-form">
                <input type="hidden" name="book_id" id="swap-book-id" value="<?= $book['user_book_id'] ?>">

                <div class="form-group">
                    <label>Ваша книга</label>
                    <select name="swap_book_id" id="swap-book-select" class="form-control" required>
                        <option value="">Загрузка ваших книг...</option>
                    </select>
                    <div id="swap-book-error" class="error-message">Выберите книгу для обмена</div>
                </div>

                <div class="form-group">
                    <label>Комментарий</label>
                    <textarea name="comment" rows="4" placeholder="Расскажите о своей книге..."></textarea>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn-outline modal-cancel">Отмена</button>
            <button class="btn-primary" id="btn-send-swap">Отправить предложение</button>
        </div>
    </div>
</div>

<style>
    .modal-subtitle {
        color: #666;
        margin-bottom: 20px;
        font-size: 14px;
    }

    .modal-info {
        display: flex;
        gap: 12px;
        padding: 16px;
        background: #e3f2fd;
        border-radius: 8px;
        color: #1976d2;
        font-size: 14px;
        margin: 20px 0 0;
    }

    .error-message {
        color: #d32f2f;
        font-size: 14px;
        margin-top: 6px;
        display: none;
    }
</style>

<script src="/assets/js/book-detail.js"></script>
<?php require 'layouts/footer.php'; ?>