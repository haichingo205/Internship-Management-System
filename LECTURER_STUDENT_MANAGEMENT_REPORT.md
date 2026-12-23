# Báo cáo triển khai – 3 trang Quản lý Sinh viên dành cho Giảng viên

## 1. Phạm vi
Đã bổ sung ba trang dựa trên ba HTML Stitch được cung cấp:
- Sinh viên được phân công (`?page=gv-sinh-vien`).
- Chi tiết sinh viên (`?page=gv-chi-tiet-sinh-vien&id=MA_SV`).
- Theo dõi tiến trình thực tập (`?page=gv-tien-do&ma_sv=MA_SV`).

Ba trang dùng `render_lecturer_page()` và `master_lecturer.php` hiện có. Không xây dựng lại Master Lecturer Layout, Dashboard, Hồ sơ Giảng viên hoặc đăng nhập.

## 2. File mới
- `app/data/teacher_assigned_students.php`: truy vấn danh sách, bộ lọc, phân trang, xác minh phân công, chi tiết sinh viên và dữ liệu tiến trình.
- `app/view/teacher/assigned_students.php`
- `app/view/teacher/student_detail.php`
- `app/view/teacher/internship_progress.php`
- `public/assets/css/lecturer-student-pages.css`

## 3. File chỉnh sửa
- `public/index.php`: thêm route cho ba trang và endpoint đọc file có kiểm tra quyền.
- `app/view/teacher/menu_teacher.php`: bật menu Sinh viên được phân công và Tiến độ thực tập. Chi tiết sinh viên mở từ danh sách nên không tạo link Sidebar thiếu mã sinh viên.

## 4. Chức năng
### Sinh viên được phân công
- Phạm vi luôn giới hạn `DANG_KY_THUC_TAP.MA_GV` của session.
- Tìm kiếm theo mã sinh viên, họ tên, lớp, email, doanh nghiệp.
- Lọc theo đợt, năm học, ngành, trạng thái.
- Phân trang server-side 10/20/50.
- Mỗi sinh viên chỉ hiển thị một dòng đại diện; ưu tiên hồ sơ đang thực tập, tiếp nhận, đã duyệt, hoàn thành rồi đến trạng thái khác; các hồ sơ còn lại vẫn xem được ở trang chi tiết.
- Hồ sơ đại diện được chọn trong tập dữ liệu đã lọc để kết quả lọc trạng thái/đợt/năm học không bị mất.

### Chi tiết sinh viên
- Xác minh quyền bằng `MA_GV` và `MA_SV` trước khi truy vấn các phần dữ liệu.
- Hiển thị thông tin cá nhân, toàn bộ hồ sơ được phân công, nhật ký, báo cáo và đánh giá.
- CV đọc từ `SO_YEU_LY_LICH.FILE_CV` và `CV_SINH_VIEN` nếu bảng mới thực sự tồn tại.
- Có endpoint file riêng cho CV mới và báo cáo; endpoint xác minh quan hệ phân công, kiểm tra đường dẫn thực tế nằm trong thư mục lưu trữ của đúng sinh viên và chỉ cho phép PDF/DOCX.
- Đường dẫn legacy trong `SO_YEU_LY_LICH.FILE_CV` chỉ hiển thị tên file, không mở trực tiếp vì chưa có đủ thông tin xác minh nơi lưu file riêng tư.

### Theo dõi tiến trình
- Chỉ cho chọn sinh viên có hồ sơ được phân công cho giảng viên hiện tại.
- Có thể chọn từng hồ sơ/đợt riêng biệt.
- Timeline lấy từ ngày đăng ký, ngày duyệt, nhật ký, báo cáo và đánh giá thực tế.
- Hiển thị số nhật ký/báo cáo/đánh giá; không tạo phần trăm hoàn thành hoặc nhiệm vụ giả.
- Nhật ký chỉ liên kết với `MA_SV` trong schema nên được hiển thị theo sinh viên và không khẳng định thuộc riêng một đợt. Báo cáo và đánh giá được giới hạn theo hồ sơ đăng ký đã chọn.

## 5. Bảng dữ liệu sử dụng
`DANG_KY_THUC_TAP`, `SINH_VIEN`, `NGANH`, `DOT_THUC_TAP`, `NAM_HOC`, `TIN_TUYEN_DUNG`, `DOANH_NGHIEP`, `VI_TRI_THUC_TAP`, `SO_YEU_LY_LICH`, `NHAT_KY_THUC_TAP`, `BAO_CAO_THUC_TAP`, `DANH_GIA_THUC_TAP`; `CV_SINH_VIEN` chỉ được truy vấn khi bảng tồn tại.

Không thay đổi `schema.sql`, `seed.sql`, `verify.sql`; không chạy SQL và không chạy migration.

## 6. Kiểm thử đã thực hiện
- PHP syntax: 61 file PHP, không có lỗi cú pháp.
- JavaScript syntax: 14 file JS, không có lỗi cú pháp.
- Kiểm tra tĩnh route/menu và cấu trúc ZIP.
- Đã đọc ba HTML Stitch để xác định bố cục, các section và tương tác tham chiếu.

## 7. Giới hạn kiểm thử
Môi trường đóng gói không có PDO driver (`PDO::getAvailableDrivers()` trả về rỗng), do đó chưa thể chạy truy vấn trên MySQL thật, kiểm tra upload/download qua HTTP hoặc kiểm thử trực tiếp bằng trình duyệt. Cần kiểm thử lại trên XAMPP với `pdo_mysql` được bật và database `quan_ly_thuc_tap` đã có dữ liệu.

## 8. Hướng dẫn kiểm thử XAMPP
1. Sao lưu project và database trước khi thay thế source.
2. Giải nén ZIP, giữ nguyên tên thư mục `TieuLuan`.
3. Đảm bảo MySQL đang chạy và cấu hình `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USERNAME`, `DB_PASSWORD` đúng như project.
4. Bật extension `pdo_mysql` trong `php.ini`, khởi động lại Apache.
5. Đăng nhập bằng tài khoản Giảng viên.
6. Kiểm tra:
   - `http://localhost/TieuLuan/public/?page=gv-sinh-vien`
   - `http://localhost/TieuLuan/public/?page=gv-chi-tiet-sinh-vien&id=SV001` (chỉ dùng mã sinh viên thực sự được phân công cho tài khoản hiện tại)
   - `http://localhost/TieuLuan/public/?page=gv-tien-do&ma_sv=SV001`
7. Đăng nhập bằng giảng viên khác và thử thay `id`/`ma_sv` để xác nhận dữ liệu ngoài phạm vi bị từ chối.
8. Kiểm tra file CV/báo cáo: chỉ mở được file có trong storage và thuộc sinh viên được phân công.

Không chạy lại `schema.sql` hoặc `seed.sql` trên database đang sử dụng.
