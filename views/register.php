<?php
if (isset($_SESSION['user_id'])) {
    header('Location: /profile');
    exit;
}

$title = 'Регистрация';
require 'layouts/header.php';
?>

<div class="auth-page">
    <div class="container">
        <div class="auth-card">
            <h2>Регистрация в BookSwap</h2>
            <p>Создайте аккаунт для обмена книгами</p>

            <form id="register-form">
                <div class="form-group">
                    <label>Имя</label>
                    <input type="text" name="full_name" placeholder="Иванов Иван" required>
                </div>

                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" placeholder="your@email.com" required>
                </div>

                <div class="form-group">
                    <label>Телефон</label>
                    <input type="tel" id="phone" name="phone" placeholder="+7 (999) 123-45-67">
                </div>

                <div class="form-group">
                    <label>Пароль</label>
                    <input type="password" name="password" required>
                </div>

                <div class="form-group">
                    <label>Подтвердите пароль</label>
                    <input type="password" name="confirm_password" required>
                </div>

                <button type="submit" class="btn-primary btn-large">Зарегистрироваться</button>

                <div class="auth-footer">
                    <p>Уже есть аккаунт? <a href="/auth">Войти</a></p>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="/assets/js/register.js"></script>
<?php require 'layouts/footer.php'; ?>