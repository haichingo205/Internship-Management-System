# Báo cáo triển khai – Điều khiển đăng ký & Giám sát đơn đăng ký

## 1. Các trang
- `admin-dieu-khien-dang-ky&id=<MA_DOT>`: thông tin đợt, tổng số đơn, mở/đóng và quản lý hạn nộp của các tin tuyển dụng thuộc đợt.
- `admin-giam-sat-don-dang-ky`: tìm kiếm, lọc kết hợp, phân trang và thao tác duyệt/từ chối.
- `admin-chi-tiet-don-dang-ky&id=<MA_DANG_KY>`: xem chi tiết hồ sơ.

## 2. Đối chiếu schema đã xác minh
- `DANG_KY_THUC_TAP`: `MA_DANG_KY`, `MA_SV`, `MA_TIN`, `MA_DOT`, `NGAY_DANG_KY`, `TRANG_THAI`, `NGAY_DUYET`, `GHI_CHU`.
- `SINH_VIEN`: `MA_SV`, `HO_TEN`, `LOP`, `MA_NGANH`, email, điện thoại.
- `NGANH`: `MA_NGANH`, `TEN_NGANH`.
- `DOT_THUC_TAP`: `MA_DOT`, `TEN_DOT`, `HOC_KY`, `MA_NAM_HOC`, ngày bắt đầu/kết thúc và `TRANG_THAI`.
- `NAM_HOC`: `MA_NAM_HOC`, `TEN_NAM_HOC`.
- `TIN_TUYEN_DUNG`: `MA_TIN`, `MA_DOT`, `TIEU_DE`, `HAN_NOP`, `TRANG_THAI`.
- `DOANH_NGHIEP`: lấy tên doanh nghiệp liên kết với tin.

`DANG_KY_THUC_TAP.TRANG_THAI` có các giá trị `CHO_DUYET`, `DA_DUYET`, `TU_CHOI`, `DA_PHONG_VAN`, `DA_TIEP_NHAN`, `DANG_THUC_TAP`, `HOAN_THANH`. Hai thao tác Admin chỉ chuyển `CHO_DUYET` sang `DA_DUYET` hoặc `TU_CHOI`, có điều kiện trạng thái trong UPDATE để ngăn xử lý đồng thời. Không cập nhật `MA_GV`, không xóa đơn, không thay đổi tiến độ sau khi đơn đã qua bước duyệt.

Lưu ý: schema dùng chung một cột trạng thái cho các bước xử lý/tiếp nhận theo chuỗi nghiệp vụ. Code giới hạn quyền thao tác Admin ở hai trạng thái quyết định ban đầu và không tự chuyển trạng thái tiếp nhận của doanh nghiệp.

## 3. Điều khiển đợt và hạn đăng ký
- `DOT_THUC_TAP.TRANG_THAI='DANG_MO'` là điều kiện mở đăng ký được kiểm tra trong luồng sinh viên hiện tại.
- Đóng đăng ký chuyển `DANG_MO` về `SAP_MO`; mở lại chuyển `SAP_MO` về `DANG_MO` nếu ngày kết thúc chưa qua. Không cho mở/đóng đợt `DANG_DIEN_RA` hoặc `DA_KET_THUC`.
- Không xóa hoặc sửa đơn cũ.
- Không có hạn đăng ký chung trong `DOT_THUC_TAP`. `TIN_TUYEN_DUNG.HAN_NOP` là hạn theo từng tin tuyển dụng. Trang điều khiển hiển thị và cho cập nhật riêng từng tin thuộc đợt; không lấy ngày kết thúc thực tập làm hạn nộp.

## 4. File tạo mới
- `app/data/admin_registration_monitoring.php`
- `app/view/admin/registration_control.php`
- `app/view/admin/admin_registrations.php`
- `app/view/admin/registration_detail.php`

## 5. File chỉnh sửa
- `public/index.php`
- `app/view/layout/master_admin.php`
- `app/view/admin/internship_periods.php`
- `public/assets/css/admin-enterprises.css`

## 6. Bảo mật
- Trang nằm trong Admin route guard hiện tại.
- Thao tác ghi dùng POST và CSRF.
- Truy vấn đầu vào dùng PDO prepared statements.
- Duyệt/từ chối chỉ thực hiện khi trạng thái vẫn là `CHO_DUYET`.
- Hạn gia hạn chỉ cập nhật tin tuyển dụng thuộc đúng `MA_DOT`.
- Không lưu lý do từ chối vào `GHI_CHU`, vì cột này chưa được xác định là trường lý do từ chối và có thể đang chứa nội dung khác.

## 7. Kiểm tra
- PHP syntax: các file controller, repository, view và layout liên quan đã qua `php -l`.
- ZIP đầu vào và ZIP đầu ra được kiểm tra toàn vẹn.
- `database/schema.sql`, `database/seed.sql`, `database/verify.sql` giữ nguyên byte-for-byte.
- Không chạy SQL khởi tạo, không thêm bảng/cột, không xóa dữ liệu.
- Chưa kiểm thử trên MySQL XAMPP thực tế, chưa chạy test end-to-end trên trình duyệt và chưa xác nhận responsive trực quan.
