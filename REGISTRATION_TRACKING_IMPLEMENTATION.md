# Triển khai trang Theo dõi đăng ký thực tập

## Phạm vi

- Trang `?page=theo-doi-dang-ky` hiển thị danh sách đơn đăng ký của sinh viên hiện tại và chi tiết đơn được chọn.
- Dữ liệu đọc trực tiếp từ MySQL qua PDO hiện có; không tạo kết nối thứ hai.
- Không thay đổi cấu trúc bảng, cột, khóa, dữ liệu hoặc migration.
- Dùng Master Layout, Sidebar, Topbar, Breadcrumb và helper hiện có.

## File tạo mới

- `app/data/student_registration_tracking.php`: truy vấn danh sách/chi tiết đơn, ánh xạ trạng thái.
- `app/view/student/registration_tracking.php`: giao diện theo dõi.
- `public/assets/css/student-registration-tracking.css`: CSS riêng.
- `public/assets/js/student-registration-tracking.js`: JavaScript nhỏ cho trạng thái truy cập tab.

## File chỉnh sửa

- `public/web.php`: ánh xạ slug `theo-doi-dang-ky` đến view mới.
- `public/index.php`: tải dữ liệu và kiểm tra quyền sở hữu đơn trước khi render.

## Truy vấn và bảo mật

Repository dùng prepared statements để JOIN các bảng:

- `DANG_KY_THUC_TAP` là bảng trung tâm.
- `DOT_THUC_TAP`, `NAM_HOC` cung cấp thông tin đợt/năm học.
- `TIN_TUYEN_DUNG`, `DOANH_NGHIEP`, `VI_TRI_THUC_TAP` cung cấp thông tin tin đăng ký.
- `GIANG_VIEN` được LEFT JOIN theo `MA_GV` vì có thể chưa phân công.

Mọi truy vấn đều giới hạn bằng `DK.MA_SV = :student_code`, trong đó `$studentCode` lấy từ `$_SESSION['auth_user']['ma_sv']`. Khi truy cập `?ma_dang_ky=...`, backend đồng thời kiểm tra mã đơn và mã sinh viên trong cùng câu truy vấn. Mã không tồn tại và mã thuộc sinh viên khác đều trả về cùng một thông báo 404, tránh tiết lộ dữ liệu.

## Quy tắc nghiệp vụ / giới hạn schema

- Ánh xạ bảy trạng thái theo đúng giá trị trong `CHK_DK_TRANG_THAI`: `CHO_DUYET`, `DA_DUYET`, `TU_CHOI`, `DA_PHONG_VAN`, `DA_TIEP_NHAN`, `DANG_THUC_TAP`, `HOAN_THANH`.
- `MA_GV` NULL hoặc không có bản ghi giảng viên: hiển thị chưa phân công.
- Với trạng thái đang chờ, doanh nghiệp/vị trí trong chi tiết được ghi rõ là thông tin của tin tuyển dụng sinh viên đã chọn, không phải xác nhận phân công chính thức.
- `NGAY_DUYET` chỉ được trình bày là mốc xét duyệt được ghi nhận; không dựng các mốc lịch sử trung gian.
- `GHI_CHU` được hiển thị là ghi chú trong đơn. Trang đăng ký hiện tại lưu nội dung sinh viên nhập vào trường này; không mặc định gọi đó là phản hồi của cán bộ.
- Schema không có trường phản hồi riêng, bảng lịch sử trạng thái hoặc trạng thái hủy. Vì vậy không tạo phản hồi giả, không hiển thị nút hủy.
- Schema không lưu các nguyện vọng có thể sửa. Không hiển thị nút chỉnh sửa đơn cũ.

## Kiểm thử

Đã kiểm tra cú pháp PHP cho các file mới và file đã sửa; kiểm tra JavaScript bằng `node --check`; kiểm tra render view với dữ liệu fixture cục bộ và kiểm tra ZIP sau khi đóng gói.

Môi trường thực thi hiện tại không có driver `pdo_mysql`/máy chủ MySQL nên chưa thể xác nhận kết nối DB, truy vấn thực tế, quyền truy cập qua trình duyệt hoặc dữ liệu thật trên XAMPP. Cần chạy thử trong môi trường XAMPP đã cấu hình đúng database `quan_ly_thuc_tap`.

## Chạy thử

Mở:

`http://localhost/TieuLuan/public/?page=theo-doi-dang-ky`

Chọn một đơn cụ thể:

`http://localhost/TieuLuan/public/?page=theo-doi-dang-ky&ma_dang_ky=MA_DANG_KY`

Không chạy lại `schema.sql` hoặc `seed.sql` để triển khai trang này.
