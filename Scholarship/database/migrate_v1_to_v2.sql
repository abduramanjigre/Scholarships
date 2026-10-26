-- Pathways to Scholarships
-- Migration: schema v1 -> schema v2 (Iteration 4)
--
-- Use this ONLY if you want to keep data in an existing v1 database.
-- For a clean start, drop the database and run schema_v2.sql + the seed files.
--
-- Safe to run more than once: every step checks information_schema first.
-- Back up first:  mysqldump scholarships > backup_before_v2.sql

USE scholarships;

DROP PROCEDURE IF EXISTS pts_migrate_v2;

DELIMITER $$
CREATE PROCEDURE pts_migrate_v2()
BEGIN
    DECLARE fk_name VARCHAR(64);

    -- 1. Tables that schema_v1.sql never created (script stopped at the
    --    reserved word `row_number`). Created here if missing.
    CREATE TABLE IF NOT EXISTS import_staging_rows (
        staging_row_id INT AUTO_INCREMENT PRIMARY KEY,
        import_batch_id INT NOT NULL,
        source_row INT NOT NULL,
        raw_data TEXT,
        validation_status VARCHAR(30),
        error_message TEXT,
        FOREIGN KEY (import_batch_id) REFERENCES import_batches(import_batch_id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    CREATE TABLE IF NOT EXISTS contact_messages (
        message_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NULL,
        name VARCHAR(150) NOT NULL,
        email VARCHAR(255) NOT NULL,
        subject VARCHAR(255),
        message TEXT NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        status VARCHAR(30),
        FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    CREATE TABLE IF NOT EXISTS search_log (
        search_log_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NULL,
        search_terms VARCHAR(255),
        state_filter VARCHAR(50),
        grade_filter VARCHAR(50),
        field_filter VARCHAR(100),
        searched_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    CREATE TABLE IF NOT EXISTS audit_log (
        audit_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NULL,
        action VARCHAR(100) NOT NULL,
        table_name VARCHAR(100),
        record_id INT,
        details TEXT,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    -- 2. Rename import_staging_rows.row_number -> source_row
    IF EXISTS (SELECT 1 FROM information_schema.COLUMNS
               WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'import_staging_rows'
                 AND COLUMN_NAME = 'row_number') THEN
        ALTER TABLE import_staging_rows CHANGE `row_number` source_row INT NOT NULL;
    END IF;

    -- 3. import_batches: nullable uploader, contributor, theme, per-status counts
    ALTER TABLE import_batches MODIFY uploaded_by_user_id INT NULL;

    IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS
                   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'import_batches'
                     AND COLUMN_NAME = 'contributing_student') THEN
        ALTER TABLE import_batches
            ADD contributing_student VARCHAR(150) NULL AFTER file_name,
            ADD national_theme_id INT NULL AFTER contributing_student,
            ADD ready_rows INT NOT NULL DEFAULT 0,
            ADD warning_rows INT NOT NULL DEFAULT 0,
            ADD duplicate_rows INT NOT NULL DEFAULT 0,
            ADD error_rows INT NOT NULL DEFAULT 0,
            ADD committed_at DATETIME NULL,
            ADD rolled_back_at DATETIME NULL,
            ADD CONSTRAINT fk_batch_theme FOREIGN KEY (national_theme_id)
                REFERENCES national_themes(national_theme_id);
    END IF;

    -- 4. scholarships: drop contributing_student_user_id (DS students are not app users)
    IF EXISTS (SELECT 1 FROM information_schema.COLUMNS
               WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'scholarships'
                 AND COLUMN_NAME = 'contributing_student_user_id') THEN
        SELECT CONSTRAINT_NAME INTO fk_name
        FROM information_schema.KEY_COLUMN_USAGE
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'scholarships'
          AND COLUMN_NAME = 'contributing_student_user_id'
          AND REFERENCED_TABLE_NAME IS NOT NULL
        LIMIT 1;
        IF fk_name IS NOT NULL THEN
            SET @sql = CONCAT('ALTER TABLE scholarships DROP FOREIGN KEY `', fk_name, '`');
            PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;
        END IF;
        ALTER TABLE scholarships DROP COLUMN contributing_student_user_id;
    END IF;

    IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS
                   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'scholarships'
                     AND COLUMN_NAME = 'contributing_student') THEN
        ALTER TABLE scholarships
            ADD contributing_student VARCHAR(150) NULL AFTER national_theme_id,
            ADD verified_by_user_id INT NULL AFTER import_batch_id,
            ADD CONSTRAINT fk_sch_verified_by FOREIGN KEY (verified_by_user_id)
                REFERENCES users(user_id);
    END IF;

    -- 5. URL uniqueness among ACTIVE records only
    IF EXISTS (SELECT 1 FROM information_schema.STATISTICS
               WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'scholarships'
                 AND INDEX_NAME = 'uq_normalized_url') THEN
        ALTER TABLE scholarships DROP INDEX uq_normalized_url;
    END IF;

    IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS
                   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'scholarships'
                     AND COLUMN_NAME = 'active_url') THEN
        ALTER TABLE scholarships
            ADD active_url VARCHAR(500)
                GENERATED ALWAYS AS (IF(status = 'Active', normalized_url, NULL)) STORED,
            ADD INDEX idx_status (status),
            ADD INDEX idx_normalized_url (normalized_url),
            ADD UNIQUE KEY uq_active_url (active_url);
    END IF;

    -- 6. audit_log indexes
    IF NOT EXISTS (SELECT 1 FROM information_schema.STATISTICS
                   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'audit_log'
                     AND INDEX_NAME = 'idx_audit_created') THEN
        ALTER TABLE audit_log
            ADD INDEX idx_audit_created (created_at),
            ADD INDEX idx_audit_action (action),
            ADD INDEX idx_audit_table (table_name, record_id);
    END IF;

    -- 7. Old batches: fill per-status counts from staging rows
    UPDATE import_batches b SET
        ready_rows     = (SELECT COUNT(*) FROM import_staging_rows r WHERE r.import_batch_id = b.import_batch_id AND r.validation_status = 'Ready'),
        warning_rows   = (SELECT COUNT(*) FROM import_staging_rows r WHERE r.import_batch_id = b.import_batch_id AND r.validation_status = 'Warning'),
        duplicate_rows = (SELECT COUNT(*) FROM import_staging_rows r WHERE r.import_batch_id = b.import_batch_id AND r.validation_status = 'Duplicate'),
        error_rows     = (SELECT COUNT(*) FROM import_staging_rows r WHERE r.import_batch_id = b.import_batch_id AND r.validation_status = 'Error');
END$$
DELIMITER ;

CALL pts_migrate_v2();
DROP PROCEDURE pts_migrate_v2;
