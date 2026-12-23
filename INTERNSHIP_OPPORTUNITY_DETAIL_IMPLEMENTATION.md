# Báo cáo triển khai – Chi tiết cơ hội thực tập

## Phạm vi
- Nâng cấp trang chi tiết hiện có trên project PHP thuần; giữ nguyên front controller, routing, Master Layout, sidebar, topbar và breadcrumb dùng chung.
- Route: `?page=chi-tiet-co-hoi-thuc-tap&id=MA_TIN`.
- Mã sinh viên lấy từ `$_SESSION['auth_user']['ma_sv']`; trang nằm sau lớp kiểm tra đăng nhập sinh viên trong `public/index.php`.

## File đã chỉnh sửa
- `app/data/student_internship_opportunities.php`
  - Giữ class/repository đang được trang danh sách sử dụng.
  - Bổ sung xử lý nhãn trạng thái theo hạn nộp và trạng thái/ngày kết thúc đợt thực tập.
  - Bổ sung thông báo lý do không thể đăng ký.
- `app/view/student/internship_opportunity_detail.php`
  - Hoàn thiện hero, mô tả, yêu cầu, hồ sơ doanh nghiệp, thông tin đợt và khu vực hành động.
  - Hiển thị dữ liệu động, escape bằng `e()`.
  - Chỉ tạo link website HTTP/HTTPS; email và số điện thoại được kiểm tra trước khi tạo `mailto:`/`tel:`.
  - Dùng nút đăng ký đợt thực tập hiện có; nếu đã đăng ký thì mở trang theo dõi đúng `ma_dang_ky`.
- `public/index.php`
  - Cập nhật breadcrumb của trang chi tiết thành “Cơ hội thực tập → Chi tiết cơ hội thực tập”.
  - Giữ nguyên route và luồng truy vấn hiện có.

## File mới
- `public/assets/css/student-internship-opportunity-detail.css`
- `public/assets/js/student-internship-opportunity-detail.js`

## Dữ liệu và nghiệp vụ
- Đọc từ `TIN_TUYEN_DUNG`, `DOANH_NGHIEP`, `VI_TRI_THUC_TAP`, `NGANH`, `DOT_THUC_TAP`, `YEU_CAU_THUC_TAP`, `DANG_KY_THUC_TAP`.
- Các truy vấn có tham số sử dụng PDO prepared statements.
- Không truy vấn hoặc hiển thị đơn của sinh viên khác; đơn hiện có được giới hạn bằng `MA_SV` lấy từ session.
- Không hiển thị tin có trạng thái `AN`.
- Chỉ cho phép đi đến trang đăng ký khi tin còn hạn, trạng thái tin đang tuyển, có đợt thực tập hợp lệ ở trạng thái `DANG_MO`, đợt chưa kết thúc và sinh viên chưa có đơn.
- Nếu đã có đơn, hiển thị mã đơn/trạng thái và liên kết `theo-doi-dang-ky`.
- Không triển khai modal CV/ứng tuyển trực tiếp doanh nghiệp vì schema hiện tại không có bảng lưu đơn ứng tuyển doanh nghiệp. Không ghi dữ liệu vào `DANG_KY_THUC_TAP` để giả lập nghiệp vụ đó.
- Không hiển thị kỹ năng, quyền lợi, thời lượng hoặc quy mô doanh nghiệp vì không có trường dữ liệu phù hợp cho tin/doanh nghiệp trong schema hiện tại.

## Kiểm thử
- `php -l`: toàn bộ 33 file PHP trong project – đạt, không có lỗi cú pháp.
- `node --check`: JavaScript mới – đạt.
- Smoke test render view với dữ liệu fixture – đạt.
- Kiểm tra các nhãn trạng thái: đang tuyển, hết hạn, đợt chưa mở, đang diễn ra, đã kết thúc, đã đóng – đạt.
- `database/schema.sql`, `database/seed.sql`, `database/verify.sql` giữ nguyên byte-for-byte so với project đầu vào.
- Kiểm tra kết nối MySQL thực tế: chưa thực hiện được trong môi trường đóng gói này vì PHP runtime không có PDO driver khả dụng. Cần chạy trên XAMPP có `pdo_mysql` và cấu hình `.env`/database của máy bạn để xác nhận truy vấn với dữ liệu thật.

## Chạy thử
Mở:
`http://localhost/TieuLuan/public/?page=co-hoi-thuc-tap`

Sau đó chọn một tin để vào trang chi tiết, hoặc truy cập:
`http://localhost/TieuLuan/public/?page=chi-tiet-co-hoi-thuc-tap&id=MA_TIN`
