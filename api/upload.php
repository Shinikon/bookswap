<?php
require_once __DIR__ . '/../app/helpers/ImageOptimizer.php';

if (!isset($_FILES['file'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Файл не загружен']);
    exit;
}

$optimizer = new ImageOptimizer();
$result = $optimizer->optimize($_FILES['file']);

if ($result) {
    echo json_encode([
        'success' => true,
        'path' => $result,
        'original_size' => $_FILES['file']['size'],
        'optimized' => true
    ]);
} else {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Ошибка оптимизации']);
}
?>