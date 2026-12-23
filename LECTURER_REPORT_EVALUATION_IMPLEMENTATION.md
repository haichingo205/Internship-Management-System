# IMPLEMENTATION REPORT — Lecturer report & evaluation pages

## Pages and routes
- `gv-chi-tiet-bao-cao&id=MA_BC`: report detail, student/registration context, content and secure existing report-file endpoint.
- `gv-cham-diem&ma_bc=MA_BC`: select an individual report, create/update evaluation, score/comment/status.
- `gv-ket-qua-danh-gia`: current evaluation results, period/status/search filters and pagination.

## Data and security
- All report access joins `BAO_CAO_THUC_TAP` to `DANG_KY_THUC_TAP` and scopes `DK.MA_GV` to the authenticated session.
- Evaluation reads/writes additionally scope `DANH_GIA_THUC_TAP.MA_GV`.
- POST uses session CSRF token, PDO prepared statements, validation, transaction, and PRG.
- Evaluation ID is generated as `DG` plus 16 uppercase hexadecimal characters; 18 chars, within `VARCHAR(20)`.
- Latest evaluation for each report is selected by `NGAY_DANH_GIA`, `CREATED_AT`, and `MA_DG` descending. Historical rows are retained.
- `NHAP` is treated as draft and `DA_CONG_BO` as published, based on values in the supplied seed data and the schema default.
- Published evaluations are read-only; no edit path is enabled because no explicit post-publication revision workflow is defined.
- Report attachment links reuse the existing `gv-tai-tep&type=report&id=...` endpoint, which checks assignment and the existing storage path.

## Database constraints
- No schema, seed, verify, migration, table, column, or data changes.
- No rubric, weighted criteria, or final grade calculation added.
- The schema does not declare a unique constraint on `(MA_BC, MA_GV)`, so the repository selects the latest record and updates it; it does not delete historical rows. Concurrent first-time inserts may still race because the schema has no uniqueness constraint.

## Files created
- `app/data/teacher_report_evaluation.php`
- `app/view/teacher/report_detail.php`
- `app/view/teacher/report_grading.php`
- `app/view/teacher/evaluation_results.php`
- `public/assets/css/lecturer-report-evaluation.css`

## Files modified
- `public/index.php`
- `app/view/teacher/menu_teacher.php`
- `app/view/teacher/report_management.php`

## Verification
PHP syntax and ZIP integrity are checked after packaging. Database runtime integration is not claimed unless a MySQL/PDO connection is available in the execution environment.
