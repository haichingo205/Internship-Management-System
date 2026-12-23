# Báo cáo triển khai – Chi tiết và theo dõi thực tập sinh doanh nghiệp

## Source và tài liệu đã đọc
- Tiếp tục từ `TieuLuan_EnterpriseInterviewManagement_Reviewed.zip`.
- `PROJECT_CONTEXT.md`.
- `public/index.php`, `public/web.php`, `app/helpers.php`.
- `app/view/layout/master_enterprise.php`.
- `app/data/enterprise_applications.php`, `app/view/enterprise/applications.php`.
- `app/data/student_report_management.php`, `app/view/student/report_management.php`.
- `app/data/student_internship_information.php`.
- `database/schema.sql`, `database/seed.sql`.
- Hai file Stitch: `enterprise_intern_detail_chi_ti_t_th_c_t_p_sinh/code.html` và `enterprise_intern_progress_theo_d_i_th_c_t_p_sinh/code.html`.

## Quan hệ dữ liệu xác minh
- `DANG_KY_THUC_TAP.MA_TIN` → `TIN_TUYEN_DUNG.MA_TIN`.
- `TIN_TUYEN_DUNG.MA_DN` → `DOANH_NGHIEP.MA_DN`.
- `DANG_KY_THUC_TAP.MA_SV` → `SINH_VIEN.MA_SV`.
- `DANG_KY_THUC_TAP.MA_DOT` → `DOT_THUC_TAP.MA_DOT`.
- `BAO_CAO_THUC_TAP.MA_DANG_KY` → `DANG_KY_THUC_TAP.MA_DANG_KY`.
- `DANH_GIA_THUC_TAP.MA_BC` → `BAO_CAO_THUC_TAP.MA_BC`.
- `NHAT_KY_THUC_TAP.MA_SV` → `SINH_VIEN.MA_SV` (không có MA_DANG_KY).

Chỉ hiển thị các đăng ký có trạng thái chính thức: `DA_TIEP_NHAN`, `DANG_THUC_TAP`, `HOAN_THANH`. Truy vấn luôn giới hạn doanh nghiệp qua `TIN_TUYEN_DUNG.MA_DN = MA_DN` của session đã xác thực.

## File tạo mới
- `app/data/enterprise_internship.php`
- `app/view/enterprise/intern_detail.php`
- `app/view/enterprise/intern_progress.php`


## File chỉnh sửa
- `public/index.php`: thêm hai trang và endpoint phục vụ file báo cáo có xác minh quyền doanh nghiệp.
- `app/view/enterprise/applications.php`: thêm liên kết Chi tiết thực tập cho hồ sơ đã tiếp nhận/đang thực tập/hoàn thành.
- `public/assets/css/enterprise-recruitment.css`: bổ sung style chi tiết và theo dõi thực tập sinh (đồng bộ CSS hiện tại).
- `public/assets/js/enterprise-recruitment.js`: bổ sung chuyển tab và mở tab báo cáo từ liên kết.

## Route
- `?page=dn-chi-tiet-thuc-tap-sinh&ma_dang_ky=...`
- `?page=dn-theo-doi-thuc-tap&ma_dang_ky=...`
- `?page=dn-xem-bao-cao-thuc-tap&ma_bc=...` (endpoint kiểm tra quyền và file, không render layout)

## Chức năng
- Thông tin sinh viên và hồ sơ đăng ký thực tập.
- Phân biệt trạng thái đăng ký theo các giá trị schema: Đã tiếp nhận, Đang thực tập, Hoàn thành.
- Tab báo cáo và đánh giá lấy dữ liệu theo MA_DANG_KY → MA_BC.
- Xem PDF trực tiếp; tải DOCX; xác minh quyền sở hữu qua doanh nghiệp, giới hạn đường dẫn trong `storage/reports/{MA_SV}`, kiểm tra tệp tồn tại và MIME/signature.
- Trang theo dõi hiển thị số báo cáo thực tế đã ghi nhận và timeline từ ngày duyệt, ngày bắt đầu/kết thúc đợt, báo cáo và đánh giá.
- Điều hướng từ danh sách hồ sơ ứng tuyển hiện có tới Chi tiết thực tập khi trạng thái là hồ sơ chính thức.
- Dùng Master Layout doanh nghiệp hiện tại, không viết lại Sidebar/Topbar.

## Giới hạn database được giữ nguyên
- Không có bảng/danh mục báo cáo bắt buộc, không có tổng số báo cáo phải nộp, không có hạn nộp báo cáo riêng. Vì vậy không tính tỷ lệ hoàn thành, không tạo báo cáo chưa nộp và không tự suy ra deadline.
- `NHAT_KY_THUC_TAP` chỉ gắn MA_SV; không đưa nhật ký vào timeline của một MA_DANG_KY cụ thể để tránh trộn dữ liệu giữa nhiều doanh nghiệp/đợt.
- Trạng thái thực tập độc lập không có; trang dùng đúng `DANG_KY_THUC_TAP.TRANG_THAI`, không đặt tên thành trường trạng thái riêng.
- Seed file có một số đường dẫn dạng `/uploads/reports/...`; endpoint chỉ phục vụ tệp nằm trong vùng an toàn `storage/reports/{MA_SV}` tương thích với cơ chế lưu file hiện tại. Đường dẫn ngoài vùng này được hiển thị là không thể truy cập, không phát tán đường dẫn nội bộ.
- Không thay đổi `schema.sql`, `seed.sql`, `verify.sql`; không tạo bảng/cột/migration.

## Kiểm thử
- PHP syntax lint toàn bộ project.
- JavaScript syntax check.
- Chưa kết nối MySQL thực tế và chưa kiểm thử trên trình duyệt/XAMPP trong môi trường này.
