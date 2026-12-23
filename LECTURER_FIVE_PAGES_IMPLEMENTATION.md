# Triển khai 5 trang hệ thống giảng viên

## Phạm vi
- Giữ nguyên 3 trang thống kê đã có trong bản source trước: thống kê thực tập, báo cáo, đánh giá.
- Triển khai trung tâm thông báo và cài đặt tài khoản.
- Tái sử dụng Master Lecturer Layout, menu, PDO, helper và routing hiện có.

## File tạo mới
- `app/data/teacher_notifications.php`
- `app/data/teacher_account_settings.php`
- `app/view/teacher/notifications.php`
- `app/view/teacher/account_settings.php`
- `public/assets/css/lecturer-notifications.css`
- `public/assets/css/lecturer-account-settings.css`
- `public/assets/js/lecturer-account-settings.js`

## File chỉnh sửa
- `public/index.php`: thêm route, truy vấn thông báo và xử lý đổi mật khẩu.
- `app/view/teacher/menu_teacher.php`: bật hai mục Thông báo và Cài đặt tài khoản.
- `app/view/layout/master_lecturer.php`: thêm liên kết nhanh tới trung tâm thông báo và cài đặt tài khoản.

## Route
- `?page=gv-thong-ke-thuc-tap`
- `?page=gv-thong-ke-bao-cao`
- `?page=gv-thong-ke-danh-gia`
- `?page=gv-thong-bao`
- `?page=gv-cai-dat-tai-khoan`

Alias tương thích: `?page=gv-cai-dat`.

## Database và bảo mật
- Thông báo: đọc `THONG_BAO`, chỉ lấy thông báo gửi trực tiếp tới `MA_GV` hiện tại hoặc thông báo hệ thống chung (ba trường người nhận đều NULL). Danh mục được lấy DISTINCT từ dữ liệu thật.
- Schema `THONG_BAO` không có trường/bảng trạng thái đọc. Không triển khai nút đánh dấu đã đọc, bộ lọc đọc/chưa đọc hoặc giả lập trạng thái.
- Schema thông báo không có khóa liên kết đến báo cáo/đăng ký; do đó không tạo liên kết điều hướng suy diễn từ nội dung.
- Cài đặt: đọc `TAI_KHOAN`, `GIANG_VIEN`, `NGANH` theo đồng thời `MA_TK` và `MA_GV` lấy từ session.
- Đổi mật khẩu: POST + CSRF, xác minh mật khẩu hiện tại bằng `password_verify`, kiểm tra chính sách mật khẩu giống module tài khoản sinh viên, hash bằng `password_hash`, transaction và cập nhật đúng tài khoản giảng viên đang đăng nhập.
- Không cập nhật hồ sơ tại trang cài đặt; liên kết sang trang hồ sơ giảng viên hiện có.
- Không thay đổi schema, seed, verify hoặc dữ liệu database.

## Giới hạn
- Không có trạng thái đọc thông báo trong schema hiện tại.
- Không có khóa liên kết đối tượng nghiệp vụ trong `THONG_BAO`, nên chỉ hiển thị nội dung thông báo.
- Chưa thể kiểm thử kết nối MySQL thực tế trong môi trường đóng gói; cần kiểm tra trên XAMPP/MySQL của dự án.
