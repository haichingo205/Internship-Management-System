# ENTERPRISE STATISTICS IMPLEMENTATION

## Routes
- `?page=dn-thong-ke-tuyen-dung`
- `?page=dn-thong-ke-thuc-tap-sinh`

Both routes are restricted to authenticated `DOANH_NGHIEP` accounts and all repository queries scope data through the session `MA_DN`.

## Files created
- `app/data/enterprise_statistics.php`
- `app/view/enterprise/recruitment_statistics.php`
- `app/view/enterprise/intern_statistics.php`
- `ENTERPRISE_STATISTICS_IMPLEMENTATION.md`

## Files modified
- `public/index.php`
- `app/view/layout/master_enterprise.php`
- `public/assets/css/enterprise-recruitment.css`

No existing Master Layout structure was replaced. Two navigation links were added to the existing enterprise sidebar.

## Data sources and definitions
- Recruitment posts: `TIN_TUYEN_DUNG`, counted as rows owned by the current company.
- Applications: `DANG_KY_THUC_TAP` joined through `TIN_TUYEN_DUNG`.
- Accepted internship applications: statuses `DA_TIEP_NHAN`, `DANG_THUC_TAP`, `HOAN_THANH`.
- Interview schedule count: rows in `LICH_PHONG_VAN` scoped by `MA_DN`; a distinct student count is also shown in the funnel.
- Intern records: official internship registrations in the three accepted/active/completed statuses above.
- Unique interns: `COUNT(DISTINCT DK.MA_SV)`.
- Submitted reports: actual `BAO_CAO_THUC_TAP` rows joined through the owned internship registration.

## Important schema limitations
- `LICH_PHONG_VAN` has `MA_DN` and `MA_SV`, but no `MA_TIN`, `MA_DANG_KY`, or `MA_DOT`. Interview schedules therefore cannot be reliably attributed to an individual recruitment post or internship period. The interview KPI is company-scoped and can additionally use the explicit from/to date filters; it is not falsely allocated to each post.
- `VI_TRI_THUC_TAP` is a shared catalog and `TIN_TUYEN_DUNG` references one position. The shared position quota is not summed into a company target KPI because doing so across posts could double-count the same catalog position.
- The schema contains no per-student required-report catalog or required-report count. The dashboard therefore reports submitted report records only; it does not invent missing-report counts or a completion percentage.
- The recruitment funnel reports application records, distinct students with interview schedules, and accepted/active/completed application records. These are explicitly labeled with their counting units and are not presented as a strict record-level conversion chain.

## Charts and filters
- Charts are rendered as responsive data-driven horizontal bars using server-calculated values.
- Recruitment filters: school year, internship period, recruitment post, position, and posting date range.
- Intern filters: internship period, internship status, student code/name.
- Filters are validated against company-owned options and submitted to the server; KPIs, charts, and tables are recalculated together.

## Database protection
`database/schema.sql`, `database/seed.sql`, and `database/verify.sql` were not modified. No database write operation or migration was introduced.

## Verification
PHP CLI syntax checks were run for the project PHP files. A live MySQL/XAMPP and browser runtime test was not performed in this environment.
