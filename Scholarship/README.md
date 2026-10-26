# Pathways to Scholarships

**Helping families find scholarships they actually qualify for.**

Scholarship information is scattered across dozens of aggregator sites, foundations, state agencies and local organizations, so families rarely know what exists, who is eligible or when applications are due. Pathways to Scholarships collects that information into one searchable, nationwide dataset that families can filter by **state, grade level (6–12) and field of study**.

The data comes from our partner Data Science class. Its students research scholarships for assigned states and national themes and submit them as spreadsheets. This application batch-imports those files, cleans and de-duplicates them, lets administrators review and correct every record, and exports the merged dataset back to the Data Science class for analysis.

> ICS 325 Web Application Development · Metropolitan State University · Fall 2026

---

## Features

### For families
- **Scholarship search** by state (including national scholarships), grade level and field of study
- Award amount, deadline, eligibility and requirements shown on every listing
- A link to the **official provider page** on every scholarship, so details can be confirmed at the source
- About, FAQ and Contact pages

### For administrators
- **Batch import** of `.csv` and `.xlsx` files from the Data Science class
  - Automatic cleaning: trims stray spaces, converts full state names to 2-letter codes, parses `$1,000`-style amounts, reads Excel dates, expands grade ranges such as "9–12"
  - Classifies each scholarship as national or state/local from its residency rules
  - **Duplicate detection** by official URL within a file, across files, and against the live data
  - A validation report marks every row as *Ready*, *Warning*, *Duplicate* or *Error*, with the reason
  - Rows are reviewed in a staging area before they go live, and a whole batch can be rolled back
- **Scholarship management:** a sortable, filterable list; create, edit, archive and restore; bulk actions; and "mark as verified"
- **Provider management:** edit, merge duplicate spellings, and get suggestions for likely duplicates
- **Audit log** of every import, edit, archive, verification and merge

### Planned
Student and parent accounts, personalized matches, saved scholarships with deadline tracking, data-quality dashboards, charts, and CSV export back to the Data Science class.

---

## Project status

| Iteration | Focus | Status |
|---|---|---|
| 1 | Requirements, wireframes, ERD | Complete |
| 2 | Database and site skeleton | Complete |
| 3 | Batch import pipeline | Complete |
| 4 | Admin scholarship management | Complete |
| 5 | Scholarship search | Next |
| 6 | Data quality, export, dashboards | Planned |
| 7 | Login and role-based access | Planned |
| 8 | Student and parent features | Planned |
| 9 | Security, accessibility, polish | Planned |
| 10 | Final data load and deployment | Planned |

> **Development mode:** login and role checks arrive in Iteration 7. Until then, admin pages are open and the app should only run locally.

---

## Tech stack

| Layer | Technology |
|---|---|
| Front end | HTML5, CSS3, Bootstrap 5, jQuery, DataTables |
| Back end | PHP 8 (no framework) |
| Database | MySQL 8 / MariaDB, accessed through PDO prepared statements |
| Local development | XAMPP |

Security practices used throughout: prepared statements for every query, escaped output, CSRF tokens on every form, upload type and size checks, and credentials kept out of the repository.

---

## Getting started

Setup takes about 15 minutes with XAMPP. See **[docs/INSTALL.md](docs/INSTALL.md)** for step-by-step instructions and troubleshooting.

---

## Repository layout

```
public/      Pages served to the browser
includes/    Shared PHP: database connection, security helpers, layout, import pipeline
src/         Import cleaning and validation library
database/    Schema and seed scripts
tests/       Automated checks and sample data files
docs/        Install guide, ERD, wireframes, user stories, change log
```

---

## Team

| Name | GitHub |
|---|---|
| Abdurahman Jigre | [@abduramanjigre](https://github.com/abduramanjigre) |
| Hassan Hussein | [@Hassanh22](https://github.com/Hassanh22) |
| Ubah Mohamed | [@Um-sys](https://github.com/Um-sys) |

## Documentation
- [Install guide](docs/INSTALL.md)
- [Iteration 4 change log](docs/iteration4_changes.md)
- [Field inventory](docs/field_inventory.md) · [Cleaning rules](docs/ubah_cleaning_rules.md)
- [ERD](docs/erd.png) · [Wireframes](docs/fp1_wireframes.pdf)
