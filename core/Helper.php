<?php
/**
 * Helper Utilities
 * Washington Healthcare EMDM
 * Date, age, money, and general helper functions.
 */

class Helper {
    /**
     * Calculate age from date of birth.
     *
     * @param string|null $dob Date of birth (Y-m-d)
     * @return int|null Age in years
     */
    public static function age(?string $dob): ?int {
        if (empty($dob)) {
            return null;
        }
        $birthDate = DateTime::createFromFormat('Y-m-d', $dob);
        if (!$birthDate) {
            return null;
        }
        $today = new DateTime();
        return $today->diff($birthDate)->y;
    }

    /**
     * Calculate difference between two dates in days.
     *
     * @param string|null $date1 First date (Y-m-d)
     * @param string|null $date2 Second date (Y-m-d)
     * @return int|null Difference in days
     */
    public static function dateDiff(?string $date1, ?string $date2): ?int {
        $d1 = DateTime::createFromFormat('Y-m-d', $date1);
        $d2 = DateTime::createFromFormat('Y-m-d', $date2);
        if (!$d1 || !$d2) {
            return null;
        }
        return (int)$d1->diff($d2)->format('%r%a');
    }

    /**
     * Format a monetary amount.
     *
     * @param float $amount
     * @param string $currency
     * @return string
     */
    public static function formatMoney(float $amount, string $currency = 'ETB'): string {
        return $currency . ' ' . number_format($amount, 2);
    }

    /**
     * Generate a secure temporary password.
     *
     * @param int $length
     * @return string
     */
    public static function tempPassword(int $length = 12): string {
        $upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        $lower = 'abcdefghjkmnpqrstuvwxyz';
        $numbers = '23456789';
        $special = '!@#$%^&*';
        $all = $upper . $lower . $numbers . $special;

        $password = '';
        $password .= $upper[random_int(0, strlen($upper) - 1)];
        $password .= $lower[random_int(0, strlen($lower) - 1)];
        $password .= $numbers[random_int(0, strlen($numbers) - 1)];
        $password .= $special[random_int(0, strlen($special) - 1)];

        for ($i = 4; $i < $length; $i++) {
            $password .= $all[random_int(0, strlen($all) - 1)];
        }

        return str_shuffle($password);
    }

    /**
     * Generate a unique code/prefix.
     *
     * @param string $prefix
     * @return string
     */
    public static function generateCode(string $prefix = ''): string {
        return $prefix . strtoupper(bin2hex(random_bytes(4)));
    }

    /**
     * Format a date for display.
     *
     * @param string|null $date
     * @param string $format
     * @return string
     */
    public static function formatDate(?string $date, string $format = 'M d, Y'): string {
        if (empty($date)) {
            return 'N/A';
        }
        $d = DateTime::createFromFormat('Y-m-d', $date);
        if (!$d) {
            $d = new DateTime($date);
        }
        return $d->format($format);
    }

    /**
     * Format a datetime for display.
     *
     * @param string|null $datetime
     * @param string $format
     * @return string
     */
    public static function formatDateTime(?string $datetime, string $format = 'M d, Y H:i'): string {
        if (empty($datetime)) {
            return 'N/A';
        }
        $d = new DateTime($datetime);
        return $d->format($format);
    }

    /**
     * Get relative time string (e.g., "2 hours ago").
     *
     * @param string $datetime
     * @return string
     */
    public static function timeAgo(string $datetime): string {
        $time = strtotime($datetime);
        $now = time();
        $diff = $now - $time;

        if ($diff < 60) {
            return 'just now';
        } elseif ($diff < 3600) {
            $mins = floor($diff / 60);
            return $mins . ' minute' . ($mins > 1 ? 's' : '') . ' ago';
        } elseif ($diff < 86400) {
            $hours = floor($diff / 3600);
            return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
        } elseif ($diff < 604800) {
            $days = floor($diff / 86400);
            return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
        } elseif ($diff < 2592000) {
            $weeks = floor($diff / 604800);
            return $weeks . ' week' . ($weeks > 1 ? 's' : '') . ' ago';
        } else {
            return self::formatDateTime($datetime);
        }
    }

    /**
     * Sanitize a string for safe output.
     *
     * @param string|null $text
     * @return string
     */
    public static function e(?string $text): string {
        return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
    }

    /**
     * Truncate text to a maximum length.
     *
     * @param string|null $text
     * @param int $length
     * @param string $suffix
     * @return string
     */
    public static function truncate(?string $text, int $length = 100, string $suffix = '...'): string {
        if (empty($text)) {
            return '';
        }
        if (mb_strlen($text) <= $length) {
            return $text;
        }
        return mb_substr($text, 0, $length) . $suffix;
    }

    /**
     * Generate an employee_id from first and last name.
     *
     * @param string $firstName
     * @param string $lastName
     * @return string
     */
    public static function generateEmployeeId(string $firstName, string $fatherName): string {
        $first = strtolower(preg_replace('/[^a-zA-Z]/', '', $firstName));
        $father = strtolower(preg_replace('/[^a-zA-Z]/', '', $fatherName));
        return $first . '_' . $father;
    }

    /**
     * Calculate Ethiopian progressive income tax.
     *
     * @param float $taxableIncome Monthly taxable income
     * @return float Tax amount
     */
    public static function calculateIncomeTax(float $taxableIncome): float {
        $tax = 0.0;
        $remaining = $taxableIncome;

        // Ethiopian progressive tax brackets (monthly approximation)
        $brackets = [
            ['limit' => 600,   'rate' => 0.00],
            ['limit' => 1650,  'rate' => 0.10],
            ['limit' => 3200,  'rate' => 0.15],
            ['limit' => 5250,  'rate' => 0.20],
            ['limit' => 7800,  'rate' => 0.25],
            ['limit' => 10900, 'rate' => 0.30],
            ['limit' => PHP_FLOAT_MAX, 'rate' => 0.35],
        ];

        $previousLimit = 0;
        foreach ($brackets as $bracket) {
            $taxableAtBracket = min($remaining, $bracket['limit'] - $previousLimit);
            if ($taxableAtBracket <= 0) {
                break;
            }
            $tax += $taxableAtBracket * $bracket['rate'];
            $remaining -= $taxableAtBracket;
            $previousLimit = $bracket['limit'];
        }

        return $tax;
    }

    /**
     * Calculate pension contribution.
     *
     * @param float $basicSalary
     * @param float $rate Employee contribution rate (default 7%)
     * @return float
     */
    public static function calculatePension(float $basicSalary, float $rate = 0.07): float {
        return $basicSalary * $rate;
    }

    /**
     * Get client IP address.
     *
     * @return string
     */
    public static function clientIp(): string {
        $headers = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];
        foreach ($headers as $header) {
            if (!empty($_SERVER[$header])) {
                $ips = explode(',', $_SERVER[$header]);
                $ip = trim($ips[0]);
                if (filter_var($ip, FILTER_VALIDATE_IP)) {
                    return $ip;
                }
            }
        }
        return '0.0.0.0';
    }
}
