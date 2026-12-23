# Báo cáo triển khai Trung tâm thông báo & Thông báo lỗi hệ thống

## 1. Phân tích database thực tế

### Bảng sử dụng
- `THONG_BAO`: `MA_TB` (PK), `MA_SV`, `MA_DN`, `MA_GV`, `TIEU_DE`, `NOI_DUNG`, `NGAY_GUI`, `LOAI_TB`, `CREATED_AT`, `UPDATED_AT`.
- `SINH_VIEN`, `GIANG_VIEN`, `DOANH_NGHIEP`: tra cứu tên đối tượng nhận qua các cột mã tương ứng.
- `TAI_KHOAN`: xác minh nhóm vai trò và chỉ lấy tài khoản `TRANG_THAI='HOAT_DONG'` khi gửi.

### Giới hạn quan trọng của schema
- `THONG_BAO` không có cột `MA_TK` người nhận. Người nhận được liên kết bằng một trong ba cột `MA_SV`, `MA_GV`, `MA_DN`; một bản ghi chỉ gắn tối đa một đối tượng.
- Không có cột/bảng lưu người gửi; không thể hiển thị chính xác tên Admin gửi.
- Không có trạng thái đọc/chưa đọc riêng cho Admin hoặc từng người nhận; không thể tính KPI đã đọc/chưa đọc hay triển khai đánh dấu đã đọc.
- Không có cờ xóa/soft-delete và không có lịch sử xóa. Không triển khai nút xóa để tránh xóa vật lý hoặc ảnh hưởng người nhận khác.
- Không có trạng thái xử lý cảnh báo. Không triển khai thao tác đánh dấu cảnh báo đã xử lý.
- Không có bảng log kỹ thuật, chỉ số server hoặc lịch bảo trì. Trang cảnh báo chỉ lọc bản ghi `THONG_BAO` có `LOAI_TB` chứa dấu hiệu `CANH_BAO`, `ERROR` hoặc `LOI`; thông báo hệ thống lấy loại chứa `HE_THONG`. Thông tin vận hành rỗng nếu không có nguồn xác thực.
- Admin không có mã người nhận trong `THONG_BAO`; trung tâm hiển thị toàn bộ bản ghi thông báo hiện có để quản trị xem, không giả định đó là thông báo gửi riêng cho Admin.

## 2. Chức năng triển khai
- Danh sách thông báo lấy từ DB, tìm kiếm backend theo mã/tiêu đề/nội dung, lọc theo `LOAI_TB`, phân trang.
- KPI tổng số thông báo thực tế. KPI đọc/chưa đọc hiển thị `—` và giải thích giới hạn schema.
- Xem chi tiết thông báo thật, tra cứu người nhận theo ba bảng đối tượng; người gửi ghi rõ không được lưu.
- Soạn và gửi thông báo đến Sinh viên, Giảng viên, Doanh nghiệp hoặc tất cả ba nhóm. Chỉ nhận tài khoản đang hoạt động; dùng loại thông báo đã tồn tại trong DB; transaction toàn bộ nhóm; mỗi người nhận một bản ghi; ID ngẫu nhiên an toàn.
- Trang thông báo lỗi hệ thống chỉ hiển thị các loại thông báo có dấu hiệu cảnh báo/lỗi rõ ràng, thông báo hệ thống và trạng thái rỗng cho thông tin vận hành.
- Hai route Admin được bảo vệ bởi cơ chế xác thực Admin hiện có; POST gửi thông báo có CSRF; truy vấn dùng PDO prepared statements; dữ liệu view được escape.

## 3. File tạo/sửa
| Đường dẫn | Thao tác | Mục đích |
|---|---|---|
| `app/data/admin_notifications.php` | Tạo | Repository truy vấn, phân loại và gửi thông báo |
| `app/view/admin/notification_center.php` | Tạo | Trung tâm thông báo |
| `app/view/admin/system_error_alerts.php` | Tạo | Trang cảnh báo và thông báo hệ thống |
| `public/assets/css/admin-notifications.css` | Tạo | CSS responsive, giới hạn trong module |
| `public/index.php` | Sửa | Thêm hai route và xử lý POST gửi |
| `app/view/layout/master_admin.php` | Sửa | Bật liên kết Sidebar và nạp CSS module; không viết lại layout/header/sidebar |
| `ADMIN_NOTIFICATION_CENTER_SYSTEM_ALERTS_REPORT.md` | Tạo | Báo cáo triển khai và giới hạn |

## 4. Route
- `?page=admin-trung-tam-thong-bao`
- `?page=admin-thong-bao-loi-he-thong`
- Xem chi tiết: `?page=admin-trung-tam-thong-bao&detail=<MA_TB>`

## 5. Không triển khai do schema không hỗ trợ
Đánh dấu đã đọc, đánh dấu tất cả đã đọc, xóa thông báo, người gửi, trạng thái xử lý cảnh báo, nhật ký lỗi server và thông tin vận hành xác thực. Không tạo bảng/cột mới, không giả lập trạng thái hoặc dữ liệu mẫu.

## 6. Kiểm tra
- PHP lint: 146 file PHP không có lỗi cú pháp.
- Database: không chạy SQL và không kết nối database thực tế trong môi trường đóng gói.
- `schema.sql`, `seed.sql`, `verify.sql`: giữ nguyên so với source ZIP đầu vào.
- Chưa thể xác nhận runtime XAMPP/MySQL hoặc giao diện trình duyệt; cần kiểm tra trực tiếp trên môi trường của dự án.
