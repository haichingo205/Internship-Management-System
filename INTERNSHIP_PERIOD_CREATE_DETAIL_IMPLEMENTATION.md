# Báo cáo triển khai – Tạo mới và chi tiết đợt thực tập

## Phạm vi
Đã bổ sung hai trang riêng cho phân hệ Admin:
- `admin-tao-dot-thuc-tap`: tạo đợt thực tập.
- `admin-chi-tiet-dot-thuc-tap`: xem và cập nhật đợt thực tập.

Trang danh sách hiện có `admin-quan-ly-dot-thuc-tap` được cập nhật để điều hướng đến hai trang riêng.

## Đối chiếu database
- `DOT_THUC_TAP`: `MA_DOT`, `MA_NAM_HOC`, `MA_ADMIN`, `TEN_DOT`, `NGAY_BAT_DAU`, `NGAY_KET_THUC`, `HOC_KY`, `TRANG_THAI`.
- `NAM_HOC`: `MA_NAM_HOC`, `TEN_NAM_HOC`, `TRANG_THAI` và các trường thời gian.
- `TIN_TUYEN_DUNG`: liên kết đợt qua `MA_DOT`.
- `YEU_CAU_THUC_TAP`: liên kết đến `TIN_TUYEN_DUNG` qua `MA_TIN`, không liên kết trực tiếp với `DOT_THUC_TAP`.

Vì vậy phần yêu cầu thực tập được lấy theo chuỗi `DOT_THUC_TAP -> TIN_TUYEN_DUNG -> YEU_CAU_THUC_TAP`. Khi cập nhật, câu lệnh giới hạn theo cả mã yêu cầu và mã đợt để không sửa yêu cầu thuộc đợt khác. Mỗi tin tuyển dụng có thể có nhiều yêu cầu; giao diện hiển thị từng yêu cầu thực tế.

## File tạo mới
- `app/view/admin/internship_period_create.php`
- `app/view/admin/internship_period_detail.php`

## File chỉnh sửa
- `public/index.php`
- `app/data/admin_internship_periods.php`
- `app/view/admin/internship_periods.php`
- `app/view/layout/master_admin.php`
- `public/assets/css/admin-enterprises.css`

## Nghiệp vụ
- Tạo mã đợt tự động theo quy ước ID đang có (`DOT001`, `DOT002`, ...), đồng thời kiểm tra trùng trước khi dùng; có thể nhập mã khác nếu cần.
- Năm học trang tạo chỉ lấy các năm `DANG_HOAT_DONG` hoặc `CHUA_DIEN_RA`; trang chi tiết cho phép hiển thị các năm học hiện có để giữ đúng dữ liệu lịch sử.
- Học kỳ lấy từ các giá trị thực tế đang có trong `DOT_THUC_TAP`.
- Trạng thái sử dụng đúng các giá trị hiện có: `SAP_MO`, `DANG_MO`, `DANG_DIEN_RA`, `DA_KET_THUC`.
- Nếu đã có đăng ký, không cho thay đổi năm học, học kỳ hoặc ngày bắt đầu; các thông tin còn lại được kiểm tra theo validation.
- Không có cột hạn đăng ký riêng, do đó không triển khai gia hạn độc lập.
- Không có bảng yêu cầu thực tập gắn trực tiếp với đợt; các yêu cầu chỉ có thể cập nhật khi truy ngược được qua tin tuyển dụng có `MA_DOT` tương ứng.

## Bảo vệ dữ liệu
`schema.sql`, `seed.sql`, `verify.sql` giữ nguyên byte-for-byte. Không chạy SQL khởi tạo, không thêm bảng/cột, không xóa dữ liệu. Master Admin Layout, Header và cấu trúc Sidebar không bị viết lại; chỉ cập nhật điều kiện active cho menu Quản lý đợt thực tập.

## Kiểm tra
Đã chạy `php -l` thành công trên 6 file PHP được tạo/chỉnh sửa liên quan. Đã kiểm tra ZIP đầu vào và các file SQL bảo vệ. Chưa kiểm thử kết nối MySQL XAMPP, thao tác CRUD trên database thật hoặc responsive bằng trình duyệt.
