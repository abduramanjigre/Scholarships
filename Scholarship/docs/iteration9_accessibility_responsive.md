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
| Saved Scholarships | Blocked | Blocked | Blocked | HTTP 500; retest after fix |
| Application Tracking and Deadlines | Blocked | Blocked | Blocked | HTTP 500; retest after fix |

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
| Other form labels | Not completed | Includes Log in and Search label checks |
| Semantic structure and chart descriptions | Not completed | Manual review needed |
| Other pages and states | Not completed | Continue keyboard and contrast checks |

Automated checks do not establish full WCAG compliance.

## Responsive fixes

- Stacked User Management entries on small screens so controls remain visible.
- Stacked Audit Log entries on phone and tablet widths to avoid sideways scrolling.