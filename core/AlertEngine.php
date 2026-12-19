<?php
/**
 * Alert Engine
 * Washington Healthcare EMDM
 * Scans data and generates system alerts for critical, warning, workforce, and security events.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/Auth.php';

class AlertEngine {
    /** @var array Alert severity configuration */
    private static array $alertConfig = [];

    /**
     * Scan the entire system and generate all applicable alerts.
     *
     * @return int Number of alerts generated
     */
    public static function scan(): int {
        $count = 0;
        $count += self::scanLicenseExpiry();
        $count += self::scanContractExpiry();
        $count += self::scanMedicalFitness();
        $count += self::scanTBScreening();
        $count += self::scanVaccinations();
        $count += self::scanCertifications();
        $count += self::scanProbationEnd();
        $count += self::scanEMRAccess();
        $count += self::scanDormantAccounts();
        $count += self::scanRoleExpirations();
        $count += self::scanWorkforceRules();
        return $count;
    }

    /**
     * Generate a single alert if not already active for the same issue.
     *
     * @param string $type critical|warning|workforce|security|info
     * @param string $code Unique alert code
     * @param string $title
     * @param string $message
     * @param string|null $relatedTable
     * @param string|null $relatedRecordId
     * @return bool
     */
    public static function generate(
        string $type,
        string $code,
        string $title,
        string $message,
        ?string $relatedTable = null,
        ?string $relatedRecordId = null
    ): bool {
        try {
            // Check if an unresolved alert already exists for this record and code
            $existing = Database::fetchOne(
                "SELECT id FROM system_alerts 
                 WHERE alert_code = ? AND related_table = ? AND related_record_id = ? AND is_resolved = 0
                 LIMIT 1",
                [$code, $relatedTable, $relatedRecordId]
            );

            if ($existing) {
                return false; // Alert already active
            }

            Database::query(
                "INSERT INTO system_alerts 
                 (alert_type, alert_code, title, message, related_table, related_record_id, triggered_at, is_resolved)
                 VALUES (?, ?, ?, ?, ?, ?, NOW(), 0)",
                [$type, $code, $title, $message, $relatedTable, $relatedRecordId]
            );
            return true;
        } catch (PDOException $e) {
            error_log("[ALERT ENGINE ERROR] Failed to generate alert: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Scan for license expiry alerts.
     *
     * @return int
     */
    private static function scanLicenseExpiry(): int {
        $count = 0;
        try {
            // Critical: <= 30 days
            $critical = Database::fetchAll(
                "SELECT id, employee_id, license_type, expiry_date, 
                        DATEDIFF(expiry_date, CURDATE()) as days_remaining
                 FROM clinical_credentials
                 WHERE is_active = 1 AND expiry_date IS NOT NULL
                 AND DATEDIFF(expiry_date, CURDATE()) BETWEEN 0 AND ?",
                [ALERT_LICENSE_CRITICAL_DAYS]
            );
            foreach ($critical as $row) {
                if (self::generate(
                    'critical',
                    'LICENSE_EXPIRY_CRITICAL',
                    'License Expiring Soon',
                    "License {$row['license_type']} for employee {$row['employee_id']} expires in {$row['days_remaining']} days ({$row['expiry_date']}).",
                    'clinical_credentials',
                    (string)$row['id']
                )) {
                    $count++;
                }
            }

            // Expired
            $expired = Database::fetchAll(
                "SELECT id, employee_id, license_type, expiry_date
                 FROM clinical_credentials
                 WHERE is_active = 1 AND expiry_date IS NOT NULL AND expiry_date < CURDATE()"
            );
            foreach ($expired as $row) {
                if (self::generate(
                    'critical',
                    'LICENSE_EXPIRED',
                    'License Expired',
                    "License {$row['license_type']} for employee {$row['employee_id']} expired on {$row['expiry_date']}.",
                    'clinical_credentials',
                    (string)$row['id']
                )) {
                    $count++;
                }
            }

            // Warning: 31-90 days
            $warning = Database::fetchAll(
                "SELECT id, employee_id, license_type, expiry_date,
                        DATEDIFF(expiry_date, CURDATE()) as days_remaining
                 FROM clinical_credentials
                 WHERE is_active = 1 AND expiry_date IS NOT NULL
                 AND DATEDIFF(expiry_date, CURDATE()) BETWEEN ? AND ?",
                [ALERT_LICENSE_CRITICAL_DAYS + 1, ALERT_LICENSE_WARNING_DAYS]
            );
            foreach ($warning as $row) {
                if (self::generate(
                    'warning',
                    'LICENSE_EXPIRY_WARNING',
                    'License Expiry Approaching',
                    "License {$row['license_type']} for employee {$row['employee_id']} expires in {$row['days_remaining']} days.",
                    'clinical_credentials',
                    (string)$row['id']
                )) {
                    $count++;
                }
            }
        } catch (PDOException $e) {
            error_log("[ALERT ENGINE ERROR] License scan failed: " . $e->getMessage());
        }
        return $count;
    }

    /**
     * Scan for contract expiry alerts.
     *
     * @return int
     */
    private static function scanContractExpiry(): int {
        $count = 0;
        try {
            $critical = Database::fetchAll(
                "SELECT employee_id, contract_end_date, first_name, father_name,
                        DATEDIFF(contract_end_date, CURDATE()) as days_remaining
                 FROM employees
                 WHERE employment_status = 'active' AND contract_end_date IS NOT NULL
                 AND DATEDIFF(contract_end_date, CURDATE()) BETWEEN 0 AND ?",
                [ALERT_CONTRACT_CRITICAL_DAYS]
            );
            foreach ($critical as $row) {
                if (self::generate(
                    'critical',
                    'CONTRACT_EXPIRY_CRITICAL',
                    'Contract Ending Soon',
                    "Contract for {$row['first_name']} {$row['father_name']} ({$row['employee_id']}) ends in {$row['days_remaining']} days.",
                    'employees',
                    $row['employee_id']
                )) {
                    $count++;
                }
            }
        } catch (PDOException $e) {
            error_log("[ALERT ENGINE ERROR] Contract scan failed: " . $e->getMessage());
        }
        return $count;
    }

    /**
     * Scan for medical fitness expiry.
     *
     * @return int
     */
    private static function scanMedicalFitness(): int {
        $count = 0;
        try {
            $rows = Database::fetchAll(
                "SELECT ch.id, ch.employee_id, ch.medical_fitness_expiry_date, e.first_name, e.father_name
                 FROM compliance_health ch
                 JOIN employees e ON ch.employee_id = e.employee_id
                 WHERE ch.medical_fitness_expiry_date IS NOT NULL
                 AND ch.medical_fitness_expiry_date < CURDATE()"
            );
            foreach ($rows as $row) {
                if (self::generate(
                    'critical',
                    'MEDICAL_FITNESS_EXPIRED',
                    'Medical Fitness Expired',
                    "Medical fitness for {$row['first_name']} {$row['father_name']} ({$row['employee_id']}) has expired.",
                    'compliance_health',
                    (string)$row['id']
                )) {
                    $count++;
                }
            }
        } catch (PDOException $e) {
            error_log("[ALERT ENGINE ERROR] Medical fitness scan failed: " . $e->getMessage());
        }
        return $count;
    }

    /**
     * Scan for overdue TB screening.
     *
     * @return int
     */
    private static function scanTBScreening(): int {
        $count = 0;
        try {
            $rows = Database::fetchAll(
                "SELECT ch.id, ch.employee_id, ch.tb_screening_date, e.first_name, e.father_name
                 FROM compliance_health ch
                 JOIN employees e ON ch.employee_id = e.employee_id
                 WHERE ch.tb_screening_date IS NOT NULL
                 AND DATEDIFF(CURDATE(), ch.tb_screening_date) > (? * 30)",
                [ALERT_TB_OVERDUE_MONTHS]
            );
            foreach ($rows as $row) {
                if (self::generate(
                    'critical',
                    'TB_SCREENING_OVERDUE',
                    'TB Screening Overdue',
                    "TB screening for {$row['first_name']} {$row['father_name']} ({$row['employee_id']}) is overdue.",
                    'compliance_health',
                    (string)$row['id']
                )) {
                    $count++;
                }
            }
        } catch (PDOException $e) {
            error_log("[ALERT ENGINE ERROR] TB screening scan failed: " . $e->getMessage());
        }
        return $count;
    }

    /**
     * Scan for missing mandatory vaccinations.
     *
     * @return int
     */
    private static function scanVaccinations(): int {
        $count = 0;
        try {
            // This is a simplified check; full implementation would check per-vaccine requirements
            $rows = Database::fetchAll(
                "SELECT ch.id, ch.employee_id, e.first_name, e.father_name
                 FROM compliance_health ch
                 JOIN employees e ON ch.employee_id = e.employee_id
                 WHERE ch.vaccination_mandatory = 1 AND ch.vaccination_date IS NULL"
            );
            foreach ($rows as $row) {
                if (self::generate(
                    'warning',
                    'VACCINATION_MISSING',
                    'Mandatory Vaccination Missing',
                    "Mandatory vaccination missing for {$row['first_name']} {$row['father_name']} ({$row['employee_id']}).",
                    'compliance_health',
                    (string)$row['id']
                )) {
                    $count++;
                }
            }
        } catch (PDOException $e) {
            error_log("[ALERT ENGINE ERROR] Vaccination scan failed: " . $e->getMessage());
        }
        return $count;
    }

    /**
     * Scan for certification expiry.
     *
     * @return int
     */
    private static function scanCertifications(): int {
        $count = 0;
        try {
            $rows = Database::fetchAll(
                "SELECT id, employee_id, program_name, end_date,
                        DATEDIFF(end_date, CURDATE()) as days_remaining
                 FROM training_records
                 WHERE completion_status = 'completed' AND end_date IS NOT NULL
                 AND DATEDIFF(end_date, CURDATE()) BETWEEN 0 AND ?",
                [ALERT_CERT_WARNING_DAYS]
            );
            foreach ($rows as $row) {
                if (self::generate(
                    'warning',
                    'CERTIFICATION_EXPIRY',
                    'Certification Expiring',
                    "Certification {$row['program_name']} for {$row['employee_id']} expires in {$row['days_remaining']} days.",
                    'training_records',
                    (string)$row['id']
                )) {
                    $count++;
                }
            }
        } catch (PDOException $e) {
            error_log("[ALERT ENGINE ERROR] Certification scan failed: " . $e->getMessage());
        }
        return $count;
    }

    /**
     * Scan for approaching probation end.
     *
     * @return int
     */
    private static function scanProbationEnd(): int {
        $count = 0;
        try {
            $rows = Database::fetchAll(
                "SELECT employee_id, first_name, father_name, probation_end_date,
                        DATEDIFF(probation_end_date, CURDATE()) as days_remaining
                 FROM employees
                 WHERE employment_status = 'active' AND probation_end_date IS NOT NULL
                 AND DATEDIFF(probation_end_date, CURDATE()) BETWEEN 0 AND ?",
                [ALERT_PROBATION_WARNING_DAYS]
            );
            foreach ($rows as $row) {
                if (self::generate(
                    'warning',
                    'PROBATION_END_APPROACHING',
                    'Probation End Approaching',
                    "Probation for {$row['first_name']} {$row['father_name']} ({$row['employee_id']}) ends in {$row['days_remaining']} days.",
                    'employees',
                    $row['employee_id']
                )) {
                    $count++;
                }
            }
        } catch (PDOException $e) {
            error_log("[ALERT ENGINE ERROR] Probation scan failed: " . $e->getMessage());
        }
        return $count;
    }

    /**
     * Scan for EMR access anomalies.
     *
     * @return int
     */
    private static function scanEMRAccess(): int {
        $count = 0;
        try {
            // Terminated employees with active EMR access
            $rows = Database::fetchAll(
                "SELECT e.employee_id, e.first_name, e.father_name
                 FROM employees e
                 WHERE e.employment_status = 'terminated'
                 AND EXISTS (SELECT 1 FROM employee_privileges ep 
                             WHERE ep.employee_id = e.employee_id 
                             AND ep.privilege_type_id = (SELECT id FROM privilege_types WHERE privilege_code = 'EMR-FULL' LIMIT 1)
                             AND ep.is_active = 1)"
            );
            foreach ($rows as $row) {
                if (self::generate(
                    'critical',
                    'EMR_ACCESS_TERMINATED',
                    'EMR Access for Terminated Employee',
                    "Terminated employee {$row['first_name']} {$row['father_name']} ({$row['employee_id']}) still has EMR access.",
                    'employees',
                    $row['employee_id']
                )) {
                    $count++;
                }
            }
        } catch (PDOException $e) {
            error_log("[ALERT ENGINE ERROR] EMR scan failed: " . $e->getMessage());
        }
        return $count;
    }

    /**
     * Scan for dormant privileged accounts.
     *
     * @return int
     */
    private static function scanDormantAccounts(): int {
        $count = 0;
        try {
            $rows = Database::fetchAll(
                "SELECT su.id, su.username, su.last_login_at
                 FROM system_users su
                 JOIN user_role_assignments ura ON su.id = ura.user_id
                 JOIN roles r ON ura.role_id = r.id
                 WHERE su.is_active = 1 AND su.last_login_at IS NOT NULL
                 AND DATEDIFF(CURDATE(), su.last_login_at) > ?
                 AND r.role_code IN ('MASTER_ADMIN', 'IT_SEC', 'HR_ADMIN')",
                [ALERT_DORMANT_ACCOUNT_DAYS]
            );
            foreach ($rows as $row) {
                if (self::generate(
                    'security',
                    'DORMANT_PRIVILEGED_ACCOUNT',
                    'Dormant Privileged Account',
                    "Privileged account {$row['username']} has been dormant for over " . ALERT_DORMANT_ACCOUNT_DAYS . " days.",
                    'system_users',
                    (string)$row['id']
                )) {
                    $count++;
                }
            }
        } catch (PDOException $e) {
            error_log("[ALERT ENGINE ERROR] Dormant account scan failed: " . $e->getMessage());
        }
        return $count;
    }

    /**
     * Scan for expiring roles and permissions.
     *
     * @return int
     */
    private static function scanRoleExpirations(): int {
        $count = 0;
        try {
            $roles = Database::fetchAll(
                "SELECT ura.id, ura.user_id, ura.expires_at, r.role_name, su.username
                 FROM user_role_assignments ura
                 JOIN roles r ON ura.role_id = r.id
                 JOIN system_users su ON ura.user_id = su.id
                 WHERE ura.is_active = 1 AND ura.expires_at IS NOT NULL
                 AND DATEDIFF(ura.expires_at, NOW()) BETWEEN 0 AND ?",
                [ALERT_ROLE_EXPIRING_DAYS]
            );
            foreach ($roles as $row) {
                if (self::generate(
                    'warning',
                    'ROLE_EXPIRING',
                    'Role Expiring Soon',
                    "Role {$row['role_name']} for {$row['username']} expires soon.",
                    'user_role_assignments',
                    (string)$row['id']
                )) {
                    $count++;
                }
            }
        } catch (PDOException $e) {
            error_log("[ALERT ENGINE ERROR] Role expiration scan failed: " . $e->getMessage());
        }
        return $count;
    }

    /**
     * Scan workforce rules (simplified).
     *
     * @return int
     */
    private static function scanWorkforceRules(): int {
        // Full implementation would check shift double-booking, rest periods, weekly hours
        // This is a placeholder for the core engine
        return 0;
    }

    /**
     * Get active alert counts grouped by type.
     *
     * @return array
     */
    public static function getAlertCounts(): array {
        try {
            $rows = Database::fetchAll(
                "SELECT alert_type, COUNT(*) as count 
                 FROM system_alerts 
                 WHERE is_resolved = 0 
                 GROUP BY alert_type"
            );
            $counts = ['critical' => 0, 'warning' => 0, 'workforce' => 0, 'security' => 0, 'info' => 0];
            foreach ($rows as $row) {
                $counts[$row['alert_type']] = (int)$row['count'];
            }
            return $counts;
        } catch (PDOException $e) {
            error_log("[ALERT ENGINE ERROR] Failed to get alert counts: " . $e->getMessage());
            return ['critical' => 0, 'warning' => 0, 'workforce' => 0, 'security' => 0, 'info' => 0];
        }
    }
}
