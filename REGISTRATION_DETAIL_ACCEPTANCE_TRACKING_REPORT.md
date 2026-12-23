# BÁO CÁO TRIỂN KHAI – CHI TIẾT ĐƠN ĐĂNG KÝ & THEO DÕI TIẾP NHẬN

## 1. Phân tích database

| Nghiệp vụ | Bảng/cột | Kết luận |
|---|---|---|
| Đơn đăng ký | `DANG_KY_THUC_TAP.MA_DANG_KY, MA_SV, MA_TIN, MA_DOT, NGAY_DANG_KY, TRANG_THAI, NGAY_DUYET, GHI_CHU` | Có |
| Sinh viên | `SINH_VIEN.MA_SV, HO_TEN, LOP, MA_NGANH, EMAIL, SDT` | Có |
| Ngành | `NGANH.MA_NGANH, TEN_NGANH` | Có |
| Đợt thực tập | `DOT_THUC_TAP.MA_DOT, TEN_DOT, HOC_KY` và `NAM_HOC` | Có |
| Doanh nghiệp đăng tin | `TIN_TUYEN_DUNG.MA_DN` → `DOANH_NGHIEP.MA_DN, TEN_DN` | Có, nhưng chỉ xác định doanh nghiệp đăng tin |
| Trạng thái tiếp nhận độc lập | Không có cột/bảng tiếp nhận riêng trong schema | Không hỗ trợ |
| Thông báo nội bộ | `THONG_BAO.MA_TB, MA_SV, TIEU_DE, NOI_DUNG, NGAY_GUI, LOAI_TB` | Có |
| Người duyệt/lịch sử duyệt | Không có cột người duyệt hoặc bảng lịch sử xử lý tương ứng trong schema được kiểm tra | Không hỗ trợ |

### Phân biệt trạng thái

- Duyệt đơn: `CHO_DUYET` → `DA_DUYET` hoặc `TU_CHOI`.
- Các trạng thái `DA_TIEP_NHAN`, `DANG_THUC_TAP`, `HOAN_THANH` là các trạng thái tiến trình hiện có, được dùng làm chỉ báo hồ sơ đã tiếp nhận/đang thực tập/hoàn thành.
- `DA_DUYET` được hiển thị là đang chờ doanh nghiệp phản hồi.
- `TU_CHOI` được hiển thị là chưa có nơi thực tập do đơn bị từ chối.
- Đây không phải trạng thái tiếp nhận độc lập do doanh nghiệp xác nhận. Không có dữ liệu đủ để khẳng định riêng trạng thái đó.

## 2. File tạo/sửa

| Đường dẫn | Thao tác | Mục đích |
|---|---|---|
| `app/data/admin_registration_monitoring.php` | Sửa | Bổ sung truy vấn thống kê, thống kê theo đợt, danh sách hồ sơ theo dõi và lưu thông báo nội bộ |
| `app/view/admin/registration_detail.php` | Sửa | Hoàn thiện chi tiết đơn, thông tin sinh viên, ghi chú, trạng thái tiến trình và thao tác duyệt/từ chối |
| `app/view/admin/acceptance_tracking.php` | Tạo | Dashboard theo dõi tiếp nhận, KPI, thống kê theo đợt, danh sách hồ sơ và modal gửi thông báo |
| `public/index.php` | Sửa | Thêm route theo dõi tiếp nhận và POST gửi thông báo, dùng xác thực Admin/CSRF hiện tại |
| `app/view/layout/master_admin.php` | Sửa | Thêm liên kết Sidebar và active menu cho trang theo dõi tiếp nhận; dùng layout hiện tại |
| `public/assets/css/admin-enterprises.css` | Sửa | Bổ sung style responsive cho hai trang |

## 3. Chức năng triển khai

- Chi tiết đơn đăng ký lấy dữ liệu từ database hiện tại.
- Duyệt/từ chối chỉ cho đơn `CHO_DUYET`, dùng UPDATE có điều kiện để tránh xử lý đồng thời.
- Không tự thay đổi trạng thái tiếp nhận khi Admin duyệt đơn.
- Dashboard thống kê số sinh viên duy nhất theo đơn gần nhất để tránh một sinh viên bị đếm trùng giữa các KPI.
- Thống kê theo từng đợt dùng `COUNT(DISTINCT MA_SV)`.
- Bảng hiển thị các hồ sơ gần đây và doanh nghiệp đăng tin tuyển dụng.
- Gửi thông báo nội bộ bằng INSERT vào `THONG_BAO`, chỉ báo thành công sau khi INSERT thành công.
- Route mới: `?page=admin-theo-doi-tiep-nhan`.
- Nút xem chi tiết từ bảng theo dõi dẫn đến trang chi tiết sinh viên hiện có.

## 4. Giới hạn

- Chưa thể thống kê độc lập “doanh nghiệp đã xác nhận tiếp nhận”, “chưa có nơi thực tập” và “đang chờ phản hồi” theo đúng nghĩa nghiệp vụ độc lập, vì database hiện tại không có bảng/cột xác nhận tiếp nhận riêng. UI dùng trạng thái tiến trình hiện hữu làm chỉ báo và công khai giới hạn này.
- Doanh nghiệp hiển thị trên trang là doanh nghiệp gắn với tin tuyển dụng của đơn, không phải bằng chứng doanh nghiệp đã nhận sinh viên.
- Không có trường người duyệt hoặc bảng lịch sử duyệt trong schema hiện tại.
- Thông báo được lưu nội bộ trong `THONG_BAO`; không gửi email hoặc dịch vụ ngoài.

## 5. Bảo toàn dữ liệu và kiểm thử

- Không thay đổi `database/schema.sql`, `database/seed.sql`, `database/verify.sql`.
- Không chạy SQL trên database thật.
- Đã chạy kiểm tra cú pháp PHP cho các file PHP được chỉnh sửa.
- Chưa kiểm thử end-to-end trên XAMPP/MySQL đang chạy hoặc kiểm tra trực quan trên trình duyệt.
