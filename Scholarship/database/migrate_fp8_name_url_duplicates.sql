-- FP8: duplicate = same scholarship name + same official URL (was: URL alone).
-- Several different scholarships can share one provider page (e.g. deca.org/scholarships).
-- Run once in phpMyAdmin (SQL tab) on the scholarship database.

ALTER TABLE scholarships
    DROP INDEX uq_active_url,
    DROP COLUMN active_url;

ALTER TABLE scholarships
    ADD active_key CHAR(64)
        GENERATED ALWAYS AS (IF(status = 'Active', SHA2(CONCAT(normalized_url, '|', LOWER(TRIM(scholarship_name))), 256), NULL)) STORED,
    ADD UNIQUE KEY uq_active_key (active_key);
