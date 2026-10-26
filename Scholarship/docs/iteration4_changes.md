# Iteration 4: change log

Use this for the iteration report. Every item lists the requirement it serves.

## Blockers fixed
| Fix | Req | Files |
|---|---|---|
| Schema failed at `row_number` (a reserved word), so `import_staging_rows`, `contact_messages`, `search_log` and `audit_log` were never created. The column is renamed to `source_row`. | §6.2, NFR-08 | `database/schema_v2.sql`, `migrate_v1_to_v2.sql` |
| `admin_providers.php` required a file that doesn't exist (`fp4_admin_helpers.php`), which caused HTTP 500 | FR-ADM-04 | `public/admin_providers.php` |
| `import_batches.uploaded_by_user_id` was NOT NULL while `dev_user_id` defaulted to null, so every import failed. The column is now nullable, and the example config sets `dev_user_id => 1`. | Plan rule 3 | schema, `includes/config.example.php` |
| `.gitignore` was a FuelPHP template and didn't ignore `includes/config.php` | NFR-02 | `.gitignore` |

## Import pipeline (Iteration 3 carry-over)
| Fix | Req |
|---|---|
| Categories and fields of study are now linked at commit. Before, 0 links were created, so imported scholarships were invisible to field searches. Text is mapped by `TermMapper` (`"Any"` → General/Undecided, `"; "` splitting, `(...)` notes dropped). Unrecognized terms appear as **Warnings** in the report. | FR-IMP-04, FR-SRCH-01 |
| Real Excel date cells in .xlsx files were rejected as Errors. Numeric cells now stay numeric, so date serials parse. | FR-IMP-02/04 |
| Two staged batches with the same URL: the second commit used to fail with a raw SQL error. The URL is now re-checked at commit; such rows become Duplicate and are skipped. | FR-IMP-06/08 |
| The contributing student is parsed from `LastName_FirstName` and stored on the batch and on each scholarship. Batches store per-status counts (Ready/Warning/Duplicate/Error). | FR-IMP-09 |
| A national theme can be chosen per batch at commit. It is applied to that batch's National rows. | §6.1 system fields |
| Duplicates are checked against **active** records only. URL uniqueness now uses a generated `active_url` column, so an archived record no longer blocks re-adding its URL. | §6.1 |
| Uploaded files are deleted after parsing. Before, they piled up in `storage/imports`. | NFR-02 |
| Raw SQL errors no longer reach the browser (`user_error_message()`). | NFR-02, NFR-05 |
| Validation page: 4 badge colours, count cards (click to filter rows), and commit/discard buttons only on Staged batches. | FR-IMP-07 |
| Rollback refuses when records were edited after import, unless "Delete edited records too" is ticked. | FR-IMP-10 |
| Staged batches can be discarded. | FR-IMP-08 |
| Commit reuses an existing provider with the same name instead of creating a near-duplicate. | FR-ADM-04 |

## New in Iteration 4
| Feature | Req | File |
|---|---|---|
| Admin scholarship list: DataTables sort/search; filters by state, contributing student, import batch, national theme, status, provider and "needs attention" (stale verification, deadline passed, no field of study); bulk verify / archive / restore / set theme; select-all across pages | FR-ADM-05 | `admin_scholarships.php` |
| Create / view / edit with every §6.1 field and the many-to-many grades, categories and fields. Server validation (`validate_scholarship()`) with matching jQuery validation and per-field messages. `national_vs_local` is derived from the state and `middle_high_both` from the grades. | FR-ADM-01/02 | `scholarship_edit.php`, `includes/scholarship_form.php` |
| Archive / restore (soft delete), with confirmation | FR-ADM-01, NFR-05 | same |
| Mark verified: sets `verification_date` and the new `verified_by_user_id`; shown as "verified on X by Y" | FR-ADM-03 | same |
| Providers: create, edit name/type, delete unused, merge, and a likely-duplicates finder (acronyms, suffixes, shared first words, near spellings) | FR-ADM-04 | `admin_providers.php` |
| Audit log entries for import, commit, discard, rollback, create, edit (stored as a JSON diff of changed fields), archive, restore, verify, set theme, and provider create/edit/delete/merge | FR-SA-05 | `includes/admin_helpers.php` → `admin_log()` |
| Audit log viewer with filters (action, table, record, user, date) and paging | FR-SA-05 | `admin_audit_log.php` |

## Code quality / maintainability (NFR-06)
- `includes/app.php` is one bootstrap per page. Config is read in one place (`app_config()`), not three.
- Iteration-numbered names (`fp3_`, `fp4_`) were replaced with descriptive ones (`upload_import_files`, `admin_log`, `save_relations`).
- Pages were reformatted for readability. `import_history.php` was a single minified line.
- Navigation has an Admin dropdown and active-page highlighting. The duplicate inline nav CSS was removed.
- jQuery and Bootstrap JS load once in `footer.php`. Pages add scripts through `$pageScript`.
- `site.js` handles `data-confirm` confirmations for all destructive actions.
- Session cookies are `HttpOnly` and `SameSite=Lax`.
- `.htaccess` files block `includes/`, `database/`, `tests/`, `storage/` and `src/` when the repo folder is the web root.
- The README has a full install guide.

## Small extra (Iteration 5 prep)
- `scholarships.php`: a field-of-study search now also returns scholarships marked General/Undecided ("any field").

## Still to do (not part of this change set)
- **Data cleanup with the new tools:** merge provider spellings, fix the rows flagged "no field", archive closed scholarships. Record before/after counts in the iteration report.
- **User stories:** the super-admin stories describe importing, which is an admin task. Rewrite them around user management, role changes, protecting the last super-admin, and the audit log. The parent stories should cover managing several children (FR-USER-02).
- **URL normalization** treats `http://` vs `https://` and `www.` vs no `www.` as different URLs. Changing this would change existing `normalized_url` values, so it is a team decision.
- **Iteration 5 search gaps:** "National" option, default sort by deadline, hide expired, keyword search in notes, AJAX + pagination, detail page with verification date.
