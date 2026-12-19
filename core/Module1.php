<?php
/**
 * Module 1 — Personal Information
 * Washington Healthcare EMDM
 *
 * Shared helpers for the employee personal-information module:
 *  - Idempotent schema upgrade that EXTENDS the existing `whris` database
 *    (never recreates or replaces existing tables/columns).
 *  - Lookup/option lists used by the wizard, edit and view pages.
 *  - Server-side validation for wizard step 1 and for each edit-page section.
 *  - Persistence for the repeatable sections: dependents, education,
 *    languages, additional emergency contacts and training/certifications.
 *
 * Spec: Module 1 — Personal Information (1.1 Identity, 1.2 Contact & Address,
 * 1.3 Family & Authorized Dependents, 1.4 Emergency Contact,
 * 1.5 Education & Qualifications).
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/Helper.php';

class Module1
{
    /* ══════════════════════════════════════════════════════════
     * SCHEMA (extends the existing database — idempotent)
     * ══════════════════════════════════════════════════════════ */

    /** New nullable columns added to the existing `employees` table. */
    private const EMPLOYEE_COLUMNS = [
        'title'                             => 'varchar(20) DEFAULT NULL',
        'father_name'                       => 'varchar(50) DEFAULT NULL',
        'grandfather_name'                  => 'varchar(50) DEFAULT NULL',
        'amharic_full_name'                 => 'varchar(100) DEFAULT NULL',
        'place_of_birth'                    => 'varchar(100) DEFAULT NULL',
        'national_id'                       => 'varchar(50) DEFAULT NULL',
        'passport_number'                   => 'varchar(30) DEFAULT NULL',
        'passport_expiry_date'              => 'date DEFAULT NULL',
        'work_permit_number'                => 'varchar(50) DEFAULT NULL',
        'work_permit_expiry_date'           => 'date DEFAULT NULL',
        'work_email'                        => 'varchar(100) DEFAULT NULL',
        'residential_region'                => 'varchar(100) DEFAULT NULL',
        'zone_subcity'                      => 'varchar(100) DEFAULT NULL',
        'woreda'                            => 'varchar(100) DEFAULT NULL',
        'house_number'                      => 'varchar(30) DEFAULT NULL',
        'emergency_contact_alternate_phone' => 'varchar(20) DEFAULT NULL',
        'emergency_contact_address'         => 'text DEFAULT NULL',
        'spouse_full_name'                  => 'varchar(100) DEFAULT NULL',
        'spouse_date_of_birth'              => 'date DEFAULT NULL',
        'highest_qualification_level'       => 'varchar(50) DEFAULT NULL',
    ];

    /** Additional columns added to other existing tables: [table, column, alter-suffix]. */
    private const EXTRA_COLUMNS = [
        ['training_records', 'module1_entry', 'ADD COLUMN `module1_entry` tinyint(1) NOT NULL DEFAULT 0'],
    ];

    /** New child tables (created only when missing). */
    private const CHILD_TABLES = [
        "CREATE TABLE IF NOT EXISTS `employee_dependents` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `employee_id` varchar(100) NOT NULL,
            `full_name` varchar(100) NOT NULL,
            `date_of_birth` date DEFAULT NULL,
            `relationship` varchar(30) DEFAULT NULL,
            `eligible_for_benefits` tinyint(1) NOT NULL DEFAULT 0,
            `benefit_eligibility_types` varchar(100) DEFAULT NULL,
            `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
            `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
            PRIMARY KEY (`id`),
            KEY `idx_empdep_employee` (`employee_id`),
            CONSTRAINT `employee_dependents_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`employee_id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `employee_education` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `employee_id` varchar(100) NOT NULL,
            `qualification_level` varchar(50) NOT NULL,
            `institution_name` varchar(150) NOT NULL,
            `field_of_study` varchar(150) NOT NULL,
            `year_of_graduation` int(11) NOT NULL,
            `country_of_study` varchar(100) NOT NULL,
            `equivalency_status` varchar(50) DEFAULT NULL,
            `equivalency_reference_number` varchar(50) DEFAULT NULL,
            `equivalency_document_path` varchar(255) DEFAULT NULL,
            `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
            `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
            PRIMARY KEY (`id`),
            KEY `idx_empedu_employee` (`employee_id`),
            CONSTRAINT `employee_education_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`employee_id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `employee_languages` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `employee_id` varchar(100) NOT NULL,
            `language` varchar(50) NOT NULL,
            `proficiency_level` varchar(30) NOT NULL,
            `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
            `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
            PRIMARY KEY (`id`),
            KEY `idx_emplay_employee` (`employee_id`),
            CONSTRAINT `employee_languages_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`employee_id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `employee_emergency_contacts` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `employee_id` varchar(100) NOT NULL,
            `contact_name` varchar(100) NOT NULL,
            `relationship` varchar(30) NOT NULL,
            `phone_number` varchar(20) NOT NULL,
            `alternate_phone` varchar(20) DEFAULT NULL,
            `contact_address` text DEFAULT NULL,
            `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
            `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
            PRIMARY KEY (`id`),
            KEY `idx_empemc_employee` (`employee_id`),
            CONSTRAINT `employee_emergency_contacts_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`employee_id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ];

    /**
     * Ensure every Module 1 schema object exists on the live database.
     * Idempotent: each statement is guarded by an information_schema check,
     * and a temp-dir marker skips the checks on subsequent requests.
     * Never throws — failures are logged and retried on the next request.
     */
    public static function ensureSchema(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        // Gender: Module 1 offers Male/Female only — purge the legacy 'other'
        // value from `employees.gender` (any rows parked on NULL first, then
        // the enum value dropped). Own marker so it still runs on machines
        // that already carry the v1 schema marker; failure writes no marker
        // and retries on the next page load.
        $genderMarker = sys_get_temp_dir() . '/whris_gender_enum_v2';
        if (!is_file($genderMarker)) {
            try {
                $gcol = Database::fetchOne(
                    "SELECT COLUMN_TYPE AS ctype FROM information_schema.COLUMNS
                     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'employees' AND COLUMN_NAME = 'gender'"
                );
                if (is_array($gcol)) {
                    Database::query("UPDATE `employees` SET `gender` = NULL WHERE `gender` = 'other'");
                    if (stripos((string)($gcol['ctype'] ?? ''), 'other') !== false) {
                        Database::query("ALTER TABLE `employees` MODIFY `gender` enum('male','female') DEFAULT NULL");
                    }
                }
                @file_put_contents($genderMarker, '1');
            } catch (PDOException $e) {
                error_log('[MODULE1 SCHEMA] gender enum cleanup: ' . $e->getMessage());
            }
        }

        // Names: Module 1 collects First + Father + Grandfather only — drop the
        // legacy Western `last_name` / `middle_name` columns from `employees`.
        // Self-guarded with its own marker (runs even where the v1 marker
        // exists); failure writes no marker and retries on the next load.
        $namesMarker = sys_get_temp_dir() . '/whris_drop_names_v1';
        if (!is_file($namesMarker)) {
            try {
                foreach (['last_name', 'middle_name'] as $dropCol) {
                    $exists = Database::fetchOne(
                        "SELECT COUNT(*) AS cnt FROM information_schema.COLUMNS
                         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'employees' AND COLUMN_NAME = ?",
                        [$dropCol]
                    );
                    if ((int)($exists['cnt'] ?? 0) > 0) {
                        Database::query("ALTER TABLE `employees` DROP COLUMN `{$dropCol}`");
                    }
                }
                @file_put_contents($namesMarker, '1');
            } catch (PDOException $e) {
                error_log('[MODULE1 SCHEMA] drop legacy name columns: ' . $e->getMessage());
            }
        }

        $marker = sys_get_temp_dir() . '/whris_module1_schema_v1';
        if (is_file($marker)) {
            return;
        }

        $failures = 0;

        // 1. New columns on existing tables.
        $columnChecks = [];
        foreach (self::EMPLOYEE_COLUMNS as $col => $def) {
            $columnChecks[] = ['employees', $col, "ADD COLUMN `{$col}` {$def}"];
        }
        foreach (self::EXTRA_COLUMNS as $extra) {
            $columnChecks[] = [$extra[0], $extra[1], $extra[2]];
        }
        foreach ($columnChecks as $check) {
            try {
                $exists = Database::fetchOne(
                    "SELECT COUNT(*) AS cnt FROM information_schema.COLUMNS
                     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?",
                    [$check[0], $check[1]]
                );
                if ((int)($exists['cnt'] ?? 0) === 0) {
                    Database::query("ALTER TABLE `{$check[0]}` {$check[2]}");
                }
            } catch (PDOException $e) {
                $failures++;
                error_log("[MODULE1 SCHEMA] Column {$check[0]}.{$check[1]}: " . $e->getMessage());
            }
        }

        // 2. Unique index on national_id (Fayda/Kebele ID dedup). NULLs are allowed.
        try {
            $idx = Database::fetchOne(
                "SELECT COUNT(*) AS cnt FROM information_schema.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'employees' AND INDEX_NAME = 'uq_employees_national_id'"
            );
            if ((int)($idx['cnt'] ?? 0) === 0) {
                Database::query("ALTER TABLE `employees` ADD UNIQUE KEY `uq_employees_national_id` (`national_id`)");
            }
        } catch (PDOException $e) {
            $failures++;
            error_log('[MODULE1 SCHEMA] national_id unique index: ' . $e->getMessage());
        }

        // 3. New child tables.
        foreach (self::CHILD_TABLES as $sql) {
            try {
                Database::query($sql);
            } catch (PDOException $e) {
                $failures++;
                error_log('[MODULE1 SCHEMA] Child table: ' . $e->getMessage());
            }
        }

        if ($failures === 0) {
            @file_put_contents($marker, '1');
        }
    }

    /* ══════════════════════════════════════════════════════════
     * LOOKUP / OPTION LISTS
     * ══════════════════════════════════════════════════════════ */

    /** 1.1 Title dropdown. */
    public static function titles(): array
    {
        return ['Mr.', 'Mrs.', 'Ms.', 'Miss', 'Dr.', 'Prof.', 'Eng.', 'Ato', 'W/ro'];
    }

    /** 1.1 Nationality dropdown (demonyms — matches values already stored, e.g. "Ethiopian"). */
    public static function nationalities(): array
    {
        return [
            'Afghan', 'Albanian', 'Algerian', 'American', 'Andorran', 'Angolan', 'Argentine', 'Armenian', 'Australian',
            'Austrian', 'Azerbaijani', 'Bahamian', 'Bahraini', 'Bangladeshi', 'Barbadian', 'Belarusian', 'Belgian',
            'Belizean', 'Beninese', 'Bhutanese', 'Bolivian', 'Bosnian', 'Botswanan', 'Brazilian', 'British', 'Bruneian',
            'Bulgarian', 'Burkinabe', 'Burmese', 'Burundian', 'Cambodian', 'Cameroonian', 'Canadian', 'Cape Verdean',
            'Central African', 'Chadian', 'Chilean', 'Chinese', 'Colombian', 'Comoran', 'Congolese', 'Costa Rican',
            'Croatian', 'Cuban', 'Cypriot', 'Czech', 'Danish', 'Djiboutian', 'Dominican', 'Dutch', 'East Timorese',
            'Ecuadorian', 'Egyptian', 'Emirati', 'English', 'Equatorial Guinean', 'Eritrean', 'Estonian', 'Ethiopian',
            'Fijian', 'Filipino', 'Finnish', 'French', 'Gabonese', 'Gambian', 'Georgian', 'German', 'Ghanaian', 'Greek',
            'Grenadian', 'Guatemalan', 'Guinean', 'Guyanese', 'Haitian', 'Honduran', 'Hungarian', 'Icelandic', 'Indian',
            'Indonesian', 'Iranian', 'Iraqi', 'Irish', 'Israeli', 'Italian', 'Ivorian', 'Jamaican', 'Japanese', 'Jordanian',
            'Kazakhstani', 'Kenyan', 'Kiribati', 'Kuwaiti', 'Kyrgyz', 'Laotian', 'Latvian', 'Lebanese', 'Basotho', 'Liberian',
            'Libyan', 'Liechtensteiner', 'Lithuanian', 'Luxembourgish', 'Macedonian', 'Malagasy', 'Malawian', 'Malaysian',
            'Maldivian', 'Malian', 'Maltese', 'Marshallese', 'Mauritanian', 'Mauritian', 'Mexican', 'Micronesian',
            'Moldovan', 'Monacan', 'Mongolian', 'Montenegrin', 'Moroccan', 'Mozambican', 'Namibian', 'Nauruan', 'Nepalese',
            'New Zealander', 'Nicaraguan', 'Nigerien', 'Nigerian', 'North Korean', 'Norwegian', 'Omani', 'Pakistani',
            'Palauan', 'Panamanian', 'Papua New Guinean', 'Paraguayan', 'Peruvian', 'Polish', 'Portuguese', 'Qatari',
            'Romanian', 'Russian', 'Rwandan', 'Saint Lucian', 'Salvadoran', 'Samoan', 'Saudi Arabian', 'Scottish',
            'Senegalese', 'Serbian', 'Seychellois', 'Sierra Leonean', 'Singaporean', 'Slovak', 'Slovenian', 'Solomon Islander',
            'Somali', 'South African', 'South Korean', 'South Sudanese', 'Spanish', 'Sri Lankan', 'Sudanese', 'Surinamese',
            'Swazi', 'Swedish', 'Swiss', 'Syrian', 'Taiwanese', 'Tajik', 'Tanzanian', 'Thai', 'Togolese', 'Tongan',
            'Trinidadian', 'Tunisian', 'Turkish', 'Turkmen', 'Tuvaluan', 'Ugandan', 'Ukrainian', 'Uruguayan', 'Uzbekistani',
            'Vanuatuan', 'Venezuelan', 'Vietnamese', 'Welsh', 'Yemeni', 'Zambian', 'Zimbabwean',
        ];
    }

    /** 1.2 Residential region lookup (Ethiopian regions & chartered cities). */
    public static function regions(): array
    {
        return [
            'Addis Ababa', 'Dire Dawa', 'Afar', 'Amhara', 'Benishangul-Gumuz', 'Central Ethiopia',
            'Gambella', 'Harari', 'Oromia', 'Sidama', 'Somali', 'South Ethiopia',
            'South West Ethiopia Peoples’', 'Tigray',
        ];
    }

    /** 1.5 Country-of-study dropdown. */
    public static function countries(): array
    {
        return [
            'Ethiopia', 'Eritrea', 'Djibouti', 'Somalia', 'Kenya', 'Uganda', 'Tanzania', 'Rwanda', 'Burundi',
            'South Sudan', 'Sudan', 'Egypt', 'Libya', 'Tunisia', 'Algeria', 'Morocco', 'Mauritania', 'Senegal',
            'The Gambia', 'Guinea-Bissau', 'Guinea', 'Sierra Leone', 'Liberia', "Côte d'Ivoire", 'Ghana', 'Togo',
            'Benin', 'Nigeria', 'Niger', 'Chad', 'Cameroon', 'Central African Republic', 'Gabon',
            'Republic of the Congo', 'DR Congo', 'Angola', 'Zambia', 'Malawi', 'Mozambique', 'Zimbabwe',
            'Botswana', 'Namibia', 'South Africa', 'Lesotho', 'Eswatini', 'Madagascar', 'Comoros', 'Mauritius',
            'Seychelles', 'Cabo Verde', 'São Tomé and Príncipe', 'United States', 'Canada', 'Mexico', 'Guatemala',
            'Belize', 'Honduras', 'El Salvador', 'Nicaragua', 'Costa Rica', 'Panama', 'Cuba', 'Haiti',
            'Dominican Republic', 'Jamaica', 'Trinidad and Tobago', 'Bahamas', 'Barbados', 'Saint Lucia',
            'Antigua and Barbuda', 'Dominica', 'Grenada', 'Saint Kitts and Nevis', 'Saint Vincent and the Grenadines',
            'Brazil', 'Argentina', 'Chile', 'Peru', 'Colombia', 'Venezuela', 'Ecuador', 'Bolivia', 'Paraguay',
            'Uruguay', 'Guyana', 'Suriname', 'United Kingdom', 'Ireland', 'France', 'Germany', 'Spain', 'Portugal',
            'Italy', 'Netherlands', 'Belgium', 'Luxembourg', 'Switzerland', 'Austria', 'Denmark', 'Sweden', 'Norway',
            'Finland', 'Iceland', 'Greece', 'Poland', 'Czech Republic', 'Slovakia', 'Hungary', 'Romania', 'Bulgaria',
            'Croatia', 'Slovenia', 'Serbia', 'Bosnia and Herzegovina', 'Montenegro', 'North Macedonia', 'Albania',
            'Kosovo', 'Estonia', 'Latvia', 'Lithuania', 'Belarus', 'Ukraine', 'Moldova', 'Georgia', 'Armenia',
            'Azerbaijan', 'Russia', 'Turkey', 'Cyprus', 'Malta', 'Kazakhstan', 'Uzbekistan', 'Turkmenistan',
            'Kyrgyzstan', 'Tajikistan', 'Mongolia', 'China', 'Japan', 'South Korea', 'North Korea', 'Taiwan',
            'India', 'Pakistan', 'Bangladesh', 'Sri Lanka', 'Nepal', 'Bhutan', 'Maldives', 'Afghanistan', 'Iran',
            'Iraq', 'Syria', 'Lebanon', 'Jordan', 'Israel', 'Palestine', 'Saudi Arabia', 'Yemen', 'Oman',
            'United Arab Emirates', 'Qatar', 'Kuwait', 'Bahrain', 'Indonesia', 'Malaysia', 'Singapore', 'Thailand',
            'Vietnam', 'Laos', 'Cambodia', 'Myanmar', 'Philippines', 'Brunei', 'Timor-Leste', 'Australia',
            'New Zealand', 'Papua New Guinea', 'Fiji', 'Solomon Islands', 'Vanuatu', 'Samoa', 'Tonga', 'Kiribati',
            'Micronesia', 'Palau', 'Marshall Islands', 'Nauru', 'Tuvalu',
        ];
    }

    /** 1.1 Marital status values (matches employees.marital_status enum). */
    public static function maritalStatuses(): array
    {
        return ['single' => 'Single', 'married' => 'Married', 'divorced' => 'Divorced', 'widowed' => 'Widowed'];
    }

    /** 1.1 Gender values (matches employees.gender enum; 'Other' not offered on forms). */
    public static function genders(): array
    {
        return ['male' => 'Male', 'female' => 'Female'];
    }

    /** 1.5 Highest qualification level lookup. */
    public static function qualificationLevels(): array
    {
        return [
            'Secondary (High School)',
            'Certificate',
            'Diploma',
            "Bachelor's Degree",
            'Master’s Degree',
            'Doctorate (PhD)',
            'Professional Degree (MD, LLB…)',
            'Other',
        ];
    }

    /** 1.5 Language proficiency levels. */
    public static function proficiencyLevels(): array
    {
        return ['Beginner', 'Elementary', 'Intermediate', 'Advanced', 'Native / Bilingual'];
    }

    /** 1.5 Equivalency / COC status options. */
    public static function equivalencyStatuses(): array
    {
        return ['Not Required (Domestic)', 'Equivalency/COC Granted', 'Applied / Under Review', 'Not Equivalent'];
    }

    /** 1.3 Dependent relationship options. */
    public static function dependentRelationships(): array
    {
        return ['Spouse', 'Child', 'Father', 'Mother', 'Other'];
    }

    /** 1.4 Emergency contact relationship options. */
    public static function emergencyRelationships(): array
    {
        return ['Spouse', 'Parent', 'Child', 'Sibling', 'Relative', 'Friend', 'Other'];
    }

    /** 1.3 Benefit eligibility type options (multi-select). */
    public static function benefitTypes(): array
    {
        return ['Medical', 'Insurance', 'Pension', 'Other'];
    }

    /** 1.5 Training categories — value => label (matches training_records.program_category enum). */
    public static function trainingCategories(): array
    {
        return [
            'clinical' => 'Clinical',
            'safety' => 'Safety',
            'compliance' => 'Compliance',
            'leadership' => 'Leadership',
            'technical' => 'Technical',
            'other' => 'Other',
        ];
    }

    /**
     * Build <option> markup for a select.
     *
     * @param array $options List (value = label) or map (value => label).
     * @param string|null $selected Currently selected value.
     * @param string $placeholder Placeholder option label ('' for no placeholder).
     */
    public static function optionsHtml(array $options, ?string $selected = null, string $placeholder = 'Select...'): string
    {
        $html = '';
        if ($placeholder !== '') {
            $html .= '<option value="">' . htmlspecialchars($placeholder, ENT_QUOTES, 'UTF-8') . '</option>';
        }
        $values = [];
        foreach ($options as $value => $label) {
            if (is_int($value)) {
                $value = $label;
            }
            $values[] = (string)$value;
            $isSel = ($selected !== null && (string)$selected === (string)$value);
            $html .= '<option value="' . htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8') . '"'
                . ($isSel ? ' selected' : '') . '>'
                . htmlspecialchars((string)$label, ENT_QUOTES, 'UTF-8') . '</option>';
        }
        // Keep legacy/unknown stored values visible instead of silently dropping them.
        if ($selected !== null && $selected !== '' && !in_array($selected, $values, true)) {
            $html .= '<option value="' . htmlspecialchars($selected, ENT_QUOTES, 'UTF-8') . '" selected>'
                . htmlspecialchars($selected, ENT_QUOTES, 'UTF-8') . '</option>';
        }
        return $html;
    }


    /* ══════════════════════════════════════════════════════════
     * VALIDATION
     * ══════════════════════════════════════════════════════════ */

    /**
     * Required step-1 scalar fields (spec R). The employee photograph is
     * required too but handled separately because it is a file upload.
     *
     * @return array field => label
     */
    public static function requiredStep1(): array
    {
        return [
            'first_name' => 'First Name',
            'father_name' => "Father's Name",
            'grandfather_name' => "Grandfather's Name",
            'gender' => 'Gender',
            'date_of_birth' => 'Date of Birth',
            'nationality' => 'Nationality',
            'national_id' => 'National ID (Fayda/Kebele)',
            'marital_status' => 'Marital Status',
            'phone' => 'Mobile Phone',
            'email' => 'Personal Email',
            'residential_region' => 'Residential Region',
            'zone_subcity' => 'Zone / Sub-city',
            'woreda' => 'Woreda',
            'house_number' => 'House Number',
            'emergency_contact_name' => 'Emergency Contact Name',
            'emergency_contact_relationship' => 'Emergency Contact Relationship',
            'emergency_contact_phone' => 'Emergency Contact Phone',
            'highest_qualification_level' => 'Highest Qualification Level',
        ];
    }

    /** Fields that may hold NULL (empty string must be stored as NULL). */
    public static function nullableFields(): array
    {
        return array_merge(
            array_keys(self::EMPLOYEE_COLUMNS),
            ['date_of_birth', 'gender', 'marital_status', 'department_id', 'job_title_id', 'job_grade_id', 'work_location_id']
        );
    }

    /** Repeatable section keys posted by the Module 1 forms. */
    public static function repeatableKeys(): array
    {
        return ['dependents', 'education', 'languages', 'emergency_contacts', 'trainings'];
    }

    /** Format a list of validation errors for display. */
    public static function formatErrors(array $errors, int $max = 6): string
    {
        if (!$errors) {
            return '';
        }
        $head = array_slice($errors, 0, $max);
        $msg = implode(' ', $head);
        $rest = count($errors) - count($head);
        if ($rest > 0) {
            $msg .= ' …and ' . $rest . ' more issue(s).';
        }
        return $msg;
    }

    /** Strip a value to a trimmed string ('' for arrays/missing). */
    private static function str(array $data, string $key): string
    {
        $v = $data[$key] ?? '';
        return is_string($v) ? trim($v) : '';
    }

    /** Valid Ethiopian mobile: +2519XXXXXXXX (international) or 09XXXXXXXX (local). */
    public static function isValidPhone(string $phone): bool
    {
        return (bool)preg_match('/^(?:\+2519\d{8}|09\d{8})$/', $phone);
    }

    /** Valid Y-m-d date string (strict, no overflow). */
    public static function isValidDate(string $date): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', $date);
        return $d !== false && $d->format('Y-m-d') === $date;
    }

    /** True when the nationality means a foreign national (not Ethiopian). */
    public static function isForeignNationality(string $nationality): bool
    {
        $n = strtolower(trim($nationality));
        return $n !== '' && $n !== 'ethiopia' && $n !== 'ethiopian';
    }

    /** True when a country-of-study value means Ethiopia. */
    public static function isEthiopia(string $country): bool
    {
        $c = strtolower(trim($country));
        return $c === 'ethiopia' || $c === 'ethiopian';
    }

    /**
     * Check whether a national ID is already used by another employee.
     * Returns the conflicting employee_id or null. Never throws.
     */
    public static function nationalIdDuplicate(string $nationalId, ?string $excludeEmployeeId = null): ?string
    {
        $nationalId = trim($nationalId);
        if ($nationalId === '') {
            return null;
        }
        try {
            $sql = "SELECT employee_id FROM employees WHERE national_id = ? LIMIT 1";
            $params = [$nationalId];
            if ($excludeEmployeeId !== null && $excludeEmployeeId !== '') {
                $sql = "SELECT employee_id FROM employees WHERE national_id = ? AND employee_id <> ? LIMIT 1";
                $params[] = $excludeEmployeeId;
            }
            $row = Database::fetchOne($sql, $params);
            return $row['employee_id'] ?? null;
        } catch (PDOException $e) {
            error_log('[MODULE1] national_id lookup failed: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Filter out blank repeatable rows and trim values, preserving keys.
     * A row is blank when every meaningful field is empty.
     */
    public static function cleanRows(array $rows, string $type): array
    {
        $clean = [];
        foreach ($rows as $key => $row) {
            if (!is_array($row)) {
                continue;
            }
            $blank = false;
            switch ($type) {
                case 'dependents':
                    $blank = self::str($row, 'full_name') === ''
                        && self::str($row, 'date_of_birth') === ''
                        && self::str($row, 'relationship') === '';
                    break;
                case 'education':
                    $blank = self::str($row, 'qualification_level') === ''
                        && self::str($row, 'institution_name') === ''
                        && self::str($row, 'field_of_study') === ''
                        && self::str($row, 'year_of_graduation') === ''
                        && self::str($row, 'country_of_study') === ''
                        && self::str($row, 'equivalency_status') === ''
                        && self::str($row, 'equivalency_reference_number') === ''
                        && self::str($row, 'equivalency_document_path') === '';
                    break;
                case 'languages':
                    $blank = self::str($row, 'language') === ''
                        && self::str($row, 'proficiency_level') === '';
                    break;
                case 'emergency_contacts':
                    $blank = self::str($row, 'contact_name') === ''
                        && self::str($row, 'relationship') === ''
                        && self::str($row, 'phone_number') === '';
                    break;
                case 'trainings':
                    $blank = self::str($row, 'program_name') === ''
                        && self::str($row, 'provider') === ''
                        && self::str($row, 'date') === '';
                    break;
                default:
                    $blank = false;
            }
            if ($blank) {
                continue;
            }
            $clean[$key] = $row;
        }
        return $clean;
    }

    /**
     * Full Module 1 validation for wizard step 1 (and the final save).
     * $d is the POST/session data array (repeatable sections as arrays).
     *
     * @return string[] List of error messages (empty = valid).
     */
    public static function validateStep1(array $d): array
    {
        $errors = self::validateIdentityContact($d);

        // Emergency contact (1.4) — primary contact is mandatory.
        foreach ([
            'emergency_contact_name' => 'Emergency Contact Name',
            'emergency_contact_relationship' => 'Emergency Contact Relationship',
            'emergency_contact_phone' => 'Emergency Contact Phone',
        ] as $field => $label) {
            if (self::str($d, $field) === '') {
                $errors[] = "{$label} is required.";
            }
        }
        $ePhone = self::str($d, 'emergency_contact_phone');
        if ($ePhone !== '' && !self::isValidPhone($ePhone)) {
            $errors[] = 'Emergency Contact Phone must be a valid phone number (e.g. 09XXXXXXXX or +2519XXXXXXXX).';
        }
        $eAlt = self::str($d, 'emergency_contact_alternate_phone');
        if ($eAlt !== '' && !self::isValidPhone($eAlt)) {
            $errors[] = 'Alternate Emergency Phone must be a valid phone number.';
        }

        // Highest qualification (1.5).
        if (self::str($d, 'highest_qualification_level') === '') {
            $errors[] = 'Highest Qualification Level is required.';
        }

        $errors = array_merge($errors, self::validateRepeatables($d));
        return $errors;
    }

    /**
     * Validate the identity + contact scalars (1.1 / 1.2) with their
     * conditional rules (age ≥ 18, spouse when married, passport/work
     * permit for foreign nationals, formats).
     */
    private static function validateIdentityContact(array $d): array
    {
        $errors = [];

        foreach ([
            'first_name' => 'First Name',
            'father_name' => "Father's Name",
            'grandfather_name' => "Grandfather's Name",
            'gender' => 'Gender',
            'date_of_birth' => 'Date of Birth',
            'nationality' => 'Nationality',
            'national_id' => 'National ID (Fayda/Kebele)',
            'marital_status' => 'Marital Status',
            'phone' => 'Mobile Phone',
            'email' => 'Personal Email',
            'residential_region' => 'Residential Region',
            'zone_subcity' => 'Zone / Sub-city',
            'woreda' => 'Woreda',
            'house_number' => 'House Number',
        ] as $field => $label) {
            if (self::str($d, $field) === '') {
                $errors[] = "{$label} is required.";
            }
        }

        // Date of birth — valid, not future, at least 18 years old.
        $dob = self::str($d, 'date_of_birth');
        if ($dob !== '') {
            if (!self::isValidDate($dob)) {
                $errors[] = 'Date of Birth must be a valid date.';
            } elseif ($dob > date('Y-m-d')) {
                $errors[] = 'Date of Birth cannot be in the future.';
            } else {
                $age = Helper::age($dob);
                if ($age !== null && $age < 18) {
                    $errors[] = 'Employee must be at least 18 years old (Date of Birth).';
                }
            }
        }

        // Mobile phone format (country-code aware).
        $phone = self::str($d, 'phone');
        if ($phone !== '' && !self::isValidPhone($phone)) {
            $errors[] = 'Mobile Phone must be a valid phone number (e.g. 09XXXXXXXX or +2519XXXXXXXX).';
        }

        // Emails.
        $email = self::str($d, 'email');
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Personal Email must be a valid email address.';
        }
        $workEmail = self::str($d, 'work_email');
        if ($workEmail !== '' && !filter_var($workEmail, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Work Email must be a valid email address.';
        }

        // National ID format (Fayda = 16 digits; legacy Kebele IDs 6–16 digits).
        $nationalId = self::str($d, 'national_id');
        if ($nationalId !== '' && !preg_match('/^\d{6,16}$/', $nationalId)) {
            $errors[] = 'National ID must be 6–16 digits (Fayda ID is 16 digits).';
        }

        // Passport / work permit expiry dates — valid and not expired.
        foreach (['passport_expiry_date' => 'Passport Expiry Date', 'work_permit_expiry_date' => 'Work Permit Expiry Date'] as $field => $label) {
            $v = self::str($d, $field);
            if ($v === '') {
                continue;
            }
            if (!self::isValidDate($v)) {
                $errors[] = "{$label} must be a valid date.";
            } elseif ($v < date('Y-m-d')) {
                $errors[] = "{$label} cannot be in the past.";
            }
        }

        // Foreign nationals: passport + work/residence permit are required.
        if (self::isForeignNationality(self::str($d, 'nationality'))) {
            if (self::str($d, 'passport_number') === '') {
                $errors[] = 'Passport Number is required for foreign nationals.';
            }
            if (self::str($d, 'passport_expiry_date') === '') {
                $errors[] = 'Passport Expiry Date is required for foreign nationals.';
            }
            if (self::str($d, 'work_permit_number') === '') {
                $errors[] = 'Work Permit / Residence Permit Number is required for foreign nationals.';
            }
            if (self::str($d, 'work_permit_expiry_date') === '') {
                $errors[] = 'Work Permit / Residence Permit Expiry Date is required for foreign nationals.';
            }
        }

        // Married: spouse details are required (spec 1.3, conditional).
        if (self::str($d, 'marital_status') === 'married') {
            if (self::str($d, 'spouse_full_name') === '') {
                $errors[] = 'Spouse Full Name is required when Marital Status is Married.';
            }
            $spDob = self::str($d, 'spouse_date_of_birth');
            if ($spDob === '') {
                $errors[] = 'Spouse Date of Birth is required when Marital Status is Married.';
            } elseif (!self::isValidDate($spDob)) {
                $errors[] = 'Spouse Date of Birth must be a valid date.';
            } elseif ($spDob > date('Y-m-d')) {
                $errors[] = 'Spouse Date of Birth cannot be in the future.';
            }
        }

        return $errors;
    }

    /**
     * Validate every repeatable Module 1 section (1.3 dependents,
     * 1.4 additional emergency contacts, 1.5 education/languages/training).
     */
    private static function validateRepeatables(array $d): array
    {
        $errors = [];
        $year = (int)date('Y');

        // ── 1.3 Dependents ────────────────────────────────────────
        $deps = is_array($d['dependents'] ?? null) ? self::cleanRows($d['dependents'], 'dependents') : [];
        $n = 0;
        foreach ($deps as $row) {
            $n++;
            $name = self::str($row, 'full_name');
            $dob = self::str($row, 'date_of_birth');
            $relationship = self::str($row, 'relationship');
            $eligible = self::str($row, 'eligible_for_benefits');

            if ($name === '') {
                $errors[] = "Dependent #{$n}: Full Name is required.";
            }
            if ($dob === '') {
                $errors[] = "Dependent #{$n}: Date of Birth is required.";
            } elseif (!self::isValidDate($dob)) {
                $errors[] = "Dependent #{$n}: Date of Birth must be a valid date.";
            } elseif ($dob > date('Y-m-d')) {
                $errors[] = "Dependent #{$n}: Date of Birth cannot be in the future.";
            }
            if ($relationship !== '' && !in_array($relationship, self::dependentRelationships(), true)) {
                $errors[] = "Dependent #{$n}: Relationship must be one of the listed options.";
            }
            if (!in_array($eligible, ['yes', 'no'], true)) {
                $errors[] = "Dependent #{$n}: Eligible for Employee Benefits must be Yes or No.";
            }
            if ($eligible === 'yes') {
                $benefits = is_array($row['benefits'] ?? null) ? $row['benefits'] : [];
                $benefits = array_values(array_intersect($benefits, self::benefitTypes()));
                if (!$benefits) {
                    $errors[] = "Dependent #{$n}: select at least one Benefit Eligibility Type when eligible for benefits.";
                }
            }
        }

        // ── 1.5 Education & qualifications ────────────────────────
        $edus = is_array($d['education'] ?? null) ? self::cleanRows($d['education'], 'education') : [];
        $n = 0;
        foreach ($edus as $row) {
            $n++;
            $level = self::str($row, 'qualification_level');
            $institution = self::str($row, 'institution_name');
            $field = self::str($row, 'field_of_study');
            $gradYear = self::str($row, 'year_of_graduation');
            $country = self::str($row, 'country_of_study');
            $equivStatus = self::str($row, 'equivalency_status');
            $equivRef = self::str($row, 'equivalency_reference_number');
            $equivDoc = self::str($row, 'equivalency_document_path');

            if ($level === '') {
                $errors[] = "Qualification #{$n}: Qualification Level is required.";
            }
            if ($institution === '') {
                $errors[] = "Qualification #{$n}: Institution Name is required.";
            }
            if ($field === '') {
                $errors[] = "Qualification #{$n}: Field of Study is required.";
            }
            if ($gradYear === '') {
                $errors[] = "Qualification #{$n}: Year of Graduation is required.";
            } elseif (!preg_match('/^\d{4}$/', $gradYear) || (int)$gradYear < 1900 || (int)$gradYear > $year) {
                $errors[] = "Qualification #{$n}: Year of Graduation must be a year not in the future (1900–{$year}).";
            }
            if ($country === '') {
                $errors[] = "Qualification #{$n}: Country of Study is required.";
            }
            if ($equivStatus !== '' && !in_array($equivStatus, self::equivalencyStatuses(), true)) {
                $errors[] = "Qualification #{$n}: Equivalency/COC Status must be one of the listed options.";
            }
            // Equivalency/COC is conditional on foreign qualifications.
            if ($country !== '' && !self::isEthiopia($country)) {
                if ($equivStatus === '' || $equivStatus === 'Not Required (Domestic)') {
                    $errors[] = "Qualification #{$n}: Equivalency/COC Status is required for foreign qualifications.";
                } elseif (in_array($equivStatus, ['Equivalency/COC Granted', 'Applied / Under Review'], true)) {
                    if ($equivRef === '') {
                        $errors[] = "Qualification #{$n}: Equivalency/COC Reference Number is required for this status.";
                    }
                    if ($equivDoc === '') {
                        $errors[] = "Qualification #{$n}: Equivalency/COC Document upload is required for this status.";
                    }
                }
            }
        }

        // ── 1.5 Languages ─────────────────────────────────────────
        $langs = is_array($d['languages'] ?? null) ? self::cleanRows($d['languages'], 'languages') : [];
        $n = 0;
        foreach ($langs as $row) {
            $n++;
            if (self::str($row, 'language') === '') {
                $errors[] = "Language #{$n}: Language is required.";
            }
            $prof = self::str($row, 'proficiency_level');
            if ($prof === '') {
                $errors[] = "Language #{$n}: Proficiency Level is required.";
            } elseif (!in_array($prof, self::proficiencyLevels(), true)) {
                $errors[] = "Language #{$n}: Proficiency Level must be one of the listed options.";
            }
        }

        // ── 1.4 Additional emergency contacts ─────────────────────
        $emgs = is_array($d['emergency_contacts'] ?? null) ? self::cleanRows($d['emergency_contacts'], 'emergency_contacts') : [];
        $n = 0;
        foreach ($emgs as $row) {
            $n++;
            if (self::str($row, 'contact_name') === '') {
                $errors[] = "Additional Emergency Contact #{$n}: Name is required.";
            }
            if (self::str($row, 'relationship') === '') {
                $errors[] = "Additional Emergency Contact #{$n}: Relationship is required.";
            }
            $p = self::str($row, 'phone_number');
            if ($p === '') {
                $errors[] = "Additional Emergency Contact #{$n}: Primary Phone Number is required.";
            } elseif (!self::isValidPhone($p)) {
                $errors[] = "Additional Emergency Contact #{$n}: Primary Phone Number is invalid.";
            }
            $alt = self::str($row, 'alternate_phone');
            if ($alt !== '' && !self::isValidPhone($alt)) {
                $errors[] = "Additional Emergency Contact #{$n}: Alternate Phone Number is invalid.";
            }
        }

        // ── 1.5 Training & certifications ─────────────────────────
        $trains = is_array($d['trainings'] ?? null) ? self::cleanRows($d['trainings'], 'trainings') : [];
        $n = 0;
        foreach ($trains as $row) {
            $n++;
            if (self::str($row, 'program_name') === '') {
                $errors[] = "Training/Certification #{$n}: Program Name is required.";
            }
            $cat = self::str($row, 'program_category');
            if ($cat !== '' && !array_key_exists($cat, self::trainingCategories())) {
                $errors[] = "Training/Certification #{$n}: Category must be one of the listed options.";
            }
            $date = self::str($row, 'date');
            if ($date !== '' && !self::isValidDate($date)) {
                $errors[] = "Training/Certification #{$n}: Date must be a valid date.";
            }
        }

        return $errors;
    }

    /**
     * Validate an edit-page section POST.
     *
     * @param string $section personal|family|emergency|education
     * @param array $d Posted data for the section
     * @param array $emp Current employee row (for conditional fallbacks)
     * @return string[] Error messages
     */
    public static function validateEditSection(string $section, array $d, array $emp): array
    {
        $errors = [];

        switch ($section) {
            case 'personal':
                $errors = self::validateIdentityContact($d);

                // Effective values: posted value falls back to what is stored.
                $nationality = self::str($d, 'nationality') !== '' ? self::str($d, 'nationality') : (string)($emp['nationality'] ?? '');
                $marital = self::str($d, 'marital_status') !== '' ? self::str($d, 'marital_status') : (string)($emp['marital_status'] ?? '');

                if (self::isForeignNationality($nationality)) {
                    // Passport/permit inputs live in this section — posted values only.
                    if (self::str($d, 'passport_number') === '' && empty($emp['passport_number'])) {
                        $errors[] = 'Passport Number is required for foreign nationals.';
                    }
                    if (self::str($d, 'passport_expiry_date') === '' && empty($emp['passport_expiry_date'])) {
                        $errors[] = 'Passport Expiry Date is required for foreign nationals.';
                    }
                    if (self::str($d, 'work_permit_number') === '' && empty($emp['work_permit_number'])) {
                        $errors[] = 'Work Permit / Residence Permit Number is required for foreign nationals.';
                    }
                    if (self::str($d, 'work_permit_expiry_date') === '' && empty($emp['work_permit_expiry_date'])) {
                        $errors[] = 'Work Permit / Residence Permit Expiry Date is required for foreign nationals.';
                    }
                }

                if ($marital === 'married') {
                    $spouseName = self::str($d, 'spouse_full_name') !== '' ? self::str($d, 'spouse_full_name') : (string)($emp['spouse_full_name'] ?? '');
                    $spouseDob = self::str($d, 'spouse_date_of_birth') !== '' ? self::str($d, 'spouse_date_of_birth') : (string)($emp['spouse_date_of_birth'] ?? '');
                    if ($spouseName === '' || $spouseDob === '') {
                        $errors[] = 'Marital status is Married — Spouse Full Name and Date of Birth are required (Family & Dependents section).';
                    }
                }

                // National ID dedup (excluding this employee).
                $nid = self::str($d, 'national_id');
                if ($nid !== '') {
                    $conflict = self::nationalIdDuplicate($nid, (string)$emp['employee_id']);
                    if ($conflict !== null) {
                        $errors[] = 'National ID is already used by another employee (' . $conflict . ').';
                    }
                }

                // Photograph is required (replace or already on file).
                $hasFile = isset($_FILES['photo']) && is_array($_FILES['photo'])
                    && ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
                if (!$hasFile && empty($emp['photo_path'])) {
                    $errors[] = 'Employee Photograph is required.';
                }
                if ($hasFile) {
                    $ext = strtolower(pathinfo((string)$_FILES['photo']['name'], PATHINFO_EXTENSION));
                    if (!in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
                        $errors[] = 'Employee Photograph must be a JPG or PNG image.';
                    } elseif ((int)$_FILES['photo']['size'] > MAX_UPLOAD_SIZE_BYTES) {
                        $errors[] = 'Employee Photograph must not exceed ' . (MAX_UPLOAD_SIZE_BYTES / 1024 / 1024) . ' MB.';
                    }
                }
                break;

            case 'family':
                $spDob = self::str($d, 'spouse_date_of_birth');
                if ($spDob !== '' && !self::isValidDate($spDob)) {
                    $errors[] = 'Spouse Date of Birth must be a valid date.';
                } elseif ($spDob !== '' && $spDob > date('Y-m-d')) {
                    $errors[] = 'Spouse Date of Birth cannot be in the future.';
                }
                if (self::str($d, 'marital_status') === 'married' || ($emp['marital_status'] ?? '') === 'married') {
                    if (self::str($d, 'spouse_full_name') === '' && empty($emp['spouse_full_name'])) {
                        $errors[] = 'Spouse Full Name is required when Marital Status is Married.';
                    }
                }
                $errors = array_merge($errors, self::validateRepeatables([
                    'dependents' => $d['dependents'] ?? [],
                ]));
                break;

            case 'emergency':
                foreach ([
                    'emergency_contact_name' => 'Emergency Contact Name',
                    'emergency_contact_relationship' => 'Emergency Contact Relationship',
                    'emergency_contact_phone' => 'Emergency Contact Phone',
                ] as $field => $label) {
                    if (self::str($d, $field) === '') {
                        $errors[] = "{$label} is required.";
                    }
                }
                $p = self::str($d, 'emergency_contact_phone');
                if ($p !== '' && !self::isValidPhone($p)) {
                    $errors[] = 'Primary Phone Number must be a valid phone number (e.g. 09XXXXXXXX or +2519XXXXXXXX).';
                }
                $alt = self::str($d, 'emergency_contact_alternate_phone');
                if ($alt !== '' && !self::isValidPhone($alt)) {
                    $errors[] = 'Alternate Phone Number must be a valid phone number.';
                }
                $errors = array_merge($errors, self::validateRepeatables([
                    'emergency_contacts' => $d['emergency_contacts'] ?? [],
                ]));
                break;

            case 'education':
                if (self::str($d, 'highest_qualification_level') === '') {
                    $errors[] = 'Highest Qualification Level is required.';
                }
                $errors = array_merge($errors, self::validateRepeatables([
                    'education' => $d['education'] ?? [],
                    'languages' => $d['languages'] ?? [],
                    'trainings' => $d['trainings'] ?? [],
                ]));
                break;
        }

        return $errors;
    }

    /* ══════════════════════════════════════════════════════════
     * PERSISTENCE (repeatable sections)
     * ══════════════════════════════════════════════════════════ */

    /** Replace all dependents for an employee. */
    public static function saveDependents(string $employeeId, array $rows): void
    {
        $rows = self::cleanRows($rows, 'dependents');
        Database::query('DELETE FROM employee_dependents WHERE employee_id = ?', [$employeeId]);
        foreach ($rows as $row) {
            $benefits = [];
            if (is_array($row['benefits'] ?? null)) {
                $benefits = array_values(array_intersect($row['benefits'], self::benefitTypes()));
            }
            $eligible = self::str($row, 'eligible_for_benefits') === 'yes' ? 1 : 0;
            Database::query(
                "INSERT INTO employee_dependents
                 (employee_id, full_name, date_of_birth, relationship, eligible_for_benefits, benefit_eligibility_types)
                 VALUES (?, ?, ?, ?, ?, ?)",
                [
                    $employeeId,
                    self::str($row, 'full_name'),
                    self::str($row, 'date_of_birth') !== '' ? self::str($row, 'date_of_birth') : null,
                    self::str($row, 'relationship') !== '' ? self::str($row, 'relationship') : null,
                    $eligible,
                    $eligible === 1 && $benefits ? implode(', ', $benefits) : null,
                ]
            );
        }
    }

    /** Replace all education records for an employee. */
    public static function saveEducation(string $employeeId, array $rows): void
    {
        $rows = self::cleanRows($rows, 'education');
        Database::query('DELETE FROM employee_education WHERE employee_id = ?', [$employeeId]);
        foreach ($rows as $row) {
            $docPath = self::str($row, 'equivalency_document_path');
            Database::query(
                "INSERT INTO employee_education
                 (employee_id, qualification_level, institution_name, field_of_study, year_of_graduation,
                  country_of_study, equivalency_status, equivalency_reference_number, equivalency_document_path)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $employeeId,
                    self::str($row, 'qualification_level'),
                    self::str($row, 'institution_name'),
                    self::str($row, 'field_of_study'),
                    (int)self::str($row, 'year_of_graduation'),
                    self::str($row, 'country_of_study'),
                    self::str($row, 'equivalency_status') !== '' ? self::str($row, 'equivalency_status') : null,
                    self::str($row, 'equivalency_reference_number') !== '' ? self::str($row, 'equivalency_reference_number') : null,
                    $docPath !== '' ? $docPath : null,
                ]
            );
        }
    }

    /** Replace all language records for an employee. */
    public static function saveLanguages(string $employeeId, array $rows): void
    {
        $rows = self::cleanRows($rows, 'languages');
        Database::query('DELETE FROM employee_languages WHERE employee_id = ?', [$employeeId]);
        foreach ($rows as $row) {
            Database::query(
                "INSERT INTO employee_languages (employee_id, language, proficiency_level) VALUES (?, ?, ?)",
                [
                    $employeeId,
                    self::str($row, 'language'),
                    self::str($row, 'proficiency_level'),
                ]
            );
        }
    }

    /** Replace all ADDITIONAL emergency contacts (the primary lives on employees). */
    public static function saveEmergencyContacts(string $employeeId, array $rows): void
    {
        $rows = self::cleanRows($rows, 'emergency_contacts');
        Database::query('DELETE FROM employee_emergency_contacts WHERE employee_id = ?', [$employeeId]);
        foreach ($rows as $row) {
            Database::query(
                "INSERT INTO employee_emergency_contacts
                 (employee_id, contact_name, relationship, phone_number, alternate_phone, contact_address)
                 VALUES (?, ?, ?, ?, ?, ?)",
                [
                    $employeeId,
                    self::str($row, 'contact_name'),
                    self::str($row, 'relationship'),
                    self::str($row, 'phone_number'),
                    self::str($row, 'alternate_phone') !== '' ? self::str($row, 'alternate_phone') : null,
                    self::str($row, 'contact_address') !== '' ? self::str($row, 'contact_address') : null,
                ]
            );
        }
    }

    /**
     * Insert Module 1 training/certification records (BLS, ACLS, IPC, …)
     * into the existing training_records table, flagged with module1_entry
     * so they can be replaced on edit without touching records owned by
     * the Training module.
     */
    public static function saveTrainings(string $employeeId, array $rows, bool $replace = true): void
    {
        $rows = self::cleanRows($rows, 'trainings');
        if ($replace) {
            Database::query('DELETE FROM training_records WHERE employee_id = ? AND module1_entry = 1', [$employeeId]);
        }
        foreach ($rows as $row) {
            $category = self::str($row, 'program_category');
            if ($category === '' || !array_key_exists($category, self::trainingCategories())) {
                $category = 'other';
            }
            $date = self::str($row, 'date');
            Database::query(
                "INSERT INTO training_records
                 (employee_id, program_name, program_category, provider, start_date, completion_status, is_mandatory, module1_entry)
                 VALUES (?, ?, ?, ?, ?, 'completed', 0, 1)",
                [
                    $employeeId,
                    self::str($row, 'program_name'),
                    $category,
                    self::str($row, 'provider') !== '' ? self::str($row, 'provider') : null,
                    $date !== '' ? $date : date('Y-m-d'),
                ]
            );
        }
    }
}
