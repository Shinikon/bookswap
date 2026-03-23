<?php
/**
 * Response Class
 * Унифицированный ответ от сервера в формате JSON
 */

class Response
{

    /**
     * Отправка JSON ответа
     * 
     * @param mixed $data Данные для отправки
     * @param int $statusCode HTTP статус код
     * @return void
     */
    public static function json($data, $statusCode = 200)
    {
        // Устанавливаем HTTP статус код
        http_response_code($statusCode);

        // Устанавливаем заголовки
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');

        // Форматируем JSON для читаемости
        $options = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

        // Отправляем ответ
        echo json_encode($data, $options);
        exit;
    }

    /**
     * Успешный ответ
     * 
     * @param string $message Сообщение об успехе
     * @param array $data Дополнительные данные
     * @param int $code HTTP статус код
     * @return void
     */
    public static function success($message = 'Успешно', $data = [], $code = 200)
    {
        return self::json([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'timestamp' => time()
        ], $code);
    }

    /**
     * Ответ с ошибкой
     * 
     * @param string $message Сообщение об ошибке
     * @param int $code HTTP статус код
     * @param array $errors Детальные ошибки (для валидации)
     * @return void
     */
    public static function error($message = 'Ошибка', $code = 400, $errors = [])
    {
        $response = [
            'success' => false,
            'message' => $message,
            'timestamp' => time()
        ];

        // Добавляем детальные ошибки, если есть
        if (!empty($errors)) {
            $response['errors'] = $errors;
        }

        return self::json($response, $code);
    }

    /**
     * Ответ с перенаправлением (для AJAX)
     * 
     * @param string $url URL для перенаправления
     * @param string $message Сообщение
     * @return void
     */
    public static function redirect($url, $message = 'Перенаправление')
    {
        return self::json([
            'success' => true,
            'message' => $message,
            'redirect' => $url,
            'timestamp' => time()
        ], 302);
    }

    /**
     * Ответ с валидационными ошибками
     * 
     * @param array $errors Ошибки валидации
     * @param string $message Общее сообщение
     * @return void
     */
    public static function validationError($errors, $message = 'Ошибка валидации')
    {
        return self::error($message, 422, $errors);
    }

    /**
     * Ответ "Не авторизован"
     * 
     * @param string $message Сообщение
     * @return void
     */
    public static function unauthorized($message = 'Требуется авторизация')
    {
        return self::error($message, 401);
    }

    /**
     * Ответ "Доступ запрещен"
     * 
     * @param string $message Сообщение
     * @return void
     */
    public static function forbidden($message = 'Доступ запрещен')
    {
        return self::error($message, 403);
    }

    /**
     * Ответ "Не найдено"
     * 
     * @param string $message Сообщение
     * @return void
     */
    public static function notFound($message = 'Ресурс не найден')
    {
        return self::error($message, 404);
    }

    /**
     * Ответ с созданным ресурсом (201)
     * 
     * @param string $message Сообщение
     * @param array $data Данные созданного ресурса
     * @return void
     */
    public static function created($message = 'Создано успешно', $data = [])
    {
        return self::success($message, $data, 201);
    }

    /**
     * Ответ без содержимого (204)
     * 
     * @return void
     */
    public static function noContent()
    {
        http_response_code(204);
        exit;
    }

    /**
     * Отправка файла
     * 
     * @param string $filePath Путь к файлу
     * @param string $fileName Имя файла для скачивания
     * @return void
     */
    public static function file($filePath, $fileName = null)
    {
        if (!file_exists($filePath)) {
            return self::notFound('Файл не найден');
        }

        $fileName = $fileName ?? basename($filePath);

        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . filesize($filePath));

        readfile($filePath);
        exit;
    }

    /**
     * Отправка изображения
     * 
     * @param string $filePath Путь к изображению
     * @return void
     */
    public static function image($filePath)
    {
        if (!file_exists($filePath)) {
            return self::notFound('Изображение не найдено');
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $filePath);
        finfo_close($finfo);

        header('Content-Type: ' . $mimeType);
        header('Content-Length: ' . filesize($filePath));
        header('Cache-Control: public, max-age=86400');

        readfile($filePath);
        exit;
    }
}
?>