# Lecturer Internship Modules Implementation

## Implemented
- `gv-xac-nhan-noi-thuc-tap`: registration list scoped to current lecturer, filters by search/period/registration status, pagination, and links to company/registration details.
- `gv-thong-tin-doanh-nghiep&id=...`: company profile and registrations associated with that company, restricted through registrations assigned to the current lecturer.
- `gv-quan-ly-bao-cao`: report list, database-derived KPIs, period/status/evaluation filters, pagination, evaluation details, and secure report-file link using the existing `gv-tai-tep` endpoint.

## Database mapping and business limits
- Company profile fields come from `DOANH_NGHIEP` as defined in `database/schema.sql`.
- Company/student associations are followed through `DANG_KY_THUC_TAP -> TIN_TUYEN_DUNG -> DOANH_NGHIEP`.
- `DANG_KY_THUC_TAP` has no distinct company-confirmation flag or receipt-file field/table. Therefore the confirmation page is read-only; `DA_TIEP_NHAN` is shown only as the registration status and is not treated as lecturer confirmation.
- Report evaluation is joined only for the current lecturer. The latest matching evaluation row is displayed. Pending/evaluated counts count reports, not students.
- “Chưa có báo cáo” counts assigned registrations in `DA_TIEP_NHAN`, `DANG_THUC_TAP`, or `HOAN_THANH` that have no report. It does not imply overdue status.
- No grading workflow was added; this page displays existing evaluation records only.

## Security
- Lecturer ID is read from authenticated session in the existing teacher controller.
- Every company/report query is scoped by `DANG_KY_THUC_TAP.MA_GV`.
- Company detail validates the identifier and verifies an assigned registration exists before reading company data.
- Report files use the existing protected `gv-tai-tep&type=report` endpoint, which verifies assignment and storage path.

## Database safety
- No schema, seed, verify, or migration SQL was changed or executed.
- No database rows were modified by this implementation.
