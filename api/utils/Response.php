<?php

class Response
{
    public static function setHeaders(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Accept, X-User-Role, Authorization');
    }

    public static function json(int $statusCode, $payload = null, array $extraHeaders = []): void
    {
        self::setHeaders();
        header('Access-Control-Expose-Headers: Location');

        foreach ($extraHeaders as $name => $value) {
            header("{$name}: {$value}");
        }

        http_response_code($statusCode);

        if ($statusCode === 204 || $payload === null) {
            exit;
        }

        echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function noContent(array $extraHeaders = []): void
    {
        self::json(204, null, $extraHeaders);
    }
    
    public static function error(int $statusCode, string $errorCode, string $message, array $details = []): void
    {
        $body = [
            'status' => $statusCode,
            'error_code' => $errorCode,
            'message' => $message
        ];

        if (!empty($details)) {
            $body['details'] = $details;
        }

        self::json($statusCode, $body);
    }
}
