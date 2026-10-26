# Pathways to Scholarships

ICS 325 Final Project (Fall 2026). This web app helps parents and students find scholarships by **state, grade level, and field of study**. It batch-imports the Data Science class's scholarship files, cleans and de-duplicates them, and lets administrators curate the merged dataset.

**Current iteration:** 4 (Admin CRUD). Login and roles arrive in Iteration 7. Until then every page runs in **development mode with no login**, so run it locally or behind HTTP Basic Auth only.

Stack: PHP 8.x (vanilla), MySQL 8 / MariaDB 10.4+, PDO prepared statements, Bootstrap 5, jQuery, and DataTables (all from CDN). There are no build tools.

---

## Install (about 15 minutes)

### 1. Get the code
```bash
git clone <repo-url> Scholarship-platform
```
**Recommended:** point the web server's document root (or a VirtualHost) at `Scholarship-platform/public/`.

**On XAMPP:** put the folder in `htdocs/` and browse to `http://localhost/Scholarship-platform/`. The root `.htaccess` sends requests to `public/` and blocks `includes/`, `database/`, `tests/` and `storage/`. This needs `mod_rewrite`, which XAMPP enables by default.

### 2. Create the database
In a terminal, or by pasting each file into phpMyAdmin's SQL tab, **in this order**:
```bash
mysql -u root -p < database/schema_v2.sql
mysql -u root -p < database/seed_reference_data.sql
mysql -u root -p < database/seed_sample_scholarships.sql
```
This creates the `scholarships` database (utf8mb4) with all 21 tables, the reference data (50 states + National, grades 6–12, categories, fields of study, provider types, 29 national themes, 5 roles), a placeholder development user (`dev@example.com`, user_id 1) and 10 sample scholarships.

> **Already have the old v1 database?** Back it up, then run `database/migrate_v1_to_v2.sql`. It is safe to run more than once, and it works whether or not the old script created all its tables. A clean reinstall is simpler if your data can be re-imported.

### 3. Configure
```bash
cp includes/config.example.php includes/config.php
```
Edit `includes/config.php` with your database user and password. `includes/config.php` is in `.gitignore`. **Never commit it.**

| Key | Meaning |
|---|---|
| `dev_mode` | `true` until Iteration 7. Shows the banner and attributes actions to `dev_user_id`. |
| `dev_user_id` | `1` = the seeded dev user. Must be a real `users.user_id`. |

### 4. PHP extensions
`pdo_mysql`, `mbstring`, `zip` (for .xlsx imports) and `simplexml`. All of these are on by default in XAMPP.

### 5. Check it works
1. Open the home page. You should see the yellow **Development mode** banner.
2. Go to **Admin → Import Files** and upload `tests/Mohamed_Ubah.csv`. Review the report and click **Commit**.
3. Go to **Admin → Manage Scholarships**. The 20 imported scholarships appear, filterable by student "Ubah Mohamed".
4. Go to **Admin → Audit Log**. You should see `import` and `commit` entries.

CLI checks (run from the project root; they need `includes/config.php`):
```bash
php tests/test_iteration4_fixes.php
php tests/test_import.php
php tests/test_validation_cases.php
```

---

## Folder structure
```
public/            Web root: every page a browser can open
  assets/          site.css, site.js
includes/          Shared PHP (not web-accessible)
  app.php          One include per page: session, DB, auth stubs, helpers
  config_loader.php, db.php, auth.php, security.php
  admin_helpers.php, scholarship_form.php
  import_upload.php, import_pipeline.php
  header.php, nav.php, footer.php, dev_banner.php, flash.php
src/import/        Import cleaning/validation library (no DB access)
database/          schema_v2.sql, migrate_v1_to_v2.sql, seed files
storage/imports/   Temporary upload storage (files deleted after parsing)
tests/             CLI tests and sample/edge-case data files
docs/              ERD, wireframes, user stories, cleaning rules, change log
```

## Pages
| Page | Requirement | Purpose |
|---|---|---|
| `index.php`, `scholarships.php` | FR-PUB-01, FR-SRCH (start) | Quick search and results |
| `about.php`, `faq.php`, `contact.php` | FR-PUB-02 | Public info; contact form saves to DB |
| `import.php` | FR-IMP-02 | Upload .csv/.xlsx (≤10 files, ≤5 MB each) |
| `import_validation.php` | FR-IMP-07/08 | Per-row Ready/Warning/Duplicate/Error report; set national theme; commit or discard |
| `import_history.php` | FR-IMP-09/10 | Batches with contributor and counts; commit and rollback |
| `download_template.php` | FR-IMP-01 | Official 29-column CSV template |
| `admin_scholarships.php` | FR-ADM-05 | DataTables list; filters; bulk verify/archive/restore/set theme |
| `scholarship_edit.php` | FR-ADM-01/02/03 | Create/view/edit; archive/restore; mark verified; change history |
| `admin_providers.php` | FR-ADM-04 | Create, edit, delete unused, merge, likely-duplicate finder |
| `admin_audit_log.php` | FR-SA-05 | Filterable audit log |

## Security notes
- Every query uses PDO prepared statements. Table and column names in dynamic SQL come from code constants only.
- All output goes through `e()` (`htmlspecialchars`).
- Every POST form carries a CSRF token, checked with `verify_csrf()`.
- Database errors are logged with `error_log()` and never shown to users (`user_error_message()`).
- Uploads: extension + magic-byte check, 5 MB limit, random file name, stored outside `public/`, deleted after parsing.
- Every admin page calls `require_role()`. It is a stub until Iteration 7, so **do not deploy publicly before Iteration 7** without HTTP Basic Auth.

See `docs/iteration4_changes.md` for everything changed in Iteration 4, mapped to requirement IDs.
