# ENTERPRISE NOTIFICATION CENTER & ACCOUNT SETTINGS

## Routes
- `?page=dn-thong-bao`
- `?page=dn-cai-dat-tai-khoan`

## Files created
- `app/data/enterprise_account.php`
- `app/view/enterprise/notifications.php`
- `app/view/enterprise/account_settings.php`

## Files modified
- `public/index.php`
- `app/view/layout/master_enterprise.php`
- `public/assets/css/enterprise-recruitment.css`

## Verified database structure
- `TAI_KHOAN`: `MA_TK`, `TEN_DANG_NHAP`, `MAT_KHAU`, `VAI_TRO`, `TRANG_THAI`.
- `DOANH_NGHIEP`: linked to `TAI_KHOAN` by `MA_TK`; has `MA_DN`, `TEN_DN`, `EMAIL`.
- `THONG_BAO`: recipient `MA_DN`, `TIEU_DE`, `NOI_DUNG`, `NGAY_GUI`, `LOAI_TB`, `CREATED_AT`.
- No read/unread flag or read timestamp exists in `THONG_BAO`. Therefore the implementation deliberately does not fake read state, unread counts, mark-one-read, or mark-all-read. It supports listing, filtering by actual `LOAI_TB`, sorting and pagination.
- The supplied schema does not define a related-object foreign key on `THONG_BAO`; no fabricated detail links are generated.

## Password handling
- Uses existing login-compatible `password_verify()` and `password_hash(..., PASSWORD_DEFAULT)`.
- Account is resolved from authenticated `MA_TK` and company `MA_DN`, not browser-submitted identifiers.
- CSRF validation and POST/Redirect/GET are used.
- Minimum length is 8 characters; current password must verify; confirmation must match.

## Database protection
- No SQL schema/data files changed.
- No table/column/constraint changes.
- No SQL migration or seed execution.

## Testing
PHP syntax lint performed on project PHP files. MySQL/XAMPP/browser integration was not available for live verification.
