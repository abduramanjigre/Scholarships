# Install Guide

How to run Pathways to Scholarships on your own computer (about 15 minutes), and how to deploy it to a web host.

## Requirements
- PHP 8.0 or newer (8.2+ recommended; 8.0 is end-of-life)
- MySQL 8 or MariaDB 10.4+
- PHP extensions `pdo_mysql`, `mbstring`, `zip`, `simplexml` and `fileinfo` (all on by default in XAMPP)
- An internet connection in the browser: Bootstrap, jQuery, DataTables and Chart.js load from a CDN

The easiest setup is [XAMPP](https://www.apachefriends.org/), which includes all of the above.

> In this guide, **"the project folder"** means the folder that contains `README.md`, `public/` and `database/`. If you downloaded the ZIP from GitHub, it is the `Scholarship` folder inside `Scholarships-main`.

---

## 1. Copy the project into XAMPP
Put the project folder inside XAMPP's `htdocs` folder and name it `Scholarship`:

- **Mac:** `/Applications/XAMPP/xamppfiles/htdocs/Scholarship`
- **Windows:** `C:\xampp\htdocs\Scholarship`

Start **Apache** and **MySQL** in the XAMPP control panel.

## 2. Create the database
1. Open **http://localhost/phpmyadmin**.
2. Click the **phpMyAdmin logo** (top left) so no database is selected, then open the **Import** tab.
3. Import these files from the `database/` folder **one at a time, in this order**:
   1. `schema_v2.sql`: creates the `scholarships` database and all 21 tables
   2. `seed_reference_data.sql`: roles, states, grades, categories, fields of study and national themes
   3. `seed_sample_scholarships.sql`: 10 sample scholarships (optional, useful for testing and the demo)
4. Check that `scholarships` appears in the sidebar with **21 tables**.

Command-line alternative (from the project folder):
```bash
mysql -u root < database/schema_v2.sql
mysql -u root < database/seed_reference_data.sql
mysql -u root < database/seed_sample_scholarships.sql
```

> A fresh install from `schema_v2.sql` already includes every migration. **Don't** run the `migrate_*.sql` files on a fresh install; they are only for upgrading an older database (see "Upgrading an existing database" below).

## 3. Configure
Copy `includes/config.example.php` to `includes/config.php`. The XAMPP defaults already match:

```php
'db_host' => '127.0.0.1',
'db_port' => '3306',      // use the MySQL port shown in the XAMPP control panel
'db_name' => 'scholarships',
'db_user' => 'root',
'db_pass' => '',
'dev_mode' => false,
```

`includes/config.php` is in `.gitignore`. **Never commit it.** Set `dev_mode` to `true` only on your own computer when you need detailed database error messages.

## 4. Create the admin logins
The database starts with **no usable login**. Student and parent accounts are made on the site's Register page, but the Super-admin and Administrator accounts must be created with this script. Open a terminal in the project folder and run:

```bash
php database/seed_admin.php
```

On XAMPP, use XAMPP's PHP if `php` isn't recognized:
- **Mac:** `/Applications/XAMPP/xamppfiles/bin/php database/seed_admin.php`
- **Windows:** `C:\xampp\php\php.exe database\seed_admin.php`

It asks for an email and password for the **Super-admin**, then for the **Administrator**. Passwords must be 12–72 characters, and you can't reuse `dev@example.com`. It prints `Accounts created.` when done. The password is visible as you type, so run it somewhere private.

Run it **once**. Running it again with the same emails fails with "Seed failed; no changes saved" (that is expected and changes nothing).

## 5. Allow uploads
The import feature saves uploaded files to a `storage/` folder in the project folder.

- **Windows (XAMPP):** usually nothing to do. If an upload fails, create a folder named `storage` in the project folder.
- **Mac (XAMPP):** Apache runs as a separate user and can't write to your folder. In Terminal:
  ```bash
  mkdir -p /Applications/XAMPP/xamppfiles/htdocs/Scholarship/storage
  chmod -R 777 /Applications/XAMPP/xamppfiles/htdocs/Scholarship/storage
  ```
  `777` is for your own computer only. Never use it on a real server (see "Deploying to production").

## 6. Open the site
Go to **http://localhost/Scholarship/public/**. You should see the home page.

### Without XAMPP
If you have PHP and MySQL/MariaDB installed some other way, do steps 2–4, then from the project folder run:

```bash
mkdir -p storage
php -S localhost:8080 -t public
```

and open **http://localhost:8080**. Press `Ctrl+C` to stop it. The built-in server is for development only.

## 7. Check it works
1. **Visitor:** open **Search**, pick a state and grade, and open a scholarship. The detail page should show the award, deadline and a link to the provider.
2. **Admin:** click **Log in** and sign in with the Administrator account from step 4. An **Admin** menu appears.
3. Go to **Admin → Import Files** and upload `tests/Mohamed_Ubah.csv`. Review the validation report and click **Commit**.
4. Go to **Admin → Manage Scholarships**. The imported scholarships should be listed.
5. Log in as the **Super-admin** and open **Audit Log**. You should see `import` and `commit` entries.
6. **Student / parent:** log out, click **Register**, create a Student account, fill in the profile and open **My Matches**. Repeat with a Parent account, add a child and open the parent dashboard.

---

## Upgrading an existing database
Only needed if you installed before v1.0 and want to keep your data. **Every existing team database needs at least the last row below** after pulling v1.0. Otherwise, drop the database (**Operations → Drop the database** in phpMyAdmin) and repeat step 2.

In phpMyAdmin, select `scholarships`, open the **SQL** tab and run each check:

| Check (SQL tab) | If it returns **no rows**, import |
|---|---|
| `SHOW TABLES LIKE 'profile_saved_scholarships';` | `migrate_parent_child_saved_scholarships.sql`, then `migrate_fp8_application_tracking.sql` |
| `SHOW COLUMNS FROM profile_saved_scholarships LIKE 'application_status';` | `migrate_fp8_application_tracking.sql` |
| `SHOW COLUMNS FROM scholarships LIKE 'active_key';` | `migrate_fp8_name_url_duplicates.sql` |
| `SHOW COLUMNS FROM users LIKE 'must_change_password';` | `migrate_v1_0_temporary_passwords.sql` |

A database from Iteration 2 or 3 (schema v1) needs `migrate_v1_to_v2.sql` first. Back up before running any migration.

---

## Deploying to production
Any PHP host with MySQL/MariaDB works (for example a cPanel shared host, or a small Linux server).

1. **Upload the code.** Make the **`public/` folder the web root** (document root) so `includes/`, `database/`, `tests/` and `storage/` cannot be opened from a browser. If your host only allows one public folder (for example `public_html`), put the contents of `public/` there and the other folders one level above it, keeping the same relative layout.
2. **Create the database** in the host's control panel with its own username and a strong password. Import `schema_v2.sql` and `seed_reference_data.sql`. Skip the sample scholarships; load the real data through the import page instead. If the host doesn't let you create databases from SQL, remove the `CREATE DATABASE` and `USE` lines at the top of each file and import into the database the host created.
3. **Configure.** Create `includes/config.php` on the server with the host's database name, user, password and port, and `'dev_mode' => false`.
4. **Create admin logins.** Run `php database/seed_admin.php` over SSH. Without SSH access, run it on your computer with `config.php` temporarily pointing at the production database (if the host allows remote connections), then point it back.
5. **Uploads.** Create `storage/` and make it writable by the web server only (typically `755` with the web server as owner, or `775` with a shared group). Never `777`.
6. **HTTPS.** Turn on the host's free SSL certificate and redirect HTTP to HTTPS; the site has login forms.
7. **PHP settings.** Set `date.timezone = America/Chicago`, `display_errors = Off`, and `upload_max_filesize` / `post_max_size` of at least 6M (the app accepts files up to 5 MB).
8. **Verify on a phone and a desktop:** home page, search, a detail page, register and log in as a student, log in as an admin, import one file, export the dataset.

---

## Automated tests
From the project folder, with `includes/config.php` in place and the database loaded:

```bash
php tests/test_import.php
php tests/test_validation_cases.php
php tests/test_iteration4_fixes.php
php tests/test_rbac.php
php tests/test_rbac_pages.php
php tests/test_scholarship_detail.php
php tests/test_search_logger.php
```

Each prints `PASS` lines and a summary. `test_import.php` and `test_validation_cases.php` write JSON reports to `tests/`; these are ignored by git.

`tests/test_data_quality.php` inserts temporary records (and rolls them back), so it refuses to run against the real database. To run it, create a copy named `scholarships_team_test` by importing `schema_v2.sql`, `seed_reference_data.sql` and `seed_sample_scholarships.sql` with `scholarships` changed to `scholarships_team_test` in their `CREATE DATABASE` / `USE` lines, temporarily set `'db_name' => 'scholarships_team_test'` in `config.php`, run the test, then set it back.

---

## Troubleshooting

| Problem | Cause | Fix |
|---|---|---|
| Can't log in as admin; no Admin menu | Admin accounts were never created | Run step 4 |
| "Seed failed; no changes saved" | The emails already exist, the password is under 12 characters, or the reference data wasn't loaded | Use new emails, a longer password, or re-import `seed_reference_data.sql` |
| `php` is not recognized | XAMPP's PHP isn't on your PATH | Use the full path shown in step 4 |
| "Could not store uploaded file" | The web server can't write to `storage/` | Do step 5 |
| "Something went wrong while saving" | A database error, usually an outdated schema | Check the log (below). If it says `Unknown column`, drop the database and repeat step 2 |
| Blank page or HTTP 500 on the parent dashboard or saved scholarships | Your database is missing an upgrade | See "Upgrading an existing database" |
| `#1558 Column count of mysql.proc is wrong` | XAMPP's internal MariaDB tables are outdated | Drop and re-import (step 2). To repair XAMPP: `sudo /Applications/XAMPP/xamppfiles/bin/mysql_upgrade -u root` |
| "Duplicate entry" when importing seed files | The seed files were run twice | Drop the database and repeat step 2 |
| "Database connection failed" | Wrong credentials or port in `config.php` | Check `db_user`, `db_pass` and `db_port` (XAMPP's MySQL port is in the control panel; some installs use 3307 or 3308) |
| `Access denied for user 'root'@'localhost'` (Linux, non-XAMPP) | MariaDB root uses socket login, not a password | Create a dedicated user: `CREATE USER 'scholar'@'localhost' IDENTIFIED BY '...'; GRANT ALL ON scholarships.* TO 'scholar'@'localhost';` and put it in `config.php` |
| Admin tables have no search box, or charts are missing | The CDN scripts couldn't load | Check your internet connection |
| Dates or "deadline passed" are off by a day | PHP has the wrong time zone | In `php.ini`, set `date.timezone=America/Chicago` and restart Apache |
| Accounts made on a teammate's computer don't work on yours | Each install has its own database | Expected. Share one database or use the deployed site |

**Seeing the real error message:**
- Mac XAMPP: `tail -5 /Applications/XAMPP/xamppfiles/logs/php_error_log`
- Windows XAMPP: open `C:\xampp\php\logs\php_error_log`
- Built-in server: errors print in the terminal running `php -S`
