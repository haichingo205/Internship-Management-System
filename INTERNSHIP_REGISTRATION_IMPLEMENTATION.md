# Internship Registration implementation

## Route
- `/?page=dang-ky-thuc-tap`
- Optional preselection: `/?page=dang-ky-thuc-tap&ma_dot=<MA_DOT>&ma_tin=<MA_TIN>`

## Files added
- `app/data/student_internship_registration.php`: repository for student profile, academic summary, CV status, available periods/jobs and transactional registration.
- `app/view/student/internship_registration.php`: six-step registration UI using the existing Master Layout.
- `public/assets/css/student-internship-registration.css`: page-specific responsive adjustments.
- `public/assets/js/student-internship-registration.js`: stepper, selection filtering, validation and confirmation dialog.

## Files changed
- `public/web.php`: maps `dang-ky-thuc-tap` to the new view.
- `public/index.php`: adds POST/GET handling, CSRF validation, server-side checks, flash/PRG and rendering.

## Database behavior
Reads from `SINH_VIEN`, `TAI_KHOAN`, `NGANH`, `SO_YEU_LY_LICH`, `KET_QUA_HOC_TAP`, `CV_SINH_VIEN` (if its existing migration has been applied), `DOT_THUC_TAP`, `NAM_HOC`, `TIN_TUYEN_DUNG`, `DOANH_NGHIEP`, `VI_TRI_THUC_TAP`, and `DANG_KY_THUC_TAP`.

Writes only to existing `DANG_KY_THUC_TAP` columns:
`MA_DANG_KY`, `MA_SV`, `MA_TIN`, `MA_DOT`, `MA_GV`, `NGAY_DANG_KY`, `TRANG_THAI`, `NGAY_DUYET`, `GHI_CHU`.
Initial values: `MA_GV = NULL`, `NGAY_DUYET = NULL`, `TRANG_THAI = 'CHO_DUYET'`; `NGAY_DANG_KY` uses `CURRENT_TIMESTAMP`.
Registration is wrapped in a transaction, locks the student's row and the selected period/job rows, checks availability and the existing unique key `UQ_DK_SV_TIN_DOT`.

## Existing schema limitations
- No separate columns/tables store preferred domain or internship mode. The form therefore stores only the optional note in `GHI_CHU`; it does not display unsupported fields as if persisted.
- There are no configured minimum GPA/credit requirements. Academic totals are informational only; no pass/fail conclusion is fabricated.
- `CV_SINH_VIEN` is provided by `database/migrations/001_create_cv_sinh_vien.sql`; when absent, the page falls back to `SO_YEU_LY_LICH.FILE_CV`.
- The `theo-doi-dang-ky` menu route is still a placeholder in the current source. After successful registration, the page shows the actual registration ID/status and links to implemented pages rather than a placeholder.

## Security
- Requires the existing authenticated student session.
- Student ID is taken only from `$_SESSION['auth_user']['ma_sv']`.
- CSRF token required for POST.
- Prepared statements and output escaping are used.
- The backend revalidates period status, job ownership/status/deadline, profile completeness and duplicate registration.
- No database schema migration was added or executed.

## Verification
PHP lint and JavaScript syntax check are run on this build. MySQL integration/browser testing require the user's XAMPP database and cannot be claimed from this environment unless executed against that database.
