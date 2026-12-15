<?php
/**
 * Encryption Manager
 * Washington Healthcare EMDM
 * AES-256 encryption/decryption for sensitive fields.
 */

require_once __DIR__ . '/../config/env.php';

class Encryption {
    /** @var string Cipher method */
    private const CIPHER = 'AES-256-GCM';

    /** @var int Tag length for GCM */
    private const TAG_LENGTH = 16;

    /** @var int IV length */
    private const IV_LENGTH = 12;

    /** @var string|null Cached encryption key */
    private static ?string $key = null;

    /**
     * Get the encryption key from environment.
     *
     * @return string
     * @throws Exception If key is not configured
     */
    private static function getKey(): string {
        if (self::$key === null) {
            $key = Env::get('APP_ENCRYPTION_KEY', '');
            if (empty($key)) {
                throw new Exception('Encryption key not configured. Set APP_ENCRYPTION_KEY in environment.');
            }
            // Derive a 32-byte key using SHA-256
            self::$key = hash('sha256', $key, true);
        }
        return self::$key;
    }

    /**
     * Encrypt a value.
     *
     * @param string $value Plain text value
     * @return string Base64-encoded encrypted value with IV and tag
     * @throws Exception
     */
    public static function encrypt(string $value): string {
        if (empty($value)) {
            return $value;
        }

        $key = self::getKey();
        $iv = random_bytes(self::IV_LENGTH);
        $tag = '';

        $encrypted = openssl_encrypt(
            $value,
            self::CIPHER,
            $key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            '',
            self::TAG_LENGTH
        );

        if ($encrypted === false) {
            throw new Exception('Encryption failed: ' . openssl_error_string());
        }

        // Combine IV + tag + ciphertext and base64 encode
        return base64_encode($iv . $tag . $encrypted);
    }

    /**
     * Decrypt a value.
     *
     * @param string $value Base64-encoded encrypted value
     * @return string Decrypted plain text
     * @throws Exception
     */
    public static function decrypt(string $value): string {
        if (empty($value)) {
            return $value;
        }

        $key = self::getKey();
        $data = base64_decode($value, true);

        if ($data === false || strlen($data) < (self::IV_LENGTH + self::TAG_LENGTH)) {
            throw new Exception('Invalid encrypted data format.');
        }

        $iv = substr($data, 0, self::IV_LENGTH);
        $tag = substr($data, self::IV_LENGTH, self::TAG_LENGTH);
        $ciphertext = substr($data, self::IV_LENGTH + self::TAG_LENGTH);

        $decrypted = openssl_decrypt(
            $ciphertext,
            self::CIPHER,
            $key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );

        if ($decrypted === false) {
            throw new Exception('Decryption failed: invalid key or corrupted data.');
        }

        return $decrypted;
    }

    /**
     * Check if a value appears to be encrypted.
     *
     * @param string $value
     * @return bool
     */
    public static function isEncrypted(string $value): bool {
        if (empty($value)) {
            return false;
        }
        $decoded = base64_decode($value, true);
        if ($decoded === false) {
            return false;
        }
        // Check if length matches expected format (IV + tag + minimum ciphertext)
        return strlen($decoded) >= (self::IV_LENGTH + self::TAG_LENGTH + 1);
    }

    /**
     * Encrypt multiple fields in an array.
     *
     * @param array $data Associative array
     * @param array $fields Fields to encrypt
     * @return array
     */
    public static function encryptFields(array $data, array $fields): array {
        foreach ($fields as $field) {
            if (isset($data[$field]) && !empty($data[$field]) && !self::isEncrypted($data[$field])) {
                $data[$field] = self::encrypt($data[$field]);
            }
        }
        return $data;
    }

    /**
     * Decrypt multiple fields in an array.
     *
     * @param array $data Associative array
     * @param array $fields Fields to decrypt
     * @return array
     */
    public static function decryptFields(array $data, array $fields): array {
        foreach ($fields as $field) {
            if (isset($data[$field]) && !empty($data[$field]) && self::isEncrypted($data[$field])) {
                try {
                    $data[$field] = self::decrypt($data[$field]);
                } catch (Exception $e) {
                    error_log("[ENCRYPTION ERROR] Failed to decrypt field {$field}: " . $e->getMessage());
                }
            }
        }
        return $data;
    }
}
