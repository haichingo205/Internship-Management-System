# Triển khai module Nhật ký thực tập

## Route
- `?page=nhat-ky-thuc-tap`

## File tạo mới
- `app/data/student_internship_diary.php`: repository truy vấn, xác thực dữ liệu và CRUD.
- `app/view/student/internship_diary.php`: danh sách, lọc, form thêm/sửa, modal chi tiết và xác nhận xóa.
- `public/assets/css/student-internship-diary.css`: giao diện riêng, responsive.
- `public/assets/js/student-internship-diary.js`: modal, chọn tuần theo đợt và đồng bộ ngày/tuần.

## File chỉnh sửa
- `public/web.php`: ánh xạ slug `nhat-ky-thuc-tap` đến view mới.
- `public/index.php`: xử lý GET/POST, CSRF, xác thực, flash message và Post/Redirect/Get.

## Database được sử dụng
Bảng `NHAT_KY_THUC_TAP` hiện có các trường:
- `MA_NK`, `MA_SV`, `NGAY`, `NOI_DUNG`, `TIEN_DO`, `TRANG_THAI_DUYET`, `CREATED_AT`, `UPDATED_AT`.

Các hồ sơ chính thức được lấy từ:
- `DANG_KY_THUC_TAP`: lọc `MA_SV` hiện tại và trạng thái `DA_TIEP_NHAN`, `DANG_THUC_TAP`, `HOAN_THANH`.
- `DOT_THUC_TAP`: lấy `TEN_DOT`, `NGAY_BAT_DAU`, `NGAY_KET_THUC`.

## Quy tắc nghiệp vụ
- Chủ sở hữu nhật ký luôn lấy từ `$_SESSION['auth_user']['ma_sv']`.
- Ngày ghi nhận phải nằm trong khoảng ngày của một hồ sơ chính thức.
- Tuần tính từ ngày bắt đầu đợt thực tập; mỗi tuần là 7 ngày liên tiếp, tuần cuối có thể ngắn hơn.
- Backend đối chiếu tuần gửi lên với tuần tính lại từ ngày, không tin dữ liệu frontend.
- Cho phép nhiều nhật ký trong cùng một tuần.
- Ngày phải khớp duy nhất một đợt chính thức. Nếu hai đợt trùng thời gian, thao tác ghi bị từ chối vì bảng nhật ký không có khóa liên kết để lưu đợt.
- Nhật ký mới có trạng thái `CHO_DUYET`.
- Chỉ nhật ký `CHO_DUYET` hoặc `CAN_CHINH_SUA` được sửa/xóa. Khi sửa, trạng thái trở về `CHO_DUYET` để giảng viên kiểm tra lại.
- Nhật ký `DA_DUYET` chỉ xem, không cho sinh viên sửa/xóa.
- Xóa cứng nhật ký chưa duyệt vì schema hiện không có cờ xóa mềm hoặc bảng lịch sử. Không xóa dữ liệu liên quan.

## Lưu trữ nội dung
Schema hiện tại chỉ có một trường `NOI_DUNG` dạng TEXT. Để đáp ứng các mục nội dung mà không sửa schema, module lưu các phần có nhãn trong cùng trường: công việc, kỹ năng, khó khăn và giải pháp. Nội dung cũ không theo định dạng này được giữ nguyên và hiển thị như phần công việc.
`TIEN_DO` có độ dài tối đa 100 ký tự và được dùng đúng như trường ghi nhận tiến độ/kết quả hiện có; không dùng để tự tính % tiến độ.

## Giới hạn schema và migration đề xuất
`NHAT_KY_THUC_TAP` không có `MA_DANG_KY`/`MA_DOT`, không có cột tuần riêng, cũng không có cột riêng cho kỹ năng, khó khăn và giải pháp. Tuần được suy ra từ `NGAY` và thời gian đợt thực tập nếu chỉ có một kết quả khớp.

Để hỗ trợ nhiều đợt thực tập trùng thời gian hoặc truy xuất quan hệ chắc chắn, nên có migration riêng bổ sung `MA_DANG_KY` (FK đến `DANG_KY_THUC_TAP`) cho `NHAT_KY_THUC_TAP`, sau khi rà soát và backfill dữ liệu cũ. Có thể chuẩn hóa các phần kỹ năng/khó khăn/giải pháp thành các cột riêng nếu nghiệp vụ muốn truy vấn độc lập. Migration này chỉ được đề xuất; module hiện tại không tự tạo hoặc chạy migration.

## Bảo mật
- Session và role `SINH_VIEN` được kiểm tra ở front controller hiện có.
- Tất cả thao tác ghi dùng POST và CSRF token trong session.
- SQL dùng PDO prepared statements.
- Đọc/sửa/xóa luôn ràng buộc đồng thời `MA_NK` và `MA_SV`.
- Output HTML escape bằng helper `e()`.
- Áp dụng Post/Redirect/Get để tránh gửi lại form khi refresh.

## Kiểm thử
Các kiểm tra tĩnh được chạy sau triển khai: PHP lint, JavaScript syntax check, route mapping, các trường schema và ZIP integrity. Không có PDO driver trong môi trường kiểm thử này nên không thể xác nhận truy vấn trên MySQL đang chạy; cần kiểm thử tích hợp trên XAMPP với database hiện có.
