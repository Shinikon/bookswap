<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: /auth');
    exit;
}

$title = 'Добавить книгу';
require 'layouts/header.php';
?>

<div class="add-book-page">
    <div class="container">
        <h1 class="page-title">Добавить книгу</h1>

        <div class="auth-card" style="max-width: 600px; margin: 0 auto;">
            <form id="add-book-form">
                <div class="form-group">
                    <label for="title">Название *</label>
                    <input type="text" id="title" name="title" required placeholder="Введите название книги">
                </div>

                <div class="form-group">
                    <label for="author">Автор *</label>
                    <input type="text" id="author" name="author" required placeholder="Введите автора">
                </div>

                <div class="form-group">
                    <label for="isbn">ISBN</label>
                    <input type="text" id="isbn" name="isbn" placeholder="978-5-17-059803-5">
                </div>

                <div class="form-group">
                    <label for="condition">Состояние</label>
                    <select id="condition" name="condition_notes">
                        <option value="Отличное">Отличное</option>
                        <option value="Хорошее">Хорошее</option>
                        <option value="Среднее">Среднее</option>
                        <option value="Плохое">Плохое</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="exchange_type">Тип обмена</label>
                    <select id="exchange_type" name="exchange_type">
                        <option value="both">Аренда и обмен</option>
                        <option value="rent">Только аренда</option>
                        <option value="swap">Только обмен</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="max_rent_days">Максимальный срок аренды (дней)</label>
                    <input type="number" id="max_rent_days" name="max_rent_days" value="28" min="1" max="60">
                </div>

                <div class="form-group">
                    <label for="description">Описание</label>
                    <textarea id="description" name="description" rows="5"
                        placeholder="Расскажите о книге..."></textarea>
                </div>

                <div class="form-group">
                    <label for="cover">Обложка (URL)</label>
                    <input type="text" id="cover" name="cover_image" placeholder="https://example.com/cover.jpg">
                    <small class="hint">Укажите ссылку на изображение или оставьте пустым</small>
                </div>

                <button type="submit" class="btn-primary btn-large" style="width: 100%;">Добавить книгу</button>
            </form>
        </div>
    </div>
</div>

<style>
    .hint {
        display: block;
        font-size: 12px;
        color: #999;
        margin-top: 5px;
    }
</style>

<script>
    document.getElementById('add-book-form').addEventListener('submit', async (e) => {
        e.preventDefault();

        const formData = new FormData(e.target);
        const submitBtn = e.target.querySelector('button[type="submit"]');
        const originalText = submitBtn.textContent;

        // Данные для отправки
        const data = {
            title: formData.get('title'),
            author: formData.get('author'),
            isbn: formData.get('isbn') || null,
            description: formData.get('description') || null,
            condition_notes: formData.get('condition_notes'),
            exchange_type: formData.get('exchange_type'),
            max_rent_days: parseInt(formData.get('max_rent_days')) || 28,
            cover_image: formData.get('cover_image') || null
        };

        console.log('Sending data:', data);

        submitBtn.disabled = true;
        submitBtn.textContent = 'Добавление...';

        try {
            const response = await fetch('/api/books', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(data)
            });

            const result = await response.json();
            console.log('Response:', result);

            if (result.success) {
                alert('Книга успешно добавлена!');
                window.location.href = '/profile?tab=library';
            } else {
                alert(result.message || 'Ошибка добавления книги');
            }
        } catch (error) {
            console.error('Error:', error);
            alert('Ошибка соединения с сервером');
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = originalText;
        }
    });
</script>

<?php require 'layouts/footer.php'; ?>