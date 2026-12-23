# IMPLEMENTATION REPORT — ADMIN REPORT DETAIL & SYSTEM-WIDE ANALYTICS

## 1. Phạm vi triển khai

Triển khai trên source UniIntern hiện tại. Không tạo project mới, không thay đổi kiến trúc tổng thể, không sửa Master Layout/Header/Sidebar về cấu trúc. Chỉ bổ sung link menu, route và CSS riêng cho trang thống kê.

## 2. Đối chiếu database

| Nghiệp vụ | Bảng / cột thực tế | Cách sử dụng / giới hạn |
|---|---|---|
| Báo cáo | `BAO_CAO_THUC_TAP`: `MA_BC`, `MA_DANG_KY`, `TIEU_DE`, `NOI_DUNG`, `FILE_DINH_KEM`, `NGAY_NOP`, `TRANG_THAI` | Chi tiết báo cáo theo `MA_BC` |
| Đơn và sinh viên | `DANG_KY_THUC_TAP`: `MA_DANG_KY`, `MA_SV`, `MA_TIN`, `MA_DOT`, `MA_GV`, `TRANG_THAI`; `SINH_VIEN`: `MA_SV`, `HO_TEN`, `LOP`, `MA_NGANH` | JOIN báo cáo → đơn → sinh viên |
| Đợt / năm học | `DOT_THUC_TAP`: `MA_DOT`, `TEN_DOT`, `HOC_KY`, `MA_NAM_HOC`, ngày; `NAM_HOC`: `MA_NAM_HOC`, `TEN_NAM_HOC` | Lấy bộ lọc và tổng hợp theo đợt |
| Ngành | `NGANH`: `MA_NGANH`, `TEN_NGANH` | Bộ lọc và biểu đồ ngành |
| Giảng viên | `GIANG_VIEN`: `MA_GV`, `HO_TEN`, `HOC_VI` | Lấy giảng viên từ `DANG_KY_THUC_TAP.MA_GV` |
| Đánh giá | `DANH_GIA_THUC_TAP`: `MA_BC`, `MA_GV`, `DIEM`, `NHAN_XET`, `NGAY_DANH_GIA`, `TRANG_THAI` | Chỉ đọc. Điểm trung bình tính từ đánh giá `DA_CONG_BO`; trạng thái báo cáo `DA_CHAM` cũng được tính là đã đánh giá |
| Nhật ký | `NHAT_KY_THUC_TAP`: `MA_NK`, `MA_SV`, `NGAY`, `NOI_DUNG`, `TIEN_DO`, `TRANG_THAI_DUYET` | Lấy 2 nhật ký mới nhất của sinh viên. Bảng không có `MA_DOT` hoặc `MA_DANG_KY`, nên không thể xác minh nhật ký thuộc riêng đợt đang xem |
| File báo cáo | `BAO_CAO_THUC_TAP.FILE_DINH_KEM`; thư mục `storage/reports/{MA_SV}/` | Kiểm tra đường dẫn thực tế, thư mục sinh viên, phần mở rộng PDF/DOCX và quyền Admin trước khi stream |
| Doanh nghiệp | `DOANH_NGHIEP` | Có thể đếm tổng doanh nghiệp; không có cột trạng thái xét duyệt trong bảng |
| Tuyển dụng | `TIN_TUYEN_DUNG`: `MA_TIN`, `MA_DN`, `MA_NGANH`, `MA_DOT`, `NGAY_DANG`; `DANG_KY_THUC_TAP` | Số đơn ứng tuyển được tính bằng số bản ghi đơn gắn với tin. Không có bảng hồ sơ ứng tuyển độc lập trong schema |

## 3. Công thức và phạm vi KPI

### Sinh viên
- Tổng số sinh viên: `COUNT(DISTINCT SINH_VIEN.MA_SV)`, áp dụng lọc ngành nếu có. Không lọc theo đợt/năm học vì bảng sinh viên không có khóa liên kết trực tiếp với đợt/năm học.
- Đã đăng ký: số sinh viên duy nhất có đơn trong phạm vi đợt/năm học/học kỳ/ngành/ngày đăng ký. Chọn một đơn đại diện cho mỗi sinh viên/đợt theo thứ tự tiến trình và thời gian cập nhật để tránh đếm trùng.
- Đã tiếp nhận: đếm sinh viên duy nhất có trạng thái đơn `DA_TIEP_NHAN`, `DANG_THUC_TAP`, `HOAN_THANH`.
- Chưa ghi nhận tiếp nhận: đếm trạng thái `DA_DUYET`, `DA_PHONG_VAN`. Đây là suy luận từ tiến trình đơn, không phải xác nhận độc lập của doanh nghiệp.
- Hoàn thành: trạng thái `HOAN_THANH`.

