# Báo cáo triển khai – Quản lý lịch phỏng vấn doanh nghiệp

## Phạm vi
- Thêm trang quản lý lịch phỏng vấn theo tháng, lọc và phân trang.
- Thêm trang lên lịch phỏng vấn mới.
- Thêm trang xem chi tiết và chỉnh sửa lịch.
- Tích hợp điều hướng vào Master Layout doanh nghiệp hiện có; không viết lại layout.

## File tạo mới
- `app/data/enterprise_interviews.php`
- `app/view/enterprise/interviews.php`
- `app/view/enterprise/schedule_interview.php`
- `app/view/enterprise/interview_detail.php`

## File chỉnh sửa
- `public/index.php`: đăng ký route, xác thực vai trò doanh nghiệp, POST/CSRF, phân quyền theo `MA_DN` trong session.
- `app/view/layout/master_enterprise.php`: thêm liên kết menu lịch phỏng vấn.
- `public/assets/css/enterprise-recruitment.css`: bổ sung style responsive cho calendar, form, danh sách và chi tiết.
- `public/assets/js/enterprise-recruitment.js`: chọn ngày trên calendar để lọc và chặn submit lặp.

## Route
- `?page=dn-lich-phong-van`
- `?page=dn-tao-lich-phong-van`
- `?page=dn-chi-tiet-lich-phong-van&ma_lich=...`

## Database sử dụng
- `LICH_PHONG_VAN`: `MA_LICH`, `MA_DN`, `MA_SV`, `THOI_GIAN`, `DIA_DIEM`, `HINH_THUC`, `TRANG_THAI`.
- `SINH_VIEN`: thông tin sinh viên hiển thị.
- `DANG_KY_THUC_TAP` và `TIN_TUYEN_DUNG`: xác nhận sinh viên đã ứng tuyển vào tin thuộc doanh nghiệp hiện tại.
- `VI_TRI_THUC_TAP`: tên vị trí trong dropdown chọn sinh viên.
- `NGANH`: tên ngành trong trang chi tiết.
- `THONG_BAO`: tạo thông báo sinh viên trong cùng transaction khi tạo lịch.

## Nghiệp vụ và giới hạn schema
- `LICH_PHONG_VAN` chỉ liên kết trực tiếp với doanh nghiệp và sinh viên; không có `MA_DANG_KY`. Không hiển thị hoặc giả lập liên kết một lịch với một hồ sơ cụ thể.
- Bảng này không có trường kết quả riêng hoặc bảng lịch sử. Giao diện chỉ cập nhật `TRANG_THAI` theo các giá trị đã có trong source: `CHO_PHONG_VAN`, `DA_PHONG_VAN`, `DAT`, `KHONG_DAT`, `HUY`. Không tạo kết quả hay lịch sử giả.
- Kiểm tra trùng theo cùng thời điểm bắt đầu (vì schema không lưu thời lượng/khoảng thời gian kết thúc).
- Khi tạo lịch, sinh viên phải có ít nhất một hồ sơ ứng tuyển vào tin tuyển dụng thuộc doanh nghiệp. Việc ghi lịch và thông báo sinh viên dùng transaction.

## Bảo mật
- Tất cả truy vấn lịch giới hạn `LICH_PHONG_VAN.MA_DN` theo mã doanh nghiệp từ session.
- POST yêu cầu CSRF; không có thao tác ghi bằng GET.
- PDO prepared statements; kiểm tra dữ liệu ở server; escape đầu ra bằng `e()`.
- Route chi tiết chỉ trả dữ liệu khi lịch thuộc doanh nghiệp hiện tại.

## Kiểm thử
- Đã chạy `php -l` cho 94 file PHP: không có lỗi cú pháp.
- Đã chạy `node --check` cho JavaScript module doanh nghiệp: không có lỗi cú pháp.
- Chưa chạy MySQL hoặc kiểm thử trình duyệt trong môi trường này; do đó chưa xác nhận thực tế thao tác INSERT/UPDATE và giao diện trên XAMPP.
- Không chỉnh sửa `database/schema.sql`, `database/seed.sql`, `database/verify.sql`; không chạy SQL thay đổi schema hoặc dữ liệu.
