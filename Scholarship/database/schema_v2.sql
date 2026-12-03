-- Pathways to Scholarships
-- Schema Version 2
-- Iteration 4 (fresh install). Replaces schema_v1.sql.
-- Existing v1 databases: run migrate_v1_to_v2.sql instead.

CREATE DATABASE IF NOT EXISTS scholarships
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE scholarships;

-- 1. ROLES
CREATE TABLE roles (
    role_id INT AUTO_INCREMENT PRIMARY KEY,
    role_name VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. USERS
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    role_id INT NOT NULL,
    first_name VARCHAR(100),
    last_name VARCHAR(100),
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    status ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active',
    -- 1 after a Super-admin password reset; cleared when the user sets a new password (FR-SA-03).
    must_change_password TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (role_id) REFERENCES roles(role_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. STATES
CREATE TABLE states (
    state_id INT AUTO_INCREMENT PRIMARY KEY,
    state_code VARCHAR(10) NOT NULL UNIQUE,
    state_name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. GRADE LEVELS
CREATE TABLE grade_levels (
    grade_level_id INT AUTO_INCREMENT PRIMARY KEY,
    grade_number INT NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. PROVIDER TYPES
CREATE TABLE provider_types (
    provider_type_id INT AUTO_INCREMENT PRIMARY KEY,
    provider_type_name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. PROVIDERS
CREATE TABLE providers (
    provider_id INT AUTO_INCREMENT PRIMARY KEY,
    provider_name VARCHAR(255) NOT NULL,
    provider_type_id INT NOT NULL,

    FOREIGN KEY (provider_type_id)
        REFERENCES provider_types(provider_type_id),

    UNIQUE KEY uq_provider_name_type (provider_name, provider_type_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. CATEGORIES
CREATE TABLE categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. FIELDS OF STUDY
CREATE TABLE fields_of_study (
    field_id INT AUTO_INCREMENT PRIMARY KEY,
    field_name VARCHAR(150) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. NATIONAL THEMES
CREATE TABLE national_themes (
    national_theme_id INT AUTO_INCREMENT PRIMARY KEY,
    theme_name VARCHAR(150) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. STUDENT PROFILES
CREATE TABLE student_profiles (
    profile_id INT AUTO_INCREMENT PRIMARY KEY,
    owner_user_id INT NOT NULL,
    student_name VARCHAR(150),
    state_id INT,
    grade_level_id INT,
    gpa DECIMAL(3,2),
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (owner_user_id) REFERENCES users(user_id),
    FOREIGN KEY (state_id) REFERENCES states(state_id),
    FOREIGN KEY (grade_level_id) REFERENCES grade_levels(grade_level_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. PROFILE INTERESTS
CREATE TABLE profile_interests (
    profile_id INT NOT NULL,
    field_id INT NOT NULL,

    PRIMARY KEY (profile_id, field_id),

    FOREIGN KEY (profile_id)
        REFERENCES student_profiles(profile_id)
        ON DELETE CASCADE,

    FOREIGN KEY (field_id)
        REFERENCES fields_of_study(field_id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. IMPORT BATCHES
CREATE TABLE import_batches (
    import_batch_id INT AUTO_INCREMENT PRIMARY KEY,
    uploaded_by_user_id INT NULL,
    file_name VARCHAR(255) NOT NULL,
    contributing_student VARCHAR(150) NULL,
    national_theme_id INT NULL,
    import_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status VARCHAR(50),
    total_rows INT DEFAULT 0,
    valid_rows INT DEFAULT 0,
    invalid_rows INT DEFAULT 0,
    ready_rows INT NOT NULL DEFAULT 0,
    warning_rows INT NOT NULL DEFAULT 0,
    duplicate_rows INT NOT NULL DEFAULT 0,
    error_rows INT NOT NULL DEFAULT 0,
    committed_at DATETIME NULL,
    rolled_back_at DATETIME NULL,

    FOREIGN KEY (uploaded_by_user_id)
        REFERENCES users(user_id),
    FOREIGN KEY (national_theme_id)
        REFERENCES national_themes(national_theme_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. SCHOLARSHIPS
CREATE TABLE scholarships (
    scholarship_id INT AUTO_INCREMENT PRIMARY KEY,
    scholarship_name VARCHAR(255) NOT NULL,
    provider_id INT NOT NULL,

    official_url VARCHAR(500) NOT NULL,
    normalized_url VARCHAR(500) NOT NULL,
    discovery_source VARCHAR(255),

    state_id INT NOT NULL,
    national_vs_local ENUM('National', 'State/Local') NOT NULL,
    middle_high_both ENUM('Middle School', 'High School', 'Both') NOT NULL,

    award_min DECIMAL(10,2),
    award_max DECIMAL(10,2),
    number_of_awards INT,
    renewable ENUM('Yes', 'No', 'Unknown') NOT NULL DEFAULT 'Unknown',
    maximum_potential_value DECIMAL(10,2),

    application_open_date DATE,
    application_deadline DATE,
    rolling_deadline BOOLEAN NOT NULL DEFAULT FALSE,

    residency_requirement TEXT,
    minimum_gpa DECIMAL(3,2),

    financial_need_required ENUM('Yes', 'No', 'Unknown')
        NOT NULL DEFAULT 'Unknown',
    essay_required ENUM('Yes', 'No', 'Unknown')
        NOT NULL DEFAULT 'Unknown',
    recommendation_required ENUM('Yes', 'No', 'Unknown')
        NOT NULL DEFAULT 'Unknown',
    transcript_test_required ENUM('Yes', 'No', 'Unknown')
        NOT NULL DEFAULT 'Unknown',
    community_service_requirement ENUM('Yes', 'No', 'Unknown')
        NOT NULL DEFAULT 'Unknown',
    leadership_requirement ENUM('Yes', 'No', 'Unknown')
        NOT NULL DEFAULT 'Unknown',

    other_eligibility_requirements TEXT,
    application_method ENUM('Online Form', 'Email', 'Mail', 'Other'),
    verification_date DATE NOT NULL,
    notes TEXT,

    national_theme_id INT,
    contributing_student VARCHAR(150) NULL,
    import_batch_id INT,
    verified_by_user_id INT NULL,

    status ENUM('Active', 'Archived') NOT NULL DEFAULT 'Active',

    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    -- Nullable acting-user fields
    created_by_user_id INT,
    updated_by_user_id INT,

    FOREIGN KEY (provider_id) REFERENCES providers(provider_id),
    FOREIGN KEY (state_id) REFERENCES states(state_id),
    FOREIGN KEY (national_theme_id)
        REFERENCES national_themes(national_theme_id),
    FOREIGN KEY (verified_by_user_id)
        REFERENCES users(user_id),
    FOREIGN KEY (import_batch_id)
        REFERENCES import_batches(import_batch_id),
    FOREIGN KEY (created_by_user_id)
        REFERENCES users(user_id),
    FOREIGN KEY (updated_by_user_id)
        REFERENCES users(user_id),

    -- Name + official URL is unique among ACTIVE records only (FP8).
    -- Several scholarships can share one provider page, and an archived
    -- record does not block re-adding the same scholarship.
    active_key CHAR(64)
        GENERATED ALWAYS AS (IF(status = 'Active', SHA2(CONCAT(normalized_url, '|', LOWER(TRIM(scholarship_name))), 256), NULL)) STORED,

    INDEX idx_state (state_id),
    INDEX idx_deadline (application_deadline),
    INDEX idx_status (status),
    INDEX idx_normalized_url (normalized_url),
    UNIQUE KEY uq_active_key (active_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. SCHOLARSHIP GRADES
CREATE TABLE scholarship_grades (
    scholarship_id INT NOT NULL,
    grade_level_id INT NOT NULL,

    PRIMARY KEY (scholarship_id, grade_level_id),

    FOREIGN KEY (scholarship_id)
        REFERENCES scholarships(scholarship_id)
        ON DELETE CASCADE,

    FOREIGN KEY (grade_level_id)
        REFERENCES grade_levels(grade_level_id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. SCHOLARSHIP CATEGORIES
CREATE TABLE scholarship_categories (
    scholarship_id INT NOT NULL,
    category_id INT NOT NULL,

    PRIMARY KEY (scholarship_id, category_id),

    FOREIGN KEY (scholarship_id)
        REFERENCES scholarships(scholarship_id)
        ON DELETE CASCADE,

    FOREIGN KEY (category_id)
        REFERENCES categories(category_id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 16. SCHOLARSHIP FIELDS
CREATE TABLE scholarship_fields (
    scholarship_id INT NOT NULL,
    field_id INT NOT NULL,

    PRIMARY KEY (scholarship_id, field_id),

    FOREIGN KEY (scholarship_id)
        REFERENCES scholarships(scholarship_id)
        ON DELETE CASCADE,

    FOREIGN KEY (field_id)
        REFERENCES fields_of_study(field_id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 17. PROFILE SAVED SCHOLARSHIPS
-- Saves belong to a student profile (a student's own, or a parent's child),
-- with application tracking. Replaces the old per-user saved_scholarships.
CREATE TABLE profile_saved_scholarships (
    profile_saved_id INT AUTO_INCREMENT PRIMARY KEY,
    profile_id INT NOT NULL,
    scholarship_id INT NOT NULL,
    saved_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    application_status ENUM('Interested', 'In Progress', 'Submitted', 'Awarded', 'Not Awarded')
        NOT NULL DEFAULT 'Interested',

    FOREIGN KEY (profile_id)
        REFERENCES student_profiles(profile_id)
        ON DELETE CASCADE,

    FOREIGN KEY (scholarship_id)
        REFERENCES scholarships(scholarship_id)
        ON DELETE CASCADE,

    UNIQUE KEY uq_profile_saved_scholarship (profile_id, scholarship_id),
    INDEX idx_profile_saved_scholarship (scholarship_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 18. IMPORT STAGING ROWS
CREATE TABLE import_staging_rows (
    staging_row_id INT AUTO_INCREMENT PRIMARY KEY,
    import_batch_id INT NOT NULL,
    source_row INT NOT NULL,   -- renamed from row_number (reserved word in MySQL 8 / MariaDB)
    raw_data TEXT,
    validation_status VARCHAR(30),
    error_message TEXT,

    FOREIGN KEY (import_batch_id)
        REFERENCES import_batches(import_batch_id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 19. CONTACT MESSAGES
CREATE TABLE contact_messages (
    message_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(255) NOT NULL,
    subject VARCHAR(255),
    message TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status VARCHAR(30),

    FOREIGN KEY (user_id)
        REFERENCES users(user_id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 20. SEARCH LOG
CREATE TABLE search_log (
    search_log_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    search_terms VARCHAR(255),
    state_filter VARCHAR(50),
    grade_filter VARCHAR(50),
    field_filter VARCHAR(100),
    searched_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id)
        REFERENCES users(user_id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 21. AUDIT LOG
CREATE TABLE audit_log (
    audit_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    action VARCHAR(100) NOT NULL,
    table_name VARCHAR(100),
    record_id INT,
    details TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id)
        REFERENCES users(user_id)
        ON DELETE SET NULL,

    INDEX idx_audit_created (created_at),
    INDEX idx_audit_action (action),
    INDEX idx_audit_table (table_name, record_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
