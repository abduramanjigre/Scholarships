# Ubah: scholarship cleaning and validation

## Rules implemented

- Trim outer whitespace and replace non-breaking spaces with regular spaces.
- Convert full state names to two-letter codes.
- Use resident-state eligibility to classify one state as State/Local and two or
  more as National. Regional awards covering two states are National. Ambiguous
  residency needs review. Citizenship alone does not determine coverage.
- Normalize Yes/Y/True/1, No/N/False/0, and Unknown. Unclear choices warn.
- Parse money such as $1,000 and $1,500 - $2,000. Unknown money stays null.
- Parse complete dates, U.S. dates, and Excel serial dates. Missing optional
  deadlines warn. Impossible dates are errors. Do not invent an absent year.
- Expand grade lists and ranges such as 9-12. Reject invalid/reversed ranges.
- Require valid HTTP/HTTPS official URLs. Normalize host case and remove trailing
  slashes, fragments, and known tracking parameters. Preserve meaningful queries
  and path case.
- Detect URL duplicates within a file, across all files in a batch, and against
  existing records supplied by Hassan.

Status priority is Error, Duplicate, Warning, Ready. Only Ready and Warning rows
are importable. Every flagged row includes its reasons. Original source values
and cleaning changes remain available in the report.

## Test files based on real research

Place `test_validation_cases.php` and the real `Mohamed_Ubah.csv` in `tests`.
From the cloned project root, run:

```bash
/Applications/XAMPP/xamppfiles/bin/php tests/test_validation_cases.php
```

The script requires 20 research rows with no baseline Errors or Duplicates.
It creates a separate `tests/real_data_test_cases` folder containing:

| File | Rows | Deliberate cases |
| --- | --- | --- |
| Mohamed_Ubah_Cleaning.csv | 8 | Spaces/NBSP, $1,000, Ohio state name, missing URL, impossible date, simulated regional eligibility, grades, choices, within-file duplicate |
| Mohamed_Ubah_Duplicates.csv | 8 | Missing optional deadline, malformed URL, money range, reversed grade range, across-file duplicate |
| Mohamed_Ubah_Review.csv | 6 | Mock existing-record duplicate, unknown money, rolling deadline, unclear Yes/No choice |

These are copies of 20 real researched records with two added duplicate rows.
They are not 22 distinct scholarships or three new student contributions.
Every alteration is explained in the row's Notes. In particular, the Ohio/Indiana
eligibility example is simulated for testing and must not be cited as a real
award's eligibility. The master research CSV is checked by SHA-256 before and
after the test to confirm it is unchanged. No database connection is made.

Expected result: 72 checks pass, 22 test rows, 4 Error, 3 Duplicate, and 15
importable rows. The Ready/Warning split depends on the real source's optional
missing information. Those original warnings are retained. Test Error and
Duplicate rows are deliberate. A failed check exits with code 1.

The report is `tests/real_data_test_cases/validation_cases_report.json`.
`mock_live_records.json` contains the one simulated result of a database query.
The mock proves that supplied existing URLs are used; it does not verify the
actual MySQL query or database import.

## How teammates connect to the code

Load `src/import/scholarship_import.php`. For CSV, call
`ScholarshipImport\FileReader::csv($temporaryPath, $originalFileName)`.
For browser-parsed Excel, call
`ScholarshipImport\FileReader::fromRows($rowsIncludingHeaders, $fileName, $dateSystem)`.
Use the workbook's 1900 or 1904 date system. PHP does not parse XLSX directly.

Hassan supplies live rows with `scholarship_id` and `official_url`. Pass all
accepted files to one `(new ScholarshipImport\ScholarshipValidator($liveRows))
->validateFiles($files)` call so across-file duplicates are checked.
Report rows include `raw_data`, `cleaned_data`, `changes`, `status`, `issues`,
`importable`, and `duplicate_of`.

Abdurahman owns uploads, template download, and the validation page. Hassan owns
staging, lookup IDs, student attribution, 20-scholarship/category checks,
transactions, history, and rollback. Preserve warnings in staging/history and
revalidate against current live URLs immediately before committing. Review the
database normalized-URL collation so path case matches the normalizer.

The connected upload, staging, database commit, and rollback still need team
integration tests. Load the unaltered real scholarship files through that flow.
