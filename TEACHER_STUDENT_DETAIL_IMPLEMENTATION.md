# Báo cáo nâng cấp – Trang Chi tiết sinh viên (Giảng viên)

## 1. Nguồn tham chiếu
- Task: `Pasted text(20261210-082824).txt`.
- Giao diện Stitch: `code.html` trong `stitch_apple_inspired_internship_design_system (22).zip`.
- Source baseline: `TieuLuan_LecturerStudentManagement_implemented.zip`.

Đã đối chiếu HTML Stitch: phần đầu trang nhận diện sinh viên, các tab Thông tin cá nhân / Hồ sơ thực tập / Tiến độ / Nhật ký / Báo cáo / Đánh giá và các card tương ứng. Dữ liệu mẫu trong Stitch không được dùng làm dữ liệu thật.

## 2. Những gì đã hoàn thiện
- Header nhận diện sinh viên, mã SV, lớp, ngành, trạng thái đăng ký mới nhất.
- Tab điều hướng hoạt động, có hỗ trợ bàn phím và giữ tab khi chuyển trang nhật ký/báo cáo.
- Thông tin cá nhân đầy đủ theo cột thực tế của `SINH_VIEN` và tên ngành từ `NGANH`.
- Hiển thị riêng từng đăng ký thực tập được phân công, gồm đợt, năm học, học kỳ, lịch, doanh nghiệp, vị trí, ngày đăng ký/duyệt, trạng thái, giảng viên và ghi chú.
- Hồ sơ sơ yếu lý lịch gồm mục tiêu, học vấn, kỹ năng, kinh nghiệm, sở thích.
- CV: hiển thị file trong `CV_SINH_VIEN` nếu bảng tồn tại; tham chiếu `SO_YEU_LY_LICH.FILE_CV` cũ chỉ hiển thị tên file nếu không thể xác minh file.
- Thống kê số hồ sơ, nhật ký, báo cáo, đánh giá; không tạo tỷ lệ phần trăm tiến độ.
- Nhật ký được phân trang 10 dòng/trang, sắp xếp mới nhất trước; nội dung ghi rõ nhật ký liên kết theo MA_SV, không thể gắn chính xác vào một đợt từ schema.
- Báo cáo được phân trang 10 dòng/trang, liên kết qua MA_DANG_KY và giới hạn theo MA_GV.
- Đánh giá liên kết qua báo cáo và chỉ lấy đánh giá có MA_GV của giảng viên hiện tại.
- Liên kết đến trang Theo dõi tiến trình đúng MA_SV và MA_DANG_KY.
- Endpoint CV/báo cáo hiện có được tái sử dụng; endpoint kiểm tra phân công, đường dẫn lưu trữ, file tồn tại và phần mở rộng được phép trước khi phục vụ file.

## 3. File chỉnh sửa
- `app/data/teacher_assigned_students.php`: mở rộng `detail()` để lấy hồ sơ CV, nhật ký/báo cáo có phân trang, dữ liệu báo cáo gắn đúng đăng ký và đánh giá của giảng viên hiện tại.
- `app/view/teacher/student_detail.php`: thay giao diện cũ bằng trang chi tiết theo tab, responsive.
- `public/index.php`: nhận tham số trang nhật ký `p_nk` và báo cáo `p_bc` khi tải trang chi tiết.

## 4. File tạo mới
- `public/assets/css/lecturer-student-detail.css`
- `public/assets/js/lecturer-student-detail.js`
- `TEACHER_STUDENT_DETAIL_IMPLEMENTATION.md`

## 5. Phân quyền
Mã giảng viên chỉ lấy từ session hiện tại ở controller. Trước khi truy vấn thông tin sinh viên, repository xác minh tồn tại ít nhất một dòng `DANG_KY_THUC_TAP` thỏa `MA_GV` của session và `MA_SV` được yêu cầu. Tất cả truy vấn đăng ký/báo cáo/đánh giá đều giới hạn theo giảng viên hiện tại. Nhật ký được truy vấn theo MA_SV chỉ sau bước xác minh phân công.

## 6. Bảng sử dụng
`SINH_VIEN`, `NGANH`, `SO_YEU_LY_LICH`, `DANG_KY_THUC_TAP`, `DOT_THUC_TAP`, `NAM_HOC`, `TIN_TUYEN_DUNG`, `DOANH_NGHIEP`, `VI_TRI_THUC_TAP`, `GIANG_VIEN`, `CV_SINH_VIEN` (chỉ khi tồn tại), `NHAT_KY_THUC_TAP`, `BAO_CAO_THUC_TAP`, `DANH_GIA_THUC_TAP`.

Không sửa `schema.sql`, `seed.sql`, `verify.sql`; không chạy SQL hoặc migration.

## 7. Giới hạn dữ liệu đã xác nhận trong schema
- `NHAT_KY_THUC_TAP` chỉ có MA_SV, không có MA_DANG_KY/MA_DOT/MA_GV. Vì vậy không thể khẳng định nhật ký thuộc đợt nào; giao diện ghi rõ giới hạn này.
- `SO_YEU_LY_LICH.FILE_CV` là đường dẫn legacy. Không tạo link tải nếu chưa xác minh được file và thư mục lưu hợp lệ.
- Không có bảng nhiệm vụ hay trường phần trăm hoàn thành. Trang chỉ thống kê số bản ghi thực tế.
- `CV_SINH_VIEN` là bảng tùy chọn do migration riêng tạo; trang chỉ truy vấn khi bảng đã tồn tại, không tự chạy migration.

## 8. Kiểm thử
Kiểm tra cú pháp PHP và JavaScript, tham chiếu file CSS/JS, route, query params, tính toàn vẹn ZIP. Môi trường đóng gói không có PDO driver nên chưa thể xác nhận kết nối MySQL, dữ liệu runtime hoặc xem file thực tế qua HTTP. Cần kiểm thử trên XAMPP với `pdo_mysql` được bật.
