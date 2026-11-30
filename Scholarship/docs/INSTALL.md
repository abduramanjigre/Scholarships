# Install Guide

Set up Pathways to Scholarships on your own computer with XAMPP. It takes about 15 minutes.

## Requirements
- [XAMPP](https://www.apachefriends.org/) with PHP 8.x
- PHP extensions `pdo_mysql`, `mbstring`, `zip` and `simplexml` (all on by default in XAMPP)

---

## 1. Copy the project into XAMPP
Clone or download the repository into XAMPP's `htdocs` folder:

- **Mac:** `/Applications/XAMPP/xamppfiles/htdocs/Scholarships`
- **Windows:** `C:\xampp\htdocs\Scholarships`

Start **Apache** and **MySQL** in the XAMPP control panel.

## 2. Create the database
1. Open **http://localhost/phpmyadmin**.
2. Click the **phpMyAdmin logo** (top left) so no database is selected, then open the **Import** tab.
3. Import these files from the `database/` folder **one at a time, in this order**:
   1. `schema_v2.sql`: creates the `scholarships` database and all 21 tables
   2. `seed_reference_data.sql`: states, grades, categories, fields of study, national themes, roles and the development user
   3. `seed_sample_scholarships.sql`: 10 sample scholarships (optional, useful for testing)
4. Check that `scholarships` appears in the sidebar with **21 tables**.

> **Upgrading from an older version?** The easiest path is to drop the `scholarships` database (**Operations → Drop the database**) and import the three files above. Importing over an existing database leaves the old tables in place.

### Keeping an existing database instead
If you need to keep your data, run whichever upgrades your database is missing. In phpMyAdmin, select `scholarships`, open the **SQL** tab and run each check first:

| Check (SQL tab) | If it returns **no rows**, import |
|---|---|
| `SHOW TABLES LIKE 'profile_saved_scholarships';` | `migrate_parent_child_saved_scholarships.sql`, then `migrate_fp8_application_tracking.sql` |
| `SHOW COLUMNS FROM profile_saved_scholarships LIKE 'application_status';` | `migrate_fp8_application_tracking.sql` |
| `SHOW COLUMNS FROM scholarships LIKE 'active_key';` | `migrate_fp8_name_url_duplicates.sql` |

Without these, the parent dashboard, saved scholarships and the import commit step fail with a blank page or HTTP 500. A fresh install from `schema_v2.sql` already includes all three.

## 3. Configure
Copy `includes/config.example.php` to `includes/config.php`. The XAMPP defaults already match:

```php
'db_user' => 'root',
'db_pass' => '',
'dev_user_id' => 1,
```

`includes/config.php` is in `.gitignore`. **Never commit it.**

## 4. Allow uploads (Mac only)
On a Mac, XAMPP's web server runs as a separate system user and can't write to your project folder. Open **Terminal** and run (adjust the path to wherever `README.md` and `public/` live in your copy):

```bash
mkdir -p /Applications/XAMPP/xamppfiles/htdocs/Scholarship/storage
chmod -R 777 /Applications/XAMPP/xamppfiles/htdocs/Scholarship/storage
```

This is for local development only. Never use `777` on a real server.

## 5. Check it works
1. Open the `public/` folder in your browser, for example **http://localhost/Scholarship/public/**. You should see the home page.
2. Go to **Admin → Import Files** and upload `tests/Mohamed_Ubah.csv`.
3. Review the validation report and click **Commit**.
4. Go to **Admin → Manage Scholarships**. The imported scholarships should be listed.
5. Go to **Admin → Audit Log**. You should see `import` and `commit` entries.

---

## Troubleshooting

| Problem | Cause | Fix |
|---|---|---|
| "Could not store uploaded file" | The web server can't write to `storage/` | Run the `chmod` command in step 4 |
| "Something went wrong while saving" | A database error, usually an outdated schema | Check the log (below). If it says `Unknown column`, drop the database and repeat step 2 |
| `#1558 Column count of mysql.proc is wrong` | XAMPP's internal MariaDB tables are outdated | Use the drop-and-import method in step 2. To repair XAMPP: `sudo /Applications/XAMPP/xamppfiles/bin/mysql_upgrade -u root` |
| "Duplicate entry" when importing seed files | The seed files were run twice | Drop the database and repeat step 2 |
| Admin tables have no search box or paging | DataTables couldn't load from the CDN | Check your internet connection |
| Dates or "deadline passed" are off by a day | PHP is set to the wrong time zone | In `xamppfiles/etc/php.ini`, set `date.timezone=America/Chicago` and restart Apache |
| Database connection failed | Wrong credentials or port in `config.php` | Check `db_user`, `db_pass` and `db_port` (XAMPP's MySQL port is shown in the control panel) |
| Blank page or HTTP 500 on the parent dashboard or saved scholarships | Your database is missing an upgrade | Run the checks under "Keeping an existing database instead" in step 2 |
| Accounts made on a teammate's computer don't work on yours | Each XAMPP install has its own database | Expected locally. Use one shared database (point everyone's `config.php` at it) or the deployed site |

**Viewing the real error message (Mac):**
```bash
tail -5 /Applications/XAMPP/xamppfiles/logs/php_error_log
```
On Windows, open `C:\xampp\php\logs\php_error_log`.

---

## Automated checks (optional)
From the project root, with `includes/config.php` in place:

```bash
php tests/test_iteration4_fixes.php
php tests/test_import.php
php tests/test_validation_cases.php
```
