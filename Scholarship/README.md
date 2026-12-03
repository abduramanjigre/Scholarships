# Pathways to Scholarships

**Helping families find scholarships they actually qualify for.**

Scholarship information is scattered across aggregator sites, foundations, state agencies and local organizations, so families rarely know what exists, who is eligible or when applications are due. Pathways to Scholarships collects that information into one searchable, nationwide dataset that families can filter by **state, grade level (6–12) and field of study**.

The data comes from our partner Data Science class. Its students research scholarships for assigned states and national themes and submit them as spreadsheets. This application batch-imports those files, cleans and de-duplicates them, lets administrators review and correct every record, and exports the merged dataset back to the Data Science class for analysis.

> ICS 325 Web Application Development · Metropolitan State University · Fall 2026

| | |
|---|---|
| **Production URL** | _add link here_ |
| **Release** | `v1.0` |
| **Run it locally** | [docs/INSTALL.md](docs/INSTALL.md) (about 15 minutes) |

---

## Features by role

| Role | What they can do |
|---|---|
| **Visitor** (no account) | Search scholarships by state (including national), grade and field of study; open a detail page with award, deadline, eligibility and a link to the official provider page; view Scholarship Facts charts; read About and FAQ; send a message through Contact |
| **Student** | Everything a visitor can do, plus a profile (state, grade, interests), personalized **My Matches**, and **Saved Scholarships** with application status tracking |
| **Parent** | Everything a visitor can do, plus add and edit child profiles, see matches for each child, and save scholarships for a child from the parent dashboard |
| **Administrator** | Dashboard; batch import with validation report, staging review, commit and rollback; manage scholarships (create, edit, archive, restore, bulk actions, mark verified); providers (edit, merge duplicates); coverage reports; data-quality report; import history; CSV/Excel export; download the import template |
| **Super-admin** | Everything an administrator can do, plus user management, reference data (states, grades, categories, fields, themes) and the audit log |

### Import pipeline
1. An administrator uploads a `.csv` or `.xlsx` file from the Data Science class.
2. Each row is cleaned: stray spaces trimmed, full state names converted to 2-letter codes, `$1,000`-style amounts parsed, Excel dates read, grade ranges such as "9–12" expanded, and each scholarship classified as national or state/local.
3. Duplicates are detected by official URL and name within the file, across files and against live data.
4. A validation report marks every row as *Ready*, *Warning*, *Duplicate* or *Error*, with the reason.
5. The administrator reviews the staged rows and commits them. A whole batch can be rolled back, and every step is recorded in the audit log.

---

## Tech stack

| Layer | Technology |
|---|---|
| Front end | HTML5, CSS3, Bootstrap 5, jQuery, DataTables, Chart.js |
| Back end | PHP 8 (no framework) |
| Database | MySQL 8 / MariaDB 10.4+, accessed through PDO prepared statements |
| Local development | XAMPP, or PHP's built-in server |

Security: prepared statements for every query, escaped output, CSRF tokens on every form, hashed passwords (12–72 characters), role checks on every admin page, upload type and size checks, and credentials kept out of the repository.

---

## Quick start

Full instructions and troubleshooting are in **[docs/INSTALL.md](docs/INSTALL.md)**. The short version:

```bash
# 1. Load the database (or import these three files in phpMyAdmin, in this order)
mysql -u root < database/schema_v2.sql
mysql -u root < database/seed_reference_data.sql
mysql -u root < database/seed_sample_scholarships.sql   # optional sample data

# 2. Configure
cp includes/config.example.php includes/config.php     # edit if your DB login or port differ

# 3. Create the Super-admin and Administrator logins
php database/seed_admin.php

# 4. Run (skip this if you are using XAMPP's Apache)
mkdir -p storage
php -S localhost:8080 -t public
```

Then open **http://localhost:8080** (or `http://localhost/<your-folder>/public/` with XAMPP). Student and parent accounts are created from the **Register** page.

---

## Running the tests

From the project root, with `includes/config.php` in place and the database loaded:

```bash
php tests/test_import.php
php tests/test_validation_cases.php
php tests/test_iteration4_fixes.php
php tests/test_rbac.php
php tests/test_rbac_pages.php
php tests/test_scholarship_detail.php
php tests/test_search_logger.php
```

`tests/test_data_quality.php` writes temporary records, so it only runs against a separate database named `scholarships_team_test`. See "Automated tests" in [docs/INSTALL.md](docs/INSTALL.md).

---

## Repository layout

```
public/      Pages served to the browser (this is the web root)
includes/    Shared PHP: database connection, auth, security helpers, layout, import pipeline
src/         Import cleaning and validation library
database/    Schema, seed scripts, migrations, admin setup script
tests/       Automated checks and sample Data Science files
docs/        Install guide, ERD, wireframes, user stories, iteration notes
```

---

## Project status

| Iteration | Focus | Status |
|---|---|---|
| 1 | Requirements, wireframes, ERD | Complete |
| 2 | Database and site skeleton | Complete |
| 3 | Batch import pipeline | Complete |
| 4 | Admin scholarship management | Complete |
| 5 | Scholarship search | Complete |
| 6 | Data quality, export, dashboards | Complete |
| 7 | Login and role-based access | Complete |
| 8 | Student and parent features | Complete |
| 9 | Security, accessibility, performance, staging prep | Complete |
| 10 | Final data load, testing, deployment, presentation | In progress |

---

## Documentation

- [Install guide](docs/INSTALL.md)
- [ERD](docs/erd.png) · [Wireframes](docs/fp1_wireframes.pdf)
- [Field inventory](docs/field_inventory.md) · [Cleaning rules](docs/ubah_cleaning_rules.md)
- User stories: [visitor](docs/user-stories/visitor-user-stories.md) · [student and parent](docs/student_parent_user_stories.md) · [admin](docs/admin_user_stories.md) · [super-admin](docs/user-stories/super-admin-user-stories.md)
- [Access control test matrix](docs/access_control_test_matrix.md)
- Iteration notes: [4](docs/iteration4_changes.md) · [9 accessibility](docs/iteration9_accessibility_responsive.md) · [9 performance and staging](docs/iteration9_performance_staging.md)

---

## Team

| Name | GitHub |
|---|---|
| Abdurahman Jigre | [@abduramanjigre](https://github.com/abduramanjigre) |
| Hassan Hussein | [@Hassanh22](https://github.com/Hassanh22) |
| Ubah Mohamed | [@Um-sys](https://github.com/Um-sys) |
