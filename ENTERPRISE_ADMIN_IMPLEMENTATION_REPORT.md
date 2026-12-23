# Báo cáo triển khai quản lý doanh nghiệp (Admin)

## Đã triển khai
- Route danh sách: `admin-quan-ly-doanh-nghiep`.
- Route chi tiết: `admin-chi-tiet-doanh-nghiep&id=<MA_DN>`.
- Danh sách doanh nghiệp đọc từ `DOANH_NGHIEP` kết hợp `TAI_KHOAN`, có tìm kiếm mã/tên/email/số điện thoại, lọc lĩnh vực và trạng thái tài khoản, phân trang SQL.
- Chi tiết đọc thông tin hồ sơ, tin tuyển dụng/vị trí và danh sách sinh viên đã được doanh nghiệp tiếp nhận.
- Duyệt hồ sơ chờ kích hoạt qua POST, CSRF, kiểm tra vai trò Admin và cập nhật có điều kiện trong transaction.
- Sidebar Admin kích hoạt liên kết danh sách doanh nghiệp; sử dụng nguyên Master Admin Layout/Header/Sidebar.

## Mapping trạng thái theo schema hiện có
`DOANH_NGHIEP` không có cột trạng thái. Trạng thái đang dùng là `TAI_KHOAN.TRANG_THAI`:
- `CHO_KICH_HOAT`: Chờ duyệt/kích hoạt.
- `HOAT_DONG`: Đã duyệt/kích hoạt.
- `KHOA`: Tài khoản đã khóa; không đồng nghĩa với hồ sơ bị từ chối.

Do schema không có trạng thái từ chối hồ sơ doanh nghiệp, thao tác từ chối bị chặn và giải thích rõ. Không chuyển `KHOA` thành trạng thái từ chối.

## Quan hệ dữ liệu
- Doanh nghiệp – tin tuyển dụng: `TIN_TUYEN_DUNG.MA_DN`.
- Tin tuyển dụng – vị trí: `TIN_TUYEN_DUNG.MA_VI_TRI` → `VI_TRI_THUC_TAP.MA_VI_TRI`.
- Doanh nghiệp – sinh viên: `DOANH_NGHIEP` → `TIN_TUYEN_DUNG` → `DANG_KY_THUC_TAP` → `SINH_VIEN`, kèm `DOT_THUC_TAP`.
- Sinh viên liên kết được tính ở trạng thái `DA_TIEP_NHAN`, `DANG_THUC_TAP`, `HOAN_THANH`; mỗi mã sinh viên chỉ hiển thị một lần theo đăng ký gần nhất.

## Giới hạn xóa
Schema không có xóa mềm cho doanh nghiệp. `DOANH_NGHIEP.MA_TK` liên kết 1-1 tới tài khoản và hệ thống chưa có quy tắc xóa tài khoản khi xóa hồ sơ doanh nghiệp. Ngoài ra doanh nghiệp có thể được tham chiếu bởi tin tuyển dụng, lịch phỏng vấn và thông báo. Vì vậy nút xóa được vô hiệu hóa; backend cũng từ chối thao tác xóa sau khi kiểm tra các quan hệ, tránh xóa dây chuyền hoặc để lại tài khoản mồ côi.

## File tạo mới
- `app/data/admin_enterprises.php`
- `app/view/admin/enterprises.php`
- `app/view/admin/enterprise_detail.php`
- `public/assets/css/admin-enterprises.css`
- `ENTERPRISE_ADMIN_IMPLEMENTATION_REPORT.md`

## File chỉnh sửa
- `public/index.php`
- `app/view/layout/master_admin.php`

## Database
Đọc: `DOANH_NGHIEP`, `TAI_KHOAN`, `TIN_TUYEN_DUNG`, `VI_TRI_THUC_TAP`, `DANG_KY_THUC_TAP`, `SINH_VIEN`, `DOT_THUC_TAP`, `LICH_PHONG_VAN`, `THONG_BAO`.
Cập nhật: `TAI_KHOAN.TRANG_THAI` chỉ trong luồng duyệt hợp lệ (`CHO_KICH_HOAT` → `HOAT_DONG`). Không thay đổi schema, không chạy SQL khởi tạo và không chỉnh sửa dữ liệu trực tiếp.

## Kiểm thử
- Đã kiểm tra cú pháp PHP các file triển khai.
- Đã kiểm tra tính toàn vẹn ZIP và đối chiếu ba file SQL schema/seed/verify không thay đổi.
- Chưa kết nối MySQL XAMPP và chưa kiểm tra giao diện trên trình duyệt trong môi trường này.
