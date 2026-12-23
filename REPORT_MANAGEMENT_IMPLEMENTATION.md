# Quản lý báo cáo thực tập

## Route

`http://localhost/TieuLuan/public/?page=bao-cao-thuc-tap`

## Files

- `app/data/student_report_management.php`: truy vấn báo cáo, hồ sơ thực tập chính thức, đánh giá đã công bố, xác thực file, lưu/cập nhật file và kiểm tra quyền sở hữu.
- `app/view/student/report_management.php`: giao diện danh sách, tìm kiếm, lọc, modal nộp/cập nhật, xem nội dung và nhận xét giảng viên.
- `public/assets/css/student-report-management.css`: CSS riêng cho trang.
- `public/assets/js/student-report-management.js`: modal, chọn/xóa file đã chọn, hiển thị dung lượng và chặn submit lặp.
- `storage/reports/`: thư mục lưu file ngoài `public/`.

## Database

Không có thay đổi schema, seed, migration hoặc dữ liệu. Danh sách báo cáo JOIN `BAO_CAO_THUC_TAP` với `DANG_KY_THUC_TAP` và giới hạn bằng `DK.MA_SV` lấy từ session. Đánh giá được JOIN qua subquery chọn đánh giá mới nhất có `TRANG_THAI = 'DA_CONG_BO'`; đánh giá `NHAP` không được đưa ra view.

Loại báo cáo chỉ là phân loại hiển thị từ `TIEU_DE` (tổng kết/cuối kỳ, giữa kỳ/định kỳ, tuần, khác), không được lưu như một thuộc tính database. Không hiển thị hạn nộp vì schema hiện tại không lưu lịch hạn báo cáo.

## Upload và quyền truy cập file

- PDF/DOCX tối đa 15 MB; kiểm tra upload error, kích thước thực tế, phần mở rộng, MIME và chữ ký PDF hoặc cấu trúc ZIP DOCX.
- Nếu thiếu `ZipArchive`, máy chủ từ chối DOCX và hiển thị lỗi rõ ràng.
- File lưu tại `storage/reports/{MA_SV}/` với tên ngẫu nhiên, quyền file 0600.
- File chỉ được tải/xem qua front controller sau khi JOIN xác minh quyền sở hữu; PDF hỗ trợ preview inline, DOCX tải xuống.
- Các đường dẫn seed cũ dạng `/uploads/reports/...` không được giả định tồn tại và sẽ hiển thị “Tệp không khả dụng” nếu không tìm thấy file trong kho lưu trữ an toàn hiện tại.

## Trạng thái

- `DA_NOP`: Đã nộp, được phép cập nhật.
- `DANG_CHAM`: Đang được chấm, khóa cập nhật.
- `DA_CHAM`: Đã chấm, khóa cập nhật.
- `YEU_CAU_NOP_LAI`: Yêu cầu nộp lại, được phép cập nhật; khi cập nhật thành công chuyển về `DA_NOP`.

## Kiểm thử

Đã chạy PHP lint toàn bộ project và kiểm tra cú pháp JavaScript. Kiểm thử kết nối/INSERT/UPDATE thực tế cần MySQL và PDO MySQL đang bật trong môi trường XAMPP; môi trường build không có PDO driver nên không thể xác nhận transaction trên database thật tại đây. Không chạy SQL, không chạy `schema.sql`/`seed.sql`, không thay đổi database.
