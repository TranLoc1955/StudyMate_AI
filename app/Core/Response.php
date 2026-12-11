<?php
namespace App\Core;

class Response
{
    public static function json(
        int $statusCode = 200,
        mixed $data = null,
        string $message = '',
        mixed $errors = null,
        mixed $meta = null
    ): void {
        if (!headers_sent()) {
            http_response_code($statusCode);
            header('Content-Type: application/json; charset=utf-8');
        }

        $isSuccess = ($statusCode >= 200 && $statusCode < 300);

        $payload = [
            'success'     => $isSuccess,
            'status_code' => $statusCode,
            'message'     => $message,
            'data'        => $data,
            'errors'      => $errors,
            'meta'        => $meta,
        ];

        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function success(mixed $data = null, string $message = 'Thao tác thành công', int $statusCode = 200, mixed $meta = null): void
    {
        self::json($statusCode, $data, $message, null, $meta);
    }

    public static function created(mixed $data = null, string $message = 'Tạo thành công'): void
    {
        self::json(201, $data, $message, null, null);
    }

    public static function error(string $message = 'Đã xảy ra lỗi', int $statusCode = 400, mixed $errors = null): void
    {
        self::json($statusCode, null, $message, $errors, null);
    }

    public static function notFound(string $message = 'Không tìm thấy tài nguyên'): void
    {
        self::json(404, null, $message, null, null);
    }

    public static function unauthorized(string $message = 'Chưa đăng nhập hoặc phiên đã hết hạn'): void
    {
        self::json(401, null, $message, null, null);
    }

    public static function forbidden(string $message = 'Bạn không có quyền thực hiện thao tác này'): void
    {
        self::json(403, null, $message, null, null);
    }

    public static function unprocessable(mixed $errors, string $message = 'Dữ liệu không hợp lệ'): void
    {
        self::json(422, null, $message, $errors, null);
    }

    public static function redirect(string $url): void
    {
        header("Location: $url");
        exit;
    }
}
