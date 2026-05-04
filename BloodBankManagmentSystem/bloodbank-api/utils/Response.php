<?php
class Response {
    public static function json($data, int $code = 200): void {
        http_response_code($code);
        echo json_encode($data);
        exit;
    }

    public static function success($data, string $message = 'Success', int $code = 200): void {
        self::json([
            'status' => 'success',
            'message' => $message,
            'data' => $data
        ], $code);
    }

    public static function error(string $message, int $code = 400): void {
        self::json([
            'status' => 'error',
            'message' => $message
        ], $code);
    }

    public static function unauthorized(string $message = 'Unauthorized'): void {
        self::error($message, 401);
    }

    public static function notFound(string $message = 'Not found'): void {
        self::error($message, 404);
    }

    public static function validationError(array $errors): void {
        self::json([
            'status' => 'error',
            'message' => 'Validation failed',
            'errors' => $errors
        ], 422);
    }
}