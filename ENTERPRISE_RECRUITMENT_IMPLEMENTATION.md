# Báo cáo triển khai module Tuyển dụng doanh nghiệp

## Phạm vi
- Bổ sung luồng xác thực vai trò `DOANH_NGHIEP` trên cơ chế đăng nhập/session hiện tại.
- Bổ sung layout doanh nghiệp tối thiểu do source đầu vào chưa có layout/module doanh nghiệp.
- Triển khai danh sách tin tuyển dụng, tìm kiếm, lọc, phân trang, KPI và đóng tin.
- Triển khai tạo tin tuyển dụng bằng PDO transaction.

## File tạo mới
- `app/data/enterprise_recruitment.php`
- `app/view/enterprise/recruitment_list.php`
- `app/view/enterprise/recruitment_create.php`
- `app/view/layout/master_enterprise.php`
- `public/assets/css/enterprise-recruitment.css`
- `public/assets/js/enterprise-recruitment.js`

## File chỉnh sửa
- `public/index.php`: mở rộng xác thực/định tuyến cho vai trò doanh nghiệp; thêm xử lý POST tạo và đóng tin; giữ nguyên nhánh sinh viên/giảng viên.
- `app/view/auth/student_login.php`: cập nhật mô tả đăng nhập để phản ánh cổng doanh nghiệp dùng chung.

## Route
- `?page=dn-tin-tuyen-dung`
- `?page=dn-tao-tin-tuyen-dung`

## Quy tắc dữ liệu
- Mọi truy vấn tuyển dụng được giới hạn bằng `MA_DN` lấy từ session và kiểm tra liên kết `MA_TK`.
- Mỗi tin liên kết đúng một `MA_VI_TRI`.
- Do `VI_TRI_THUC_TAP` là danh mục dùng chung, form chỉ chọn vị trí hiện có và không sửa/tạo danh mục vị trí.
- Nhiều yêu cầu được ghi vào `YEU_CAU_THUC_TAP`.
- Mã `MA_TIN` và `MA_YC` được sinh ngẫu nhiên, tránh `MAX()+1`.
- Trạng thái tạo mới là `DANG_TUYEN`; thao tác đóng chỉ chuyển `DANG_TUYEN` sang `DA_DONG`.
- Không có chức năng lưu nháp vì schema/seed hiện tại không xác nhận trạng thái nháp.
- Tổng chỉ tiêu cộng mỗi bản ghi vị trí duy nhất một lần để tránh cộng trùng khi một vị trí được nhiều tin của cùng doanh nghiệp tham chiếu.
- Tin quá hạn được tính theo `HAN_NOP < CURDATE()` và không tự đổi trạng thái.

## Bảo mật
- POST + CSRF cho tạo tin và đóng tin.
- Prepared statements; page/per-page được giới hạn và ép kiểu.
- Kiểm tra mã ngành, đợt, vị trí và quyền sở hữu tin ở server.
- Escape dữ liệu hiển thị bằng `e()`.
- Transaction cho tạo tin; rollback khi phát sinh lỗi.

## Kiểm thử
- Đã chạy `php -l` trên toàn bộ file PHP trong `app/` và `public/`: không phát hiện lỗi cú pháp.
- Chưa kiểm thử tích hợp MySQL: môi trường PHP hiện tại không có extension `pdo_mysql`/`mysqli` và không thực hiện kết nối database.
- Không chạy SQL, không sửa schema/seed/verify và không thay đổi dữ liệu database.
