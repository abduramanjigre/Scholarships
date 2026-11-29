# Iteration 9 — Performance Testing and Staging Preparation

**Project:** Scholarship Management System  
**Date:** November 28, 2026  
**Branch:** hassan-iteration9-performance-staging

## 1. Performance Testing

### Objective
Evaluate scholarship search and administrative queries, inspect SQL execution plans, and identify database optimization opportunities.

### Test environment
- Database: MariaDB 10.4.32
- Database name: scholarships
- Local database port: 3308
- PHP: 8.0.30
- Local dataset: 17 scholarships
- Import staging rows: 293

**Dataset limitation:** The local database contains only 17 scholarships. These results establish a local baseline, not production-scale performance.

### Performance results

| Test | Execution time | Rows returned |
|---|---:|---:|
| Scholarship name sorting | 1.21 ms | 17 |
| Application deadline sorting | 0.52 ms | 17 |
| Keyword search (education) | 0.45 ms | 1 |
| Administrator list with field count | 0.56 ms | 17 |

### Query plan findings
1. Scholarship name sorting uses existing provider and primary-key indexes.
2. Deadline sorting completed quickly on the current dataset.
3. Keyword searching uses table scans because leading-wildcard LIKE conditions cannot normally use ordinary B-tree indexes efficiently.
4. State filtering scans the small scholarship table; the state-code lookup uses an existing index.
5. Grade and field filters use existing relationship-table indexes. Those relationship tables currently contain no records.
6. The administrator field-count subquery uses an existing relationship-table index.

### Index review
The schema includes indexes for scholarship status, state, deadlines, normalized URLs, providers, saved scholarships, audit logs, and scholarship/student relationships.

**Decision:** No additional indexes were introduced. The measured queries completed in less than 2 milliseconds, and the small dataset does not justify additional indexes without representative-scale testing.

## 2. Staging Deployment Preparation

### Environment and configuration
- The project uses PHP, MariaDB/MySQL, PDO, and Bootstrap.
- Local PHP is 8.0.30.
- Required extensions verified: PDO, pdo_mysql, mysqli, mbstring, fileinfo, and openssl.
- PHP 8.0 is end-of-life. A real staging host should use a currently supported PHP version after compatibility testing.

### Configuration security
- `includes/config.example.php` is the configuration template.
- `includes/config.php` contains environment-specific credentials.
- `includes/config.php` is excluded by `.gitignore`.
- Staging must use its own configuration and database credentials.
- The local Scholarship database uses port 3308. The example configuration's default port 3306 does not change this local setup.

### Database installation sequence
1. `database/schema_v2.sql`
2. `database/seed_reference_data.sql`
3. `database/seed_sample_scholarships.sql` (optional)
4. `database/migrate_parent_child_saved_scholarships.sql`
5. `database/migrate_fp8_application_tracking.sql`

The parent/child migration creates `profile_saved_scholarships`. The application-tracking migration adds `application_status` to that table and must run afterward.

`migrate_v1_to_v2.sql` is for upgrading an older database, not a fresh installation.

Migrations must be checked against the target database before execution. The existing local database must not be dropped or overwritten.

### Upload requirements
The application expects uploaded import files in `storage/imports`. The staging web-server process needs appropriate write permissions. Uploaded files are deleted after parsing according to project documentation.

The local-development `777` permission instruction must not be used on a public staging or production server.

### Administrator setup
`database/seed_admin.php` creates Super-admin and Administrator accounts. It validates email addresses and passwords, hashes passwords using PHP `password_hash()`, and records setup in the audit log.

The script must only be run against the intended staging database after verifying its schema and reference roles.

## 3. Staging Status

No external staging server or hosting account has been provided by the team or instructor.

Completed:
- Local performance baseline and query-plan review.
- Configuration and credential-protection review.
- Database schema and migration-order review.
- Upload requirements review.
- Administrator setup review.

Pending:
- Public staging deployment.
- Remote database connectivity verification.
- Remote website and administrator-access verification.
- Remote upload and import testing.

A separate staging database and configuration must be used when hosting becomes available.

## 4. Remaining Work

- [x] Run PHP syntax checks across the project.
- [ ] Test performance with a representative dataset.
- [ ] Prepare a separate staging environment when hosting becomes available.
- [ ] Verify staging database connectivity.
- [ ] Verify website pages and administrator login.
- [ ] Verify upload permissions and import functionality.
- [ ] Record deployment results and prepare presentation notes.

## 5. Conclusion

The initial performance baseline has been established and execution plans reviewed. No additional indexes are currently justified by the measured results.

Staging requirements have been documented. Public staging deployment remains pending because no hosting environment has been provided.

The next phase is code validation, deployment preparation, and staging verification when hosting becomes available.

## 6. PHP Syntax Validation

All 72 PHP files were checked using PHP 8.0.30 CLI. No syntax errors were detected.


## 7. Regression Testing

The following six test groups completed successfully:

- `test_rbac.php` — 6 passed, 0 failed.
- `test_rbac_pages.php` — 12 passed, 0 failed.
- `test_import.php` — completed successfully.
- `test_validation_cases.php` — 72 validation checks passed.
- `test_scholarship_detail.php` — 9 passed.
- `test_search_logger.php` — 5 passed.

Two database-dependent test groups could not be completed in the isolated Git working copy:

- `test_iteration4_fixes.php`
- `test_data_quality.php`

Both require `includes/config.php` and a database connection. That configuration was intentionally not copied into this working copy to protect the separate local XAMPP configuration.

These two tests remain pending and should be run later in a properly configured test environment.
## Iteration 9 local performance test — 5,000 records

Test environment: Local MariaDB 10.4.32, isolated database `scholarships_team_test`, with 5,000 synthetic scholarship records.

| Query | Execution time |
|---|---:|
| Active scholarships sorted by scholarship name, limit 50 | 0.00540510 seconds (5.405 ms) |
| Active scholarships sorted by application deadline, limit 50 | 0.00074970 seconds (0.750 ms) |
| Active scholarship keyword search for `%Performance%`, limit 50 | 0.00064950 seconds (0.650 ms) |

Limitations: These are single-run local measurements, not production benchmarks. The synthetic records use NULL application deadlines, one test provider, and one test state. Relationship-filter performance was not established by this dataset. The original `scholarships` database was not used or modified.
