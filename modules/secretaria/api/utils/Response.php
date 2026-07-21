<?php
class Response {
    private static function prepare(): void {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-cache, must-revalidate');
        }
    }

    public static function success($data = null, $meta = null, int $statusCode = 200): void {
        self::prepare();
        http_response_code($statusCode);
        $response = [
            'success' => true,
            'data' => $data,
            'timestamp' => date('c')
        ];
        if ($meta !== null) {
            $response['meta'] = $meta;
        }
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function error(string $message, int $statusCode = 400, $details = null): void {
        self::prepare();
        http_response_code($statusCode);
        $response = [
            'success' => false,
            'error' => $message,
            'timestamp' => date('c')
        ];
        if ($details !== null) {
            $response['details'] = $details;
        }
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function validation(array $errors): void {
        self::error('Erro de validação', 422, $errors);
    }
}
?>
