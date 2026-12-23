# Báo cáo triển khai phân hệ Giảng viên

## Phạm vi
Đã triển khai trên source PHP hiện tại, không tạo project mới:
- Master Lecturer Layout độc lập, sidebar/topbar/breadcrumb, menu active, notification popover, profile popover, logout POST + CSRF, responsive drawer.
- Dashboard giảng viên với bộ lọc năm học/đợt thực tập, 5 KPI, bảng hồ sơ được phân công, tình trạng báo cáo, thời hạn đợt thực tập, thông báo.
- Hồ sơ giảng viên: truy vấn hồ sơ theo MA_TK + MA_GV; chỉnh sửa Họ tên, Học vị, SĐT, Email; validate phía server, kiểm tra email trùng, CSRF, prepared statements, PRG, đồng bộ tên hiển thị qua session.

## Menu
Sidebar hiển thị đầy đủ nhóm chức năng theo yêu cầu Stitch:
- Tổng quan
- Quản lý sinh viên
- Quản lý đăng ký
- Báo cáo và đánh giá
- Thống kê
- Hệ thống

Chỉ Dashboard và Hồ sơ giảng viên được kích hoạt vì đây là hai route được triển khai trong phạm vi task. Các mục còn lại hiển thị “Chưa triển khai”, không dẫn đến URL giả. Truy cập route tương ứng trả HTTP 501 thay vì trang lỗi hoặc dữ liệu giả.

## File tạo mới
- `app/view/layout/master_lecturer.php`
- `app/data/teacher_profile.php`
- `app/view/teacher/profile.php`
- `public/assets/css/lecturer-layout.css`
- `public/assets/css/lecturer-dashboard.css`
- `public/assets/css/lecturer-profile.css`
- `public/assets/js/lecturer-layout.js`

## File chỉnh sửa
- `app/helpers.php` — thêm render riêng cho Lecturer Layout.
- `app/data/teacher_dashboard.php` — truy vấn KPI, bộ lọc, hồ sơ, báo cáo, thông báo, thời hạn theo MA_GV đăng nhập.
- `app/view/teacher/dashboard.php` — dashboard.
- `app/view/teacher/menu_teacher.php` — đầy đủ nhóm menu, trạng thái enabled.
- `public/index.php` — phân quyền route, dashboard, profile POST/GET, CSRF và PRG.

## Database
Chỉ sử dụng bảng hiện có:
`TAI_KHOAN`, `GIANG_VIEN`, `NGANH`, `NAM_HOC`, `DOT_THUC_TAP`, `DANG_KY_THUC_TAP`, `SINH_VIEN`, `TIN_TUYEN_DUNG`, `DOANH_NGHIEP`, `VI_TRI_THUC_TAP`, `BAO_CAO_THUC_TAP`, `DANH_GIA_THUC_TAP`, `THONG_BAO`.

Không sửa `schema.sql`, `seed.sql`, `verify.sql`; không chạy SQL, không tạo bảng/cột, không xóa hoặc thay đổi dữ liệu mẫu.

## Route
- Dashboard: `?page=dashboard`
- Hồ sơ giảng viên: `?page=gv-ho-so`
- Chỉnh sửa hồ sơ: `?page=gv-ho-so&edit=1`

## Kiểm thử
- PHP syntax lint: tất cả file PHP trong `app/` và `public/` đạt.
- JavaScript syntax: tất cả file JS đạt `node --check`.
- ZIP integrity: đạt.
- Không thể kiểm thử tích hợp MySQL hoặc chạy browser trong môi trường này vì PHP runtime không có PDO driver nào (`PDO::getAvailableDrivers()` trả về rỗng). Vì vậy cần kiểm thử trên máy XAMPP có `pdo_mysql` bật và DB cấu hình sẵn. Không tuyên bố đã kiểm thử DB thật.

## Cách chạy
1. Giải nén và thay source project theo hướng dẫn sao lưu của bạn.
2. Giữ nguyên database hiện tại, không import lại schema/seed.
3. Kiểm tra `.env`/biến môi trường DB_HOST, DB_PORT, DB_NAME, DB_USERNAME, DB_PASSWORD.
4. Bật extension `pdo_mysql` trong PHP/XAMPP.
5. Mở `http://localhost/TieuLuan/public/`.
6. Đăng nhập bằng tài khoản Giảng viên hiện có; Dashboard là trang mặc định.


---

## Bổ sung rà soát 5 trang Giảng viên (11/12/2026)

