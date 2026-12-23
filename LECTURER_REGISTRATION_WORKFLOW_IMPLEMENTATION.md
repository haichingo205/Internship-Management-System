# Lecturer internship workflow implementation

Implemented three lecturer pages on the existing PHP/PDO project:

- `?page=gv-nhat-ky-thuc-tap`
- `?page=gv-danh-sach-dang-ky`
- `?page=gv-chi-tiet-dang-ky&id=...`

## Files

Created:
- `app/data/teacher_registration_workflow.php`
- `app/view/teacher/internship_diaries.php`
- `app/view/teacher/registrations.php`
- `app/view/teacher/registration_detail.php`
- `public/assets/css/lecturer-registration-workflow.css`
- `public/assets/js/lecturer-registration-detail.js`

Updated:
- `public/index.php` (existing teacher route dispatcher)
- `app/view/teacher/menu_teacher.php` (enable new pages)

## Data and security

All queries use PDO prepared statements. Diary rows are only shown where the student has at least one `DANG_KY_THUC_TAP` assigned to the current session lecturer. Registration list, detail and updates constrain `DANG_KY_THUC_TAP.MA_GV` to the session `ma_gv`. Approval is POST-only, CSRF-protected, and updates only rows still in `CHO_DUYET`; the conditional UPDATE also checks lecturer assignment. Redirect-after-POST and session flash messages are used.

KPIs count registration rows by status, not distinct students. Filters and pagination operate on the lecturer's assigned registration rows.

## Schema limitations honored

`NHAT_KY_THUC_TAP` relates to `SINH_VIEN` only; it has no `MA_GV`, `MA_DANG_KY`, or `MA_DOT`. The page therefore scopes diaries through an EXISTS check against assigned registrations and explicitly avoids claiming that a diary belongs to a particular internship period. The schema has no registration status history table; the detail page shows only registration date, stored approval date, current status, and current note. The displayed employer is identified as the employer associated with the recruitment post, not a confirmed placement.

## Database changes

No schema, seed, or verification SQL was edited. No SQL initialization, migration, or destructive statement was run. Approval/rejection are the only database mutations added; they update `TRANG_THAI`, `NGAY_DUYET`, and `GHI_CHU` for eligible assigned registrations.

## Verification

PHP syntax checks and JavaScript syntax check were run. A live MySQL integration test and browser interaction test were not performed in this environment; do not treat these as confirmed. Verify using the project's configured MySQL database and lecturer accounts before deployment.
