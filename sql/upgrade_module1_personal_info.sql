-- ════════════════════════════════════════════════════════════════════
-- Module 1 — Personal Information: schema upgrade for the EXISTING
-- Washington Healthcare EMDM database (`whris`).
--
-- This script EXTENDS your current database — it does not recreate or
-- replace any existing table or column. Run it once against your live
-- database (phpMyAdmin / mysql CLI).
--
-- NOTE: the application also applies these same changes automatically
-- on first use (see core/Module1.php → Module1::ensureSchema()), so
-- running this file is optional but recommended for review/DBA control.
-- Re-running this file as-is will error on duplicate columns — run once.
-- ════════════════════════════════════════════════════════════════════

-- ────────────────────────────────────────────────────────────────────
-- 1.1 / 1.2 / 1.3 / 1.4 / 1.5 — new columns on the existing `employees`
-- table (all nullable; existing rows and columns are untouched).
-- ────────────────────────────────────────────────────────────────────
ALTER TABLE `employees`
  ADD COLUMN `title`                             varchar(20)     DEFAULT NULL,
  ADD COLUMN `father_name`                       varchar(50)     DEFAULT NULL,
  ADD COLUMN `grandfather_name`                  varchar(50)     DEFAULT NULL,
  ADD COLUMN `amharic_full_name`                 varchar(100)    DEFAULT NULL,
  ADD COLUMN `place_of_birth`                    varchar(100)    DEFAULT NULL,
  ADD COLUMN `national_id`                       varchar(50)     DEFAULT NULL,
  ADD COLUMN `passport_number`                   varchar(30)     DEFAULT NULL,
  ADD COLUMN `passport_expiry_date`              date            DEFAULT NULL,
  ADD COLUMN `work_permit_number`                varchar(50)     DEFAULT NULL,
  ADD COLUMN `work_permit_expiry_date`           date            DEFAULT NULL,
  ADD COLUMN `work_email`                        varchar(100)    DEFAULT NULL,
  ADD COLUMN `residential_region`                varchar(100)    DEFAULT NULL,
  ADD COLUMN `zone_subcity`                      varchar(100)    DEFAULT NULL,
  ADD COLUMN `woreda`                            varchar(100)    DEFAULT NULL,
  ADD COLUMN `house_number`                      varchar(30)     DEFAULT NULL,
  ADD COLUMN `emergency_contact_alternate_phone` varchar(20)     DEFAULT NULL,
  ADD COLUMN `emergency_contact_address`         text            DEFAULT NULL,
  ADD COLUMN `spouse_full_name`                  varchar(100)    DEFAULT NULL,
  ADD COLUMN `spouse_date_of_birth`              date            DEFAULT NULL,
  ADD COLUMN `highest_qualification_level`       varchar(50)     DEFAULT NULL;

-- 1.1 — National ID (Fayda/Kebele) uniqueness / dedup.
-- NULL is allowed (multiple employees without an ID), duplicates are not.
ALTER TABLE `employees`
  ADD UNIQUE KEY `uq_employees_national_id` (`national_id`);

-- 1.5 — flag for Module 1 training/certification rows so they can be
-- managed from the personnel module without touching Training-module rows.
ALTER TABLE `training_records`
  ADD COLUMN `module1_entry` tinyint(1) NOT NULL DEFAULT 0;

-- ────────────────────────────────────────────────────────────────────
-- 1.3 — Family & Authorized Dependents (one record per dependent).
-- ────────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `employee_dependents` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ────────────────────────────────────────────────────────────────────
-- 1.5 — Education & Qualifications (one record per qualification,
-- including Equivalency/COC status, reference number and document).
-- ────────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `employee_education` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ────────────────────────────────────────────────────────────────────
-- 1.5 — Languages (repeatable: language + proficiency level).
-- ────────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `employee_languages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `employee_id` varchar(100) NOT NULL,
  `language` varchar(50) NOT NULL,
  `proficiency_level` varchar(30) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_emplay_employee` (`employee_id`),
  CONSTRAINT `employee_languages_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`employee_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ────────────────────────────────────────────────────────────────────
-- 1.4 — ADDITIONAL emergency contacts (repeatable). The primary
-- emergency contact stays on `employees` (emergency_contact_name,
-- emergency_contact_relationship, emergency_contact_phone,
-- emergency_contact_alternate_phone, emergency_contact_address).
-- ────────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `employee_emergency_contacts` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ────────────────────────────────────────────────────────────────────
-- Gender: Module 1 offers Male / Female only — park any legacy 'other'
-- rows on NULL, then drop the 'other' value from the enum. Idempotent.
-- ────────────────────────────────────────────────────────────────────
UPDATE `employees` SET `gender` = NULL WHERE `gender` = 'other';
ALTER TABLE `employees` MODIFY `gender` enum('male','female') DEFAULT NULL;

-- ────────────────────────────────────────────────────────────────────
-- Names: Module 1 collects First + Father + Grandfather only — drop the
-- legacy Western name columns from `employees`. One-shot (a re-run errors
-- because the columns no longer exist).
-- ────────────────────────────────────────────────────────────────────
ALTER TABLE `employees` DROP COLUMN `last_name`;
ALTER TABLE `employees` DROP COLUMN `middle_name`;
