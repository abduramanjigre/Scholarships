# Iteration 9: Accessibility and Responsive Results

Tester: Ubah Mohamed

## Responsive testing

Required viewport widths: 375 px, 768 px, and 1280 px.

| Page or area | 375 px | 768 px | 1280 px | Notes |
|---|---|---|---|---|
| Home | Pass | Pass | Pass | Navigation tested |
| Search Scholarships | Pass | Pass | Pass | |
| Scholarships | Pass | Pass | Pass | |
| Scholarship Facts | Pass | Pass | Pass | |
| About | Pass | Pass | Pass | |
| FAQ | Pass | Pass | Pass | |
| Contact | Pass | Pass | Pass | |
| Log in | Pass | Pass | Pass | |
| Register | Pass | Pass | Pass | |
| Student Profile and Edit | Pass | Pass | Pass | |
| My Matches | Pass | Pass | Pass | |
| My Profile and Change Password | Pass | Pass | Pass | |
| Parent Dashboard, Add Child, Edit Child | Pass | Pass | Pass | |
| Admin dashboard and management pages | Pass | Pass | Pass | |
| User Management | Pass | Pass | Pass | Controls stacked on small screens; retested |
| Audit Log | Pass | Pass | Pass | Entries stacked on smaller screens; retested |
| Super-admin Dashboard | Pass | Pass | Pass | |
| Reference Data | Pass | Pass | Pass | |
| Saved Scholarships | Pass | Pass | Pass | HTTP 500; retested after database migration |
| Application Tracking and Deadlines | Pass | Pass | Pass | HTTP 500; retestest after databse migration|

## Accessibility checks

| Check | Result | Notes |
|---|---|---|
| Home page keyboard focus | Pass | Focus visible; tested navigation link opened with Enter |
| Mobile navigation keyboard access | Pass | Menu opened and links could be reached |
| Desktop navigation keyboard access | Pass | |
| Register form labels | Pass | Clicking labels focused the corresponding fields |
| Logo alt text | Pass | Decorative logo has empty alt text; site name appears beside it |
| Home and Search contrast | No issues reported | Firefox automated contrast check |
| Scholarships results count contrast | Fixed and retested | Previously 4.25:1; no longer flagged |
| Scholarship Facts contrast | Fixed and retested | Three muted text items were flagged |
| Admin Dashboard contrast | No issues reported | Retested after shared dashboard change |
| Log in and Register contrast | No issues reported | Firefox automated contrast check |
| Log in  form labels and keyboard | pass | Labels focus the correct fields; keyboard navigation tested|
| Semantic structure and chart descriptions | Not completed | Manual review needed |
| Search scholarships labels and keyboard|Pass|Labels and keybaord controls tested |
| Scholarships Facts chart counts | Pass lists opened with the keyboard and showed labels and values |
| Admin Dashboaards chart counts | Pass | Count lists tested in the admin view |

Automated checks do not establish full WCAG compliance.

## Responsive fixes

- Stacked User Management entries on small screens so controls remain visible.
- Stacked Audit Log entries on phone and tablet widths to avoid sideways scrolling.
- The saved scholarships HTTP 500 error was resolved by applying 'databse/migrate_fp8_application_tracking.sql'
- to the test database
- Parent Dashboard, Add Child, and Edit Child: added shared site navigation
- and styling. Retested at 375 px, 768 px, and 1280 px.
- Parent pages: keyboard navigation retested after the layout changes.

## Additional accessibility checks and fixes

- Tested applicable admin pages for keyboard access, visible focus, and form labels.
- Ran Firefox's automated contrast check on admin and Super-admin pages.
- Improved and retested contrast on Manage Scholarships, Coverage Report,
- Add Scholarship, Provider Management, Import Files, Data Quality, and Audit Log.
- Checked that the Export all CSV and Cancel controls retain visible keyboard focus.

- Firefox's automated checks do not verify every accessibility requirement.