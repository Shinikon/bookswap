<?php
if (isset($_SESSION['user_id'])) {
    header('Location: /profile');
    exit;
}

$title = 'Вход';
require 'layouts/header.php';
?>

<div class="auth-page">
    <div class="container">
        <div class="auth-card">
            <h2>Вход в BookSwap</h2>
            <p>Введите свои данные для входа в систему</p>

            <form id="login-form">
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" placeholder="your@email.com" required>
                </div>

                <div class="form-group">
                    <label>Пароль</label>
                    <input type="password" name="password" required>
                </div>

                <button type="submit" class="btn-primary btn-large">Войти</button>

                <div class="auth-footer">
                    <p>Нет аккаунта? <a href="/register">Зарегистрироваться</a></p>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="/assets/js/auth.js"></script>
<?php require 'layouts/footer.php'; ?>