<?php
/**
 * Toast Flash Message Helper
 * Washington Healthcare EMDM
 * Stores one-time flash messages in session for JS Toast display.
 */

require_once __DIR__ . '/../config/session.php';

class Toast {
    /** @var string Session key for flash messages */
    private const FLASH_KEY = 'flash_messages';

    /**
     * Add a flash message.
     *
     * @param string $message Message text
     * @param string $type success|error|warning|info
     * @return void
     */
    public static function flash(string $message, string $type = 'info'): void {
        if (!isset($_SESSION[self::FLASH_KEY])) {
            $_SESSION[self::FLASH_KEY] = [];
        }
        $_SESSION[self::FLASH_KEY][] = [
            'message' => $message,
            'type'    => $type,
        ];
    }

    /**
     * Add a success flash message.
     *
     * @param string $message
     * @return void
     */
    public static function success(string $message): void {
        self::flash($message, 'success');
    }

    /**
     * Add an error flash message.
     *
     * @param string $message
     * @return void
     */
    public static function error(string $message): void {
        self::flash($message, 'error');
    }

    /**
     * Add a warning flash message.
     *
     * @param string $message
     * @return void
     */
    public static function warning(string $message): void {
        self::flash($message, 'warning');
    }

    /**
     * Add an info flash message.
     *
     * @param string $message
     * @return void
     */
    public static function info(string $message): void {
        self::flash($message, 'info');
    }

    /**
     * Get all flash messages and clear them.
     *
     * @return array List of ['message' => ..., 'type' => ...]
     */
    public static function getAndClear(): array {
        $messages = $_SESSION[self::FLASH_KEY] ?? [];
        unset($_SESSION[self::FLASH_KEY]);
        return $messages;
    }

    /**
     * Check if any flash messages exist.
     *
     * @return bool
     */
    public static function hasAny(): bool {
        return !empty($_SESSION[self::FLASH_KEY]);
    }

    /**
     * Render flash messages as hidden data elements for JS Toast.
     * Call this once in the layout before closing </body>.
     *
     * @return string HTML
     */
    public static function render(): string {
        $messages = self::getAndClear();
        if (empty($messages)) {
            return '';
        }

        $html = '<div class="flash-messages" style="display:none;">\n';
        foreach ($messages as $msg) {
            $safeMsg = htmlspecialchars($msg['message'], ENT_QUOTES, 'UTF-8');
            $safeType = htmlspecialchars($msg['type'], ENT_QUOTES, 'UTF-8');
            $html .= "  <span data-flash-message=\"{$safeMsg}\" data-flash-type=\"{$safeType}\"></span>\n";
        }
        $html .= '</div>';
        return $html;
    }
}
