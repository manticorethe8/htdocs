<?php
/**
 * Audit Trail Logger
 * Washington Healthcare EMDM
 * Logs every database write action for compliance and traceability.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/Auth.php';

class AuditTrail {
    /**
     * Log an action to the audit_trail table.
     * Every DB write must call this method.
     *
     * @param string $tableName Table being modified
     * @param string|int $recordId ID of the affected record
     * @param string $action Action type: create, update, delete, view, login, logout, etc.
     * @param array|null $oldValues Previous values (for updates/deletes)
     * @param array|null $newValues New values (for creates/updates)
     * @return bool
     */
    public static function log(
        string $tableName,
        string|int $recordId,
        string $action,
        ?array $oldValues = null,
        ?array $newValues = null
    ): bool {
        try {
            $performedBy = Auth::id();
            $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
            $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;

            // Filter out sensitive fields from audit logs
            $sensitiveFields = ['password_hash', 'password', 'mfa_secret', 'token_hash', 'ssn'];
            if ($oldValues !== null) {
                foreach ($sensitiveFields as $field) {
                    if (isset($oldValues[$field])) {
                        $oldValues[$field] = '[REDACTED]';
                    }
                }
            }
            if ($newValues !== null) {
                foreach ($sensitiveFields as $field) {
                    if (isset($newValues[$field])) {
                        $newValues[$field] = '[REDACTED]';
                    }
                }
            }

            Database::query(
                "INSERT INTO audit_trail 
                 (table_name, record_id, action, old_values, new_values, performed_by, ip_address, user_agent, performed_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())",
                [
                    $tableName,
                    (string)$recordId,
                    $action,
                    $oldValues !== null ? json_encode($oldValues) : null,
                    $newValues !== null ? json_encode($newValues) : null,
                    $performedBy,
                    $ipAddress,
                    $userAgent
                ]
            );
            return true;
        } catch (PDOException $e) {
            error_log("[AUDIT ERROR] Failed to log audit trail: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Log a Master Admin specific action to master_admin_audit.
     * Every Master Admin action must call this method.
     *
     * @param int $masterAdminId Master admin account ID
     * @param string $action Action description
     * @param string|null $targetTable Table affected
     * @param string|null $targetRecordId Record affected
     * @param array|null $details Additional details
     * @return bool
     */
    public static function logMasterAdmin(
        int $masterAdminId,
        string $action,
        ?string $targetTable = null,
        ?string $targetRecordId = null,
        ?array $details = null
    ): bool {
        try {
            $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
            $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;

            Database::query(
                "INSERT INTO master_admin_audit 
                 (master_admin_id, action, target_table, target_record_id, details, ip_address, user_agent, performed_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, NOW())",
                [
                    $masterAdminId,
                    $action,
                    $targetTable,
                    $targetRecordId,
                    $details !== null ? json_encode($details) : null,
                    $ipAddress,
                    $userAgent
                ]
            );
            return true;
        } catch (PDOException $e) {
            error_log("[AUDIT ERROR] Failed to log master admin audit: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get audit trail for a specific record.
     *
     * @param string $tableName
     * @param string|int $recordId
     * @param int $limit
     * @return array
     */
    public static function getRecordHistory(string $tableName, string|int $recordId, int $limit = 50): array {
        try {
            return Database::fetchAll(
                "SELECT at.*, su.username, su.first_name, su.last_name
                 FROM audit_trail at
                 LEFT JOIN system_users su ON at.performed_by = su.id
                 WHERE at.table_name = ? AND at.record_id = ?
                 ORDER BY at.performed_at DESC
                 LIMIT ?",
                [$tableName, (string)$recordId, $limit]
            );
        } catch (PDOException $e) {
            error_log("[AUDIT ERROR] Failed to get record history: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get recent audit trail entries.
     *
     * @param int $limit
     * @return array
     */
    public static function getRecent(int $limit = 50): array {
        try {
            return Database::fetchAll(
                "SELECT at.*, su.username, su.first_name, su.last_name
                 FROM audit_trail at
                 LEFT JOIN system_users su ON at.performed_by = su.id
                 ORDER BY at.performed_at DESC
                 LIMIT ?",
                [$limit]
            );
        } catch (PDOException $e) {
            error_log("[AUDIT ERROR] Failed to get recent audit: " . $e->getMessage());
            return [];
        }
    }
}
