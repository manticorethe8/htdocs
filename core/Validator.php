<?php
/**
 * Input Validation Engine
 * Washington Healthcare EMDM
 * Server-side validation rule engine with all common rules.
 */

class Validator {
    /** @var array Validation errors */
    private array $errors = [];

    /** @var array Validated data */
    private array $data = [];

    /**
     * Validate data against a set of rules.
     *
     * @param array $data Input data (typically $_POST)
     * @param array $rules Rules array: ['field' => 'rule1|rule2:arg']
     * @return bool True if all rules pass
     */
    public function validate(array $data, array $rules): bool {
        $this->errors = [];
        $this->data = $data;

        foreach ($rules as $field => $ruleSet) {
            $value = $data[$field] ?? null;
            $ruleList = explode('|', $ruleSet);

            foreach ($ruleList as $rule) {
                $ruleParts = explode(':', $rule, 2);
                $ruleName = $ruleParts[0];
                $ruleArg = $ruleParts[1] ?? null;

                if (!$this->checkRule($field, $value, $ruleName, $ruleArg)) {
                    break; // Stop checking other rules for this field on first failure
                }
            }
        }

        return empty($this->errors);
    }

    /**
     * Check a single validation rule.
     *
     * @param string $field Field name
     * @param mixed $value Field value
     * @param string $rule Rule name
     * @param string|null $arg Rule argument
     * @return bool
     */
    private function checkRule(string $field, mixed $value, string $rule, ?string $arg): bool {
        $label = ucfirst(str_replace('_', ' ', $field));

        switch ($rule) {
            case 'required':
                if ($value === null || $value === '' || (is_array($value) && empty($value))) {
                    $this->errors[$field] = "{$label} is required.";
                    return false;
                }
                break;

            case 'email':
                if ($value !== null && $value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $this->errors[$field] = "{$label} must be a valid email address.";
                    return false;
                }
                break;

            case 'phone':
                if ($value !== null && $value !== '' && !preg_match('/^(?:\+2519\d{8}|09\d{8})$/', trim((string)$value))) {
                    $this->errors[$field] = "{$label} must be an Ethiopian number (09XXXXXXXX or +2519XXXXXXXX).";
                    return false;
                }
                break;

            case 'min':
                if ($value !== null && $value !== '') {
                    if (is_string($value) && mb_strlen($value) < (int)$arg) {
                        $this->errors[$field] = "{$label} must be at least {$arg} characters.";
                        return false;
                    }
                    if (is_numeric($value) && $value < (float)$arg) {
                        $this->errors[$field] = "{$label} must be at least {$arg}.";
                        return false;
                    }
                }
                break;

            case 'max':
                if ($value !== null && $value !== '') {
                    if (is_string($value) && mb_strlen($value) > (int)$arg) {
                        $this->errors[$field] = "{$label} must not exceed {$arg} characters.";
                        return false;
                    }
                    if (is_numeric($value) && $value > (float)$arg) {
                        $this->errors[$field] = "{$label} must not exceed {$arg}.";
                        return false;
                    }
                }
                break;

            case 'numeric':
                if ($value !== null && $value !== '' && !is_numeric($value)) {
                    $this->errors[$field] = "{$label} must be a number.";
                    return false;
                }
                break;

            case 'integer':
                if ($value !== null && $value !== '' && !filter_var($value, FILTER_VALIDATE_INT)) {
                    $this->errors[$field] = "{$label} must be a whole number.";
                    return false;
                }
                break;

            case 'date':
                if ($value !== null && $value !== '') {
                    $d = DateTime::createFromFormat('Y-m-d', $value);
                    if (!$d || $d->format('Y-m-d') !== $value) {
                        $this->errors[$field] = "{$label} must be a valid date (YYYY-MM-DD).";
                        return false;
                    }
                }
                break;

            case 'date_format':
                if ($value !== null && $value !== '') {
                    $d = DateTime::createFromFormat($arg, $value);
                    if (!$d || $d->format($arg) !== $value) {
                        $this->errors[$field] = "{$label} must be a valid date format ({$arg}).";
                        return false;
                    }
                }
                break;

            case 'before':
                if ($value !== null && $value !== '') {
                    $dateValue = new DateTime($value);
                    $dateCompare = new DateTime($arg);
                    if ($dateValue >= $dateCompare) {
                        $this->errors[$field] = "{$label} must be before {$arg}.";
                        return false;
                    }
                }
                break;

            case 'after':
                if ($value !== null && $value !== '') {
                    $dateValue = new DateTime($value);
                    $dateCompare = new DateTime($arg);
                    if ($dateValue <= $dateCompare) {
                        $this->errors[$field] = "{$label} must be after {$arg}.";
                        return false;
                    }
                }
                break;

            case 'in':
                if ($value !== null && $value !== '') {
                    $allowed = explode(',', $arg);
                    if (!in_array($value, $allowed, true)) {
                        $this->errors[$field] = "{$label} must be one of: " . implode(', ', $allowed) . ".";
                        return false;
                    }
                }
                break;

            case 'match':
                if ($value !== null && $value !== '' && $value !== ($this->data[$arg] ?? null)) {
                    $this->errors[$field] = "{$label} does not match.";
                    return false;
                }
                break;

            case 'password':
                if ($value !== null && $value !== '') {
                    if (strlen($value) < PASSWORD_MIN_LENGTH) {
                        $this->errors[$field] = "{$label} must be at least " . PASSWORD_MIN_LENGTH . " characters.";
                        return false;
                    }
                    if (!preg_match('/[A-Z]/', $value)) {
                        $this->errors[$field] = "{$label} must contain at least one uppercase letter.";
                        return false;
                    }
                    if (!preg_match('/[a-z]/', $value)) {
                        $this->errors[$field] = "{$label} must contain at least one lowercase letter.";
                        return false;
                    }
                    if (!preg_match('/[0-9]/', $value)) {
                        $this->errors[$field] = "{$label} must contain at least one number.";
                        return false;
                    }
                    if (!preg_match('/[^A-Za-z0-9]/', $value)) {
                        $this->errors[$field] = "{$label} must contain at least one special character.";
                        return false;
                    }
                }
                break;

            case 'alpha':
                if ($value !== null && $value !== '' && !ctype_alpha(str_replace(' ', '', $value))) {
                    $this->errors[$field] = "{$label} must contain only letters.";
                    return false;
                }
                break;

            case 'alpha_num':
                if ($value !== null && $value !== '' && !ctype_alnum(str_replace(' ', '', $value))) {
                    $this->errors[$field] = "{$label} must contain only letters and numbers.";
                    return false;
                }
                break;

            case 'url':
                if ($value !== null && $value !== '' && !filter_var($value, FILTER_VALIDATE_URL)) {
                    $this->errors[$field] = "{$label} must be a valid URL.";
                    return false;
                }
                break;

            case 'file':
                if (isset($_FILES[$field]) && $_FILES[$field]['error'] !== UPLOAD_ERR_NO_FILE) {
                    if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
                        $this->errors[$field] = "{$label} upload failed.";
                        return false;
                    }
                    if ((int)$arg > 0 && $_FILES[$field]['size'] > (int)$arg) {
                        $this->errors[$field] = "{$label} must not exceed " . ((int)$arg / 1024 / 1024) . " MB.";
                        return false;
                    }
                }
                break;
        }

        return true;
    }

    /**
     * Get all validation errors.
     *
     * @return array
     */
    public function errors(): array {
        return $this->errors;
    }

    /**
     * Get the first error message.
     *
     * @return string|null
     */
    public function firstError(): ?string {
        return $this->errors ? reset($this->errors) : null;
    }

    /**
     * Check if a specific field has an error.
     *
     * @param string $field
     * @return bool
     */
    public function hasError(string $field): bool {
        return isset($this->errors[$field]);
    }

    /**
     * Get error for a specific field.
     *
     * @param string $field
     * @return string|null
     */
    public function getError(string $field): ?string {
        return $this->errors[$field] ?? null;
    }
}
