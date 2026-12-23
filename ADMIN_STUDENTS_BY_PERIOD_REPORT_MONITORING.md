# Báo cáo triển khai: Sinh viên theo đợt & Giám sát báo cáo

## 1. Database được sử dụng

- `SINH_VIEN`: `MA_SV`, `HO_TEN`, `LOP`, `KHOA_HOC`, `MA_NGANH`.
- `NGANH`: `MA_NGANH`, `TEN_NGANH`.
- `DOT_THUC_TAP`: `MA_DOT`, `MA_NAM_HOC`, `TEN_DOT`, `HOC_KY`, `NGAY_BAT_DAU`.
- `NAM_HOC`: `MA_NAM_HOC`, `TEN_NAM_HOC`.
- `DANG_KY_THUC_TAP`: `MA_DANG_KY`, `MA_SV`, `MA_DOT`, `MA_TIN`, `MA_GV`, `TRANG_THAI`, `NGAY_DANG_KY`, `UPDATED_AT`.
- `GIANG_VIEN`: `MA_GV`, `HO_TEN`, `HOC_VI`.
- `TIN_TUYEN_DUNG` và `DOANH_NGHIEP`: lấy doanh nghiệp của tin tuyển dụng gắn với đơn; chỉ hiển thị khi tiến trình là `DA_TIEP_NHAN`, `DANG_THUC_TAP` hoặc `HOAN_THANH`.
- `BAO_CAO_THUC_TAP`: `MA_BC`, `MA_DANG_KY`, `TIEU_DE`, `NOI_DUNG`, `FILE_DINH_KEM`, `NGAY_NOP`, `TRANG_THAI`.
- `DANH_GIA_THUC_TAP`: `MA_BC`, `MA_GV`, `DIEM`, `NHAN_XET`, `NGAY_DANH_GIA`, `TRANG_THAI`.

Không có bảng phân công giảng viên riêng trong schema này: `DANG_KY_THUC_TAP.MA_GV` là liên kết hướng dẫn theo từng đơn/đợt. Không có trạng thái thực tập độc lập; tiến trình trong `DANG_KY_THUC_TAP.TRANG_THAI` được hiển thị đúng theo giá trị hiện hữu, không tạo trạng thái mới.

## 2. Quy tắc dữ liệu

- Trang sinh viên theo đợt đếm mỗi `MA_SV` một lần trong mỗi `MA_DOT`. Nếu có nhiều đơn của cùng sinh viên trong một đợt, bản ghi có tiến trình cao hơn được ưu tiên; nếu cùng mức thì lấy bản ghi cập nhật gần nhất.
- Giảng viên lấy từ `DANG_KY_THUC_TAP.MA_GV` theo đúng đơn được chọn.
- Doanh nghiệp lấy qua `DANG_KY_THUC_TAP.MA_TIN -> TIN_TUYEN_DUNG.MA_DN -> DOANH_NGHIEP.MA_DN`; không suy ra đã tiếp nhận chỉ từ việc có tin tuyển dụng.
- Nhóm sinh viên thuộc phạm vi nộp báo cáo được xác định theo trạng thái `DA_TIEP_NHAN`, `DANG_THUC_TAP`, `HOAN_THANH`.
- Tổng số báo cáo: số bản ghi `BAO_CAO_THUC_TAP` thuộc nhóm đủ điều kiện.
- Đã nộp: số hồ sơ thực tập duy nhất có ít nhất một báo cáo.
- Chưa nộp: số hồ sơ thực tập đủ điều kiện nhưng không có bản ghi báo cáo.
- Đã đánh giá: số báo cáo có ít nhất một đánh giá `DA_CONG_BO`.
- Nếu một hồ sơ có nhiều báo cáo, danh sách thể hiện từng báo cáo; hồ sơ chưa nộp chỉ xuất hiện khi chưa có bất kỳ báo cáo nào.

## 3. File tạo/sửa

| Đường dẫn | Thao tác | Mục đích |
|---|---|---|
| `app/data/admin_students_reports.php` | Tạo | Truy vấn, lọc, phân trang, thống kê, chi tiết |
| `app/view/admin/students_by_period.php` | Tạo | Trang sinh viên theo đợt |
| `app/view/admin/admin_reports.php` | Tạo | Trang giám sát báo cáo |
| `app/view/admin/report_detail.php` | Tạo | Chi tiết báo cáo |
| `public/index.php` | Sửa | Bổ sung route Admin và backend dữ liệu |
| `app/view/layout/master_admin.php` | Sửa | Menu active, link menu và nạp CSS riêng |
| `public/assets/css/admin-students-reports.css` | Tạo | Giao diện responsive, phạm vi CSS riêng |

## 4. Giới hạn

- Schema không có trạng thái thực tập riêng; trang sinh viên theo đợt dùng trạng thái tiến trình đơn hiện có và ghi rõ đây không phải trường trạng thái thực tập độc lập.
- Doanh nghiệp chỉ xác định được từ tin tuyển dụng liên kết với đơn đã ở trạng thái tiếp nhận/trở đi; không có bảng xác nhận tiếp nhận riêng.
- Báo cáo chưa nộp chỉ được tính cho hồ sơ có trạng thái tiếp nhận/trở đi, là phạm vi có thể xác định từ nghiệp vụ hiện tại. Schema không có lịch nộp báo cáo riêng theo từng đợt.
- Tệp báo cáo hiển thị tên tệp đã lưu; chức năng tải tệp từ cổng Admin chưa được bổ sung trong lượt này.

## 5. Kiểm thử

- `php -l` được chạy cho các file PHP tạo/sửa.
- Đối chiếu hash cho `database/schema.sql`, `database/seed.sql`, `database/verify.sql`; các file SQL không bị chỉnh sửa.
- Không chạy SQL, không kết nối/ghi dữ liệu MySQL thật và chưa kiểm thử trực tiếp trên trình duyệt/XAMPP.
