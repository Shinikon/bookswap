<?php
http_response_code(404);
$title = 'Страница не найдена';
require 'layouts/header.php';
?>

<div class="error-page">
    <div class="container">
        <h1>404</h1>
        <p>Страница не найдена</p>
        <a href="/" class="btn-primary">На главную</a>
    </div>
</div>

<style>
    .error-page {
        text-align: center;
        padding: 100px 0;
        min-height: 60vh;
        display: flex;
        align-items: center;
    }

    .error-page h1 {
        font-size: 72px;
        color: var(--primary);
        margin-bottom: 20px;
    }

    .error-page p {
        font-size: 24px;
        margin-bottom: 30px;
        color: var(--text-muted);
    }
</style>

<?php require 'layouts/footer.php'; ?>