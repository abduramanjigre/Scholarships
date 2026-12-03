-- v1.0 upgrade: temporary passwords after a Super-admin reset (FR-SA-03).
-- Only for databases created before v1.0. A fresh install from schema_v2.sql already has this column.
-- Check first: SHOW COLUMNS FROM users LIKE 'must_change_password';  (no rows = run this file)

USE scholarships;

ALTER TABLE users
    ADD COLUMN must_change_password TINYINT(1) NOT NULL DEFAULT 0 AFTER status;
