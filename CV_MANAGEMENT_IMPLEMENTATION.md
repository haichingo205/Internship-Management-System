# CV Management – Implementation Review and Hardening

## Current implementation
The supplied PHP project already contains the CV management module:
- `app/data/student_cv.php`
- `app/view/student/cv_management.php`
- `public/assets/css/student-cv.css`
- `public/assets/js/student-cv.js`
- `database/migrations/001_create_cv_sinh_vien.sql`
- Route `quan-ly-cv` in `public/web.php`
- Upload/default/delete/preview/download handling in `public/index.php`

The module was retained and hardened instead of being recreated.

## Changes made in this pass
1. `app/data/student_cv.php`
   - Upload size is measured from the actual PHP temporary upload file after `is_uploaded_file()`, rather than trusting the client-provided `$_FILES['size']`.
   - CV deletion now temporarily renames an existing file to a private quarantine filename before the database transaction commits. If the database operation fails, it attempts to restore the file. After commit, the quarantined file is removed. A missing old file does not block deletion of its database record.
2. `public/index.php`
   - Preview/download actions are explicitly GET-only.
   - CV IDs are validated against the generated `CV` + 16 uppercase hexadecimal characters format before lookup.
   - CSRF, action, and CV ID inputs are type-checked to avoid array-to-string warnings and malformed requests.

## Database and legacy CV handling
- Existing migration `database/migrations/001_create_cv_sinh_vien.sql` creates `CV_SINH_VIEN` with a foreign key to `SINH_VIEN`, an index for student/date, and a unique generated-column index enforcing at most one default CV per student.
- The migration is not executed automatically. Run it manually only after taking a database backup.
- `SO_YEU_LY_LICH.FILE_CV` remains untouched. The seed contains legacy references such as `/uploads/cv/CV_SV001_sv001.pdf`, but no corresponding PDF files are present in the supplied project archive. Therefore these legacy paths are not imported or presented as downloadable CVs. No fake files or records are created.
- No schema.sql, seed.sql, verify.sql, existing database data, Master Layout, Sidebar, or Topbar was changed.

## Routes and storage
- Route: `?page=quan-ly-cv`
- New uploaded files are stored outside `public/` at `storage/cv/{MA_SV}/` with random server-generated names.
- Preview/download are streamed through the authenticated front controller and ownership is checked using the session student code.
- Upload limit: PDF only, maximum 10 MB per file, maximum 5 CVs per student.
- First uploaded CV becomes default when no default exists. Deleting the default promotes the newest remaining CV.

## Verification performed
- PHP lint: all 51 PHP files passed.
- JavaScript syntax: all 13 JS files passed `node --check`.
- ZIP integrity: checked after packaging.
- Live MySQL/PDO integration, actual upload through a browser, and PDF preview/download were not executed in this environment. The migration must be applied in the user's MySQL database before the page can read/write `CV_SINH_VIEN`.

## Design reference note
The supplied design ZIP in this turn contains lecturer-side pages (lecturer layout/dashboard/profile, assigned students, student detail, progress monitoring, and student diary). It does not contain the named CV design HTML. The existing CV view in the supplied project was therefore retained as the design baseline; no unrelated lecturer design was applied.