### Doanh nghiệp
- Tổng doanh nghiệp: `COUNT(*)` từ `DOANH_NGHIEP`.
- Đã duyệt / chờ duyệt / từ chối: không thể tính vì schema hiện tại không có trạng thái xét duyệt doanh nghiệp trong bảng này. Giao diện hiển thị `—`, không tạo số liệu thay thế.

### Tuyển dụng & tiếp nhận
- Tin tuyển dụng: số `MA_TIN` duy nhất từ `TIN_TUYEN_DUNG`.
- Hồ sơ ứng tuyển: số `MA_DANG_KY` duy nhất từ `DANG_KY_THUC_TAP` gắn với tin tuyển dụng.
- Sinh viên tiếp nhận: số sinh viên duy nhất ở tiến trình tiếp nhận trở đi.
- Tỷ lệ đơn được tiếp nhận: số đơn ở tiến trình `DA_TIEP_NHAN` / `DANG_THUC_TAP` / `HOAN_THANH` chia tổng số đơn ứng tuyển trong phạm vi, nhân 100. Tỷ lệ dùng đơn làm tử số và mẫu số; KPI số sinh viên tiếp nhận được hiển thị riêng.

### Báo cáo
- Tổng số báo cáo: số bản ghi `BAO_CAO_THUC_TAP`.
- Đã nộp: số bản ghi báo cáo hiện có.
- Chưa nộp: hiển thị `—`, vì không có dữ liệu độc lập xác định toàn bộ sinh viên có nghĩa vụ nộp báo cáo theo kỳ.
- Đã đánh giá: báo cáo có trạng thái `DA_CHAM` hoặc có đánh giá `DA_CONG_BO`.
- Điểm trung bình: `AVG(DANH_GIA_THUC_TAP.DIEM)` chỉ với đánh giá `DA_CONG_BO`.
- Ngày lọc của nhóm báo cáo: `BAO_CAO_THUC_TAP.NGAY_NOP`.

### Biểu đồ
- Theo ngành: số sinh viên duy nhất theo ngành và phạm vi đợt/năm học/học kỳ/ngày đăng ký.
- Theo tuần: số báo cáo thực tế theo tuần ISO, dựa trên `NGAY_NOP`. Không tính tỷ lệ tích lũy vì thiếu mẫu số sinh viên phải nộp theo từng tuần.
- Tiếp nhận: nhóm trạng thái tiến trình đơn như quy tắc trên.
- Giảng viên: số sinh viên duy nhất có `MA_GV` trong đơn đại diện của từng sinh viên/đợt.
- Theo đợt: số sinh viên đăng ký duy nhất, số sinh viên có tiến trình tiếp nhận trở đi, số báo cáo đã nộp.

## 4. File đã tạo / chỉnh sửa

| Đường dẫn | Thao tác | Mục đích |
|---|---|---|
| `app/data/admin_analytics.php` | Tạo | Truy vấn bộ lọc, KPI, biểu đồ và bảng tổng hợp |
| `app/view/admin/admin_analytics.php` | Tạo | Giao diện thống kê toàn hệ thống, biểu đồ, modal thử nghiệm |
| `public/assets/css/admin-analytics.css` | Tạo | CSS riêng, responsive, không ghi đè CSS toàn cục |
| `app/data/admin_students_reports.php` | Sửa | Bổ sung 2 nhật ký gần nhất và resolve file an toàn |
| `app/view/admin/report_detail.php` | Sửa | Hiển thị nhật ký, link xem/tải file hợp lệ, chỉ đọc đánh giá |
| `public/index.php` | Sửa | Route analytics và stream file báo cáo an toàn |
| `app/view/layout/master_admin.php` | Sửa | Thêm link menu thống kê và nạp CSS trang mới |

## 5. Bảo mật và giới hạn kiểm thử

- Route thuộc nhóm Admin đã xác thực theo cơ chế hiện tại.
- Tải/xem file chỉ theo ID báo cáo đã truy vấn, đường dẫn phải nằm trong `storage/reports/{MA_SV}/`, file phải tồn tại và có phần mở rộng PDF/DOCX.
- Trang Admin chỉ đọc nội dung và kết quả đánh giá; không có thao tác chấm điểm.
- Nút xuất báo cáo vẫn ở chế độ thử nghiệm; không tạo file giả và không báo xuất thành công.
- Đã chạy `php -l` trên các file PHP thay đổi.
- Không có dịch vụ MySQL/PDO MySQL trong môi trường kiểm tra hiện tại, vì vậy chưa thể chạy truy vấn end-to-end trên DB.
- Chưa kiểm tra trực quan bằng trình duyệt hoặc XAMPP.
- `database/schema.sql`, `database/seed.sql`, `database/verify.sql` không được chỉnh sửa.
