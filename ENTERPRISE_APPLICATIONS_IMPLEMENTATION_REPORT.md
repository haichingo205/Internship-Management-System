# Báo cáo triển khai – Hồ sơ ứng tuyển doanh nghiệp

## Trang và route
- `?page=dn-ho-so-ung-tuyen`: danh sách hồ sơ, tìm kiếm, lọc và phân trang server-side.
- `?page=dn-chi-tiet-ho-so-ung-tuyen&ma_dang_ky=...`: chi tiết hồ sơ, cập nhật trạng thái và tạo lịch phỏng vấn.
- `?page=dn-xem-cv&ma_dang_ky=...`: xem PDF CV an toàn.
- `?page=dn-tai-cv&ma_dang_ky=...`: tải PDF CV an toàn.

## File tạo mới
- `app/data/enterprise_applications.php`
- `app/view/enterprise/applications.php`
- `app/view/enterprise/application_detail.php`
- `ENTERPRISE_APPLICATIONS_IMPLEMENTATION_REPORT.md`

## File chỉnh sửa
- `public/index.php`: thêm route, truy vấn, POST, CSRF, kiểm tra quyền doanh nghiệp và endpoint CV.
- `app/view/layout/master_enterprise.php`: thêm liên kết Hồ sơ ứng tuyển vào sidebar doanh nghiệp.
- `app/view/enterprise/recruitment_list.php`: thêm liên kết đến quản lý hồ sơ.
- `public/assets/css/enterprise-recruitment.css`: style responsive trong phạm vi module doanh nghiệp.
- `public/assets/js/enterprise-recruitment.js`: chống gửi form nhiều lần.

## Database sử dụng
- `DANG_KY_THUC_TAP`, `SINH_VIEN`, `NGANH`, `TIN_TUYEN_DUNG`, `VI_TRI_THUC_TAP`, `DOT_THUC_TAP`, `SO_YEU_LY_LICH`, `LICH_PHONG_VAN`.
- Nếu bảng `CV_SINH_VIEN` đã tồn tại từ cài đặt trước đó, đọc metadata và file từ bảng này. Nếu không, fallback trường `SO_YEU_LY_LICH.FILE_CV`.
- Không chỉnh sửa/chạy `schema.sql`, `seed.sql`, `verify.sql`; không tạo bảng/cột/migration.

## Phân quyền và bảo mật
- Mọi danh sách, thống kê, chi tiết và cập nhật đều giới hạn theo `TIN_TUYEN_DUNG.MA_DN` lấy từ session.
- Không nhận mã doanh nghiệp từ query/form.
- POST có CSRF; truy vấn dùng PDO prepared statements; output view escape qua `e()`.
- CV chỉ được phục vụ sau khi kiểm tra hồ sơ thuộc doanh nghiệp, đường dẫn nằm trong `storage/cv`, file tồn tại, phần mở rộng PDF và chữ ký `%PDF-` hợp lệ.

## Trạng thái và lịch phỏng vấn
- Trạng thái được lấy từ tập trạng thái đã định nghĩa trong CHECK constraint. Theo source hiện tại, giảng viên xử lý bước `CHO_DUYET` → `DA_DUYET`; doanh nghiệp chỉ có thể chuyển tiếp từ `DA_DUYET` → `DA_PHONG_VAN`/`TU_CHOI`, `DA_PHONG_VAN` → `DA_TIEP_NHAN`/`TU_CHOI`, `DA_TIEP_NHAN` → `DANG_THUC_TAP`, `DANG_THUC_TAP` → `HOAN_THANH`.
- `LICH_PHONG_VAN` không có `MA_DANG_KY`, chỉ có `MA_DN` và `MA_SV`. Vì vậy lịch được tạo/hiển thị theo doanh nghiệp + sinh viên; giao diện nêu rõ không thể khẳng định lịch gắn duy nhất với một mã đăng ký.
- Kiểm tra xung đột theo cùng thời điểm và doanh nghiệp hoặc sinh viên; không có cột thời lượng để suy diễn khoảng thời gian kéo dài.

## Kiểm thử
- Đã chạy `php -l` trên 90 file PHP: không có lỗi cú pháp.
- Không thực hiện truy vấn MySQL hoặc kiểm thử trình duyệt trong môi trường này; cần kiểm thử tích hợp khi cấu hình DB và tài khoản doanh nghiệp.
- Ba file SQL gốc không bị chỉnh sửa.