### Kết quả đối chiếu source hiện tại
Năm trang trong yêu cầu đã có sẵn trong source baseline và đã được tích hợp qua `render_lecturer_page()`/Master Lecturer Layout hiện hữu. Không tạo project mới, không tạo layout giảng viên thứ hai và không viết lại các trang đã hoàn thành.

| Trang | Route | Data layer | View |
|---|---|---|---|
| Thống kê thực tập | `?page=gv-thong-ke-thuc-tap` | `app/data/teacher_statistics.php` | `app/view/teacher/internship_statistics.php` |
| Thống kê báo cáo | `?page=gv-thong-ke-bao-cao` | `app/data/teacher_statistics.php` | `app/view/teacher/report_statistics.php` |
| Thống kê đánh giá | `?page=gv-thong-ke-danh-gia` | `app/data/teacher_statistics.php` | `app/view/teacher/evaluation_statistics.php` |
| Trung tâm thông báo | `?page=gv-thong-bao` | `app/data/teacher_notifications.php` | `app/view/teacher/notifications.php` |
| Cài đặt tài khoản | `?page=gv-cai-dat-tai-khoan` | `app/data/teacher_account_settings.php` | `app/view/teacher/account_settings.php` |

### Nghiệp vụ và giới hạn theo schema
- Ba trang thống kê sử dụng repository thống kê hiện có; phạm vi đăng ký/đánh giá được giới hạn bằng `MA_GV` lấy từ session. Các bộ lọc năm học, đợt thực tập và ngành được lấy từ dữ liệu liên quan tới giảng viên.
- Trang thống kê thực tập dùng số lượng sinh viên DISTINCT khi hiển thị số sinh viên, và số đăng ký khi hiển thị số đăng ký; không tính phần trăm tiến độ từ nhật ký/báo cáo.
- Trang thống kê báo cáo dùng `MA_BC`, `NGAY_NOP`, trạng thái báo cáo và quan hệ đánh giá; số đăng ký chưa có báo cáo được ghi rõ là số đăng ký, không gộp với số báo cáo.
- Trang thống kê đánh giá dùng `DANH_GIA_THUC_TAP`, liên kết báo cáo và đăng ký thuộc giảng viên hiện tại. Trạng thái đang dùng trong code là `DA_CONG_BO` và `NHAP`; điểm trung bình/phân bố chính thức chỉ lấy bản ghi `DA_CONG_BO`.
- Trang thông báo đọc `THONG_BAO` theo `MA_GV` của session, đồng thời hiển thị thông báo hệ thống không gắn người nhận (`MA_GV`, `MA_SV`, `MA_DN` đều NULL). Schema không có cột/bảng trạng thái đã đọc nên không cung cấp bộ lọc đọc/chưa đọc hoặc thao tác đánh dấu đã đọc.
- Trang cài đặt truy vấn tài khoản bằng cặp `MA_TK` + `MA_GV` của session. Đổi mật khẩu xác minh mật khẩu hiện tại bằng `password_verify()`, kiểm tra mật khẩu mới, lưu bằng `password_hash(PASSWORD_DEFAULT)`, dùng transaction, CSRF và PRG. Không nhận mã tài khoản từ client để quyết định tài khoản cập nhật.
- Không tạo link chi tiết từ thông báo vì schema thông báo hiện tại không có khóa liên kết đối tượng báo cáo/đăng ký/đánh giá.

### Đối chiếu gói Stitch đính kèm trong lượt này
ZIP Stitch chỉ có hai file HTML:
- `enterprise_profile_h_s_doanh_nghi_p/code.html`
- `enterprise_profile_edit_c_p_nh_t_th_ng_tin_doanh_nghi_p/code.html`

Đây là giao diện hồ sơ doanh nghiệp, không phải năm giao diện giảng viên được liệt kê trong yêu cầu. Vì vậy không dùng hai file này làm thiết kế thay thế cho các trang giảng viên. Cần gửi đúng ZIP Stitch chứa 5 thư mục HTML giảng viên nếu muốn đối chiếu pixel/UI theo mẫu.

### Kiểm tra kỹ thuật trong môi trường hiện tại
- PHP syntax: 81/81 file PHP hợp lệ.
- JavaScript syntax: 18/18 file JS hợp lệ theo `node --check`.
- `schema.sql`, `seed.sql`, `verify.sql`: giữ nguyên byte-for-byte so với source baseline.
- Không chạy SQL khởi tạo, migration, DROP, TRUNCATE hoặc thao tác ghi dữ liệu.
- Chưa xác minh kết nối MySQL thực tế: PHP runtime hiện tại không có PDO driver (`PDO::getAvailableDrivers()` trả về mảng rỗng). Cần kiểm tra lại trên XAMPP với `pdo_mysql` được bật.
