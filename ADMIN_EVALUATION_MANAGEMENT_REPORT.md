# Báo cáo triển khai – Quản lý đánh giá (Admin)

## 1. Database và quan hệ được xác minh

Sử dụng các bảng/cột vật lý trong `database/schema.sql`:

- `BAO_CAO_THUC_TAP`: `MA_BC`, `MA_DANG_KY`, `TIEU_DE`, `NOI_DUNG`, `NGAY_NOP`, `TRANG_THAI`.
- `DANG_KY_THUC_TAP`: `MA_DANG_KY`, `MA_SV`, `MA_TIN`, `MA_DOT`, `MA_GV`.
- `SINH_VIEN`: `MA_SV`, `HO_TEN`, `LOP`.
- `DOT_THUC_TAP`: `MA_DOT`, `TEN_DOT`.
- `TIN_TUYEN_DUNG`: `MA_TIN`, `MA_DN`.
- `DOANH_NGHIEP`: `MA_DN`, `TEN_DN`.
- `GIANG_VIEN`: `MA_GV`, `HO_TEN`.
- `DANH_GIA_THUC_TAP`: `MA_DG`, `MA_BC`, `MA_GV`, `DIEM`, `NHAN_XET`, `NGAY_DANH_GIA`, `TRANG_THAI`.

Quan hệ truy vấn: báo cáo → đơn đăng ký → sinh viên/đợt thực tập/tin tuyển dụng → doanh nghiệp; đánh giá → báo cáo và giảng viên. Một báo cáo có thể có nhiều bản ghi đánh giá; trang lấy bản đánh giá mới nhất theo `NGAY_DANH_GIA`, `CREATED_AT`, `MA_DG` giảm dần để tránh nhân bản dòng.

## 2. Giới hạn schema được phản ánh trên UI

- `DANH_GIA_THUC_TAP` chỉ lưu một trường điểm `DIEM` và một nhận xét `NHAN_XET` gắn với `MA_GV`.
- Không có bảng/cột lưu điểm đánh giá riêng của doanh nghiệp. Cột Điểm DN hiển thị `—`.
- Không có công thức hoặc trường tổng kết. Cột Tổng kết hiển thị `—`; không tự tính điểm.
- Trạng thái đánh giá mẫu/được dùng trong dữ liệu là `DA_CONG_BO` và `NHAP`. Chưa có trạng thái riêng cho “Chờ doanh nghiệp”; bộ lọc chỉ cung cấp trạng thái được xác định từ dữ liệu: Đã hoàn tất và Chờ giảng viên (chưa có đánh giá hoặc bản mới nhất ở `NHAP`).
- KPI tổng hồ sơ đếm bản ghi báo cáo. Hoàn tất đếm báo cáo có đánh giá mới nhất `DA_CONG_BO`. Chờ hoàn tất đếm báo cáo chưa có đánh giá hoặc đánh giá mới nhất `NHAP`. Điểm trung bình chỉ tính `DIEM` của đánh giá mới nhất đã `DA_CONG_BO`.

## 3. File thay đổi

### Tạo mới
- `app/data/admin_evaluations.php` – repository, truy vấn, lọc, KPI, phân trang và truy vấn chi tiết.
- `app/view/admin/admin_evaluations.php` – giao diện trang, bảng, trạng thái rỗng và modal.
- `public/assets/css/admin-evaluations.css` – CSS module responsive, không ghi đè CSS toàn cục.
- `public/assets/js/admin-evaluations.js` – tải chi tiết theo yêu cầu và xử lý modal.
- `ADMIN_EVALUATION_MANAGEMENT_REPORT.md` – báo cáo triển khai.

### Chỉnh sửa
- `public/index.php` – thêm route Admin `admin-quan-ly-danh-gia`, JSON detail endpoint cùng xác minh Admin hiện có.
- `app/view/layout/master_admin.php` – bật liên kết Sidebar Quản lý đánh giá và active theo route; không viết lại layout/header/sidebar.

## 4. Truy cập

`http://localhost/TieuLuan/public/?page=admin-quan-ly-danh-gia`

Chỉ tài khoản Admin đã đăng nhập và được xác minh trạng thái hoạt động mới vào được route.

## 5. Kiểm tra đã thực hiện

- `php -l` trên 148 file PHP: tất cả không có lỗi cú pháp.
- So sánh byte-for-byte `database/schema.sql`, `database/seed.sql`, `database/verify.sql` với ZIP nguồn: giống hệt.
- Không thực thi SQL và không thay đổi dữ liệu database.
- ZIP integrity được kiểm tra sau khi đóng gói.

Chưa thể xác nhận kiểm thử MySQL/XAMPP end-to-end hoặc kiểm thử trình duyệt trực tiếp trong môi trường này. Cần kiểm tra các truy vấn trên database thực tế và thử modal/responsive tại localhost.
