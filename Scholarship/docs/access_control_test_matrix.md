# Iteration 7 — Access-Control Test Matrix

## Part 2: RBAC and Access Control

Expected permissions for protected administrative pages.

A = Allowed
403 = Forbidden for an authenticated user without permission
R = Redirect to login when not authenticated

| Page / Feature | Visitor | Student | Parent | Administrator | Super-admin | Logged out |
|---|---|---|---|---|---|---|
| Admin Dashboard | 403 | 403 | 403 | A | A | R |
| Manage Scholarships | 403 | 403 | 403 | A | A | R |
| Add/Edit Scholarships | 403 | 403 | 403 | A | A | R |
| Manage Providers | 403 | 403 | 403 | A | A | R |
| Import Files | 403 | 403 | 403 | A | A | R |
| Import Validation | 403 | 403 | 403 | A | A | R |
| Import History | 403 | 403 | 403 | A | A | R |
| Data Quality | 403 | 403 | 403 | A | A | R |
| Coverage Reports | 403 | 403 | 403 | A | A | R |
| Audit Log | 403 | 403 | 403 | 403 | A | R |
| Download Import Template | 403 | 403 | 403 | A | A | R |
| Export Scholarships | 403 | 403 | 403 | A | A | R |

## Direct URL Tests

For every protected page:
- Test access while logged out.
- Test access as Visitor.
- Test access as Student.
- Test access as Parent.
- Test access as Administrator.
- Test access as Super-admin.

## Direct POST Tests

For every administrative action:
- Submit a request while logged out.
- Submit a request as Visitor.
- Submit a request as Student.
- Submit a request as Parent.
- Submit a request as Administrator.
- Submit a request as Super-admin.

Unauthorized requests must not change database records.

## Test Results

Status: Not yet tested.

Record the actual result and pass/fail status after authentication and RBAC integration.

## Notes

- Administrator and Super-admin are the currently specified permitted roles on the 12 protected pages.
- Logged-out users should be redirected to the login page.
- Authenticated users without permission should receive HTTP 403.
- Direct POST requests must receive the same access restrictions as normal page requests.

## Administrative POST Action Tests

These actions must enforce the same Administrator / Super-admin restrictions as their pages, including direct POST requests.

| POST Page / Action | Visitor | Student | Parent | Administrator | Super-admin | Logged out |
|---|---|---|---|---|---|---|
| Import file submission (`import.php`) | 403 | 403 | 403 | A | A | R |
| Import history actions (`import_history.php`) | 403 | 403 | 403 | A | A | R |
| Scholarship create/edit (`scholarship_edit.php`) | 403 | 403 | 403 | A | A | R |
| Scholarship management (`admin_scholarships.php`) | 403 | 403 | 403 | A | A | R |
| Provider management (`admin_providers.php`) | 403 | 403 | 403 | A | A | R |

For every unauthorized POST test, verify that no database records were created, updated, deleted, or otherwise changed.

## Role-Based Navigation Tests

| Navigation Item | Visitor | Student | Parent | Administrator | Super-admin |
|---|---|---|---|---|---|
| Public navigation | A | A | A | A | A |
| Admin dropdown | Hidden | Hidden | Hidden | Visible | Visible |
| Admin dashboard link | Hidden | Hidden | Hidden | Visible | Visible |
| Import links | Hidden | Hidden | Hidden | Visible | Visible |
| Data quality link | Hidden | Hidden | Hidden | Visible | Visible |

The navigation menu is a user-interface restriction only.
Every protected page must still enforce server-side role checks.
Status: Not yet tested. Verify after authentication integration.

## Static POST Authorization Order Review

The five administrative POST pages were reviewed to confirm that
`require_role(['Administrator', 'Super-admin'])` appears before POST handling.

| Page | Authorization check before POST | Static review |
|---|---|---|
| import.php | Yes (line 3, POST line 8) | PASS |
| import_history.php | Yes (line 3, POST line 8) | PASS |
| scholarship_edit.php | Yes (line 7, POST line 24) | PASS |
| admin_scholarships.php | Yes (line 7, POST line 13) | PASS |
| admin_providers.php | Yes (line 7, POST line 32) | PASS |

**Static review result: 5/5 passed.**

Note: This verifies source-code ordering only. Runtime authorization,
direct unauthorized POST requests, and database-change prevention
still need to be tested after real authentication and RBAC integration.
