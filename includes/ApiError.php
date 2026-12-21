<?php

final class ApiError {
    public static function make(string $code, string $message, array $details = []): array {
        return [
            'status' => 'error',
            'code' => $code,
            'message' => $message,
            'details' => array_merge([
                'timestamp' => gmdate('c'),
            ], $details),
        ];
    }
}
