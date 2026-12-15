<?php
/**
 * JSON Response Wrapper
 * Washington Healthcare EMDM
 * Standardized API response formatting.
 */

class Response {
    /**
     * Send a JSON success response.
     *
     * @param mixed $data Response data
     * @param string $message Success message
     * @param int $code HTTP status code
     * @return void
     */
    public static function success(mixed $data = null, string $message = 'Success', int $code = 200): void {
        self::send(true, $data, $message, null, $code);
    }

    /**
     * Send a JSON error response.
     *
     * @param string $message Error message
     * @param array|null $errors Detailed validation errors
     * @param int $code HTTP status code
     * @param mixed $data Additional data
     * @return void
     */
    public static function error(string $message = 'Error', ?array $errors = null, int $code = 400, mixed $data = null): void {
        self::send(false, $data, $message, $errors, $code);
    }

    /**
     * Send a JSON response and exit.
     *
     * @param bool $success
     * @param mixed $data
     * @param string $message
     * @param array|null $errors
     * @param int $code
     * @return void
     */
    private static function send(bool $success, mixed $data, string $message, ?array $errors, int $code): void {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');

        $response = [
            'success' => $success,
            'message' => $message,
            'timestamp' => date('c'),
        ];

        if ($data !== null) {
            $response['data'] = $data;
        }

        if ($errors !== null) {
            $response['errors'] = $errors;
        }

        echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Send a paginated response.
     *
     * @param array $items Items for current page
     * @param int $total Total record count
     * @param int $page Current page
     * @param int $perPage Items per page
     * @param string $message
     * @return void
     */
    public static function paginated(array $items, int $total, int $page, int $perPage, string $message = 'Success'): void {
        $totalPages = (int)ceil($total / $perPage);
        $data = [
            'items' => $items,
            'pagination' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => $totalPages,
                'has_next' => $page < $totalPages,
                'has_prev' => $page > 1,
            ]
        ];
        self::success($data, $message);
    }

    /**
     * Redirect with a flash message.
     *
     * @param string $url
     * @param string $message
     * @param string $type success|error|warning|info
     * @return void
     */
    public static function redirect(string $url, string $message = '', string $type = 'info'): void {
        if (!empty($message)) {
            SessionManager::set('flash_message', $message);
            SessionManager::set('flash_type', $type);
        }
        header('Location: ' . $url);
        exit;
    }

    /**
     * Get and clear flash message.
     *
     * @return array ['message'=>string, 'type'=>string]
     */
    public static function getFlash(): array {
        $message = SessionManager::get('flash_message', '');
        $type = SessionManager::get('flash_type', 'info');
        SessionManager::remove('flash_message');
        SessionManager::remove('flash_type');
        return ['message' => $message, 'type' => $type];
    }
}
