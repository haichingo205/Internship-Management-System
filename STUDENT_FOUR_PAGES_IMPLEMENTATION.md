# Student 4 Pages Implementation

## Routes
- `?page=cai-dat-tai-khoan`
- `?page=ket-qua-danh-gia`
- `?page=thong-bao`
- `?page=chi-tiet-don-ung-tuyen&id=...`

## Added files
- `app/data/student_account_settings.php`
- `app/data/student_results_evaluation.php`
- `app/data/student_notification_center.php`
- `app/view/student/account_settings.php`
- `app/view/student/results_evaluation.php`
- `app/view/student/notification_center.php`
- `app/view/student/application_detail_unavailable.php`
- `public/assets/css/student-account-settings.css`
- `public/assets/css/student-results-evaluation.css`
- `public/assets/css/student-notification-center.css`
- `public/assets/css/student-application-detail.css`
- `public/assets/js/student-account-settings.js`

## Modified files
- `public/web.php`: route mapping for three menu pages and the detail route; detail route activates the existing `don-ung-tuyen` sidebar item.
- `public/index.php`: password change, CSRF and PRG, POST-only logout.
- `app/view/partials/sidebar.php`: logout now submits POST with a session CSRF token.
- `app/data/student_dashboard.php`: notification preview/count includes student-specific notifications and general notices whose recipient columns are all NULL.

## Data and business rules
### Account settings
Account information is read by joining `TAI_KHOAN` and `SINH_VIEN`, constrained by both session `MA_TK` and `MA_SV`. Password change verifies the old hash with `password_verify()`, validates the new password, hashes with `password_hash()`, and updates only the session account. Notification/email preferences are disabled and explicitly marked unsupported because no preference table/columns exist.

Logout is POST-only and validates `logout_csrf`; GET no longer destroys the session.

### Results and evaluation
The query follows `DANG_KY_THUC_TAP -> TIN_TUYEN_DUNG -> DOANH_NGHIEP / DOT_THUC_TAP -> BAO_CAO_THUC_TAP -> DANH_GIA_THUC_TAP -> GIANG_VIEN`. It scopes by session `MA_SV`, filters evaluations to `DA_CONG_BO`, and chooses the newest published evaluation per report. The average shown is explicitly the average of published report scores, not an official overall internship score. No unsupported rubric, enterprise score, strengths/weaknesses, or event history is fabricated.

### Notification center
Only rows addressed to the current student or general rows with `MA_SV`, `MA_DN`, and `MA_GV` all NULL are visible. Search covers title and content; category options come from actual `LOAI_TB` values. Read/unread and delete controls are omitted because the schema has no read-state or deletion-history structure.

### Application detail
The route displays an unavailable state and activates the existing `don-ung-tuyen` sidebar item. It does not query `DANG_KY_THUC_TAP` as a substitute for direct enterprise applications.

## Database constraints
No schema, seed, verify SQL, migration, table, column, key, or database record was changed. No SQL script was run.

## Local test
Run with XAMPP using the existing database configuration/environment variables:
- `DB_HOST`
- `DB_PORT`
- `DB_NAME=quan_ly_thuc_tap`
- `DB_USERNAME`
- `DB_PASSWORD`

Open the routes listed above after signing in as a student. The actual database integration must be verified in the user's MySQL/XAMPP environment. The build environment used for static checks did not provide a MySQL PDO driver, so live SQL execution was not possible here.
