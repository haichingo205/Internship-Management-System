# Quản lý đơn ứng tuyển doanh nghiệp — tình trạng hỗ trợ database

## Kết luận sau khi đối chiếu schema

Module `?page=don-ung-tuyen` đã được tích hợp vào front controller và Master Layout. Tuy nhiên, database hiện tại **chưa có nghiệp vụ lưu đơn ứng tuyển trực tiếp vào doanh nghiệp**.

Các bảng liên quan trong `database/schema.sql`:

| Bảng | Cấu trúc thực tế | Giới hạn |
|---|---|---|
| `DANG_KY_THUC_TAP` | `MA_DANG_KY`, `MA_SV`, `MA_TIN`, `MA_DOT`, `MA_GV`, `NGAY_DANG_KY`, `TRANG_THAI`, `NGAY_DUYET`, `GHI_CHU` | Là đăng ký đợt thực tập với Khoa, không phải đơn ứng tuyển doanh nghiệp. |
| `TIN_TUYEN_DUNG` | `MA_TIN`, `MA_DN`, `MA_VI_TRI`, `MA_NGANH`, `MA_DOT`, ... | Có thông tin cơ hội nhưng không lưu sinh viên nào đã gửi CV vào doanh nghiệp. |
| `LICH_PHONG_VAN` | `MA_LICH`, `MA_DN`, `MA_SV`, `THOI_GIAN`, `DIA_DIEM`, `HINH_THUC`, `TRANG_THAI` | Không có `MA_TIN` hoặc `MA_DON`, nên không thể gắn lịch phỏng vấn vào một đơn ứng tuyển cụ thể. |
| `CV_SINH_VIEN` | Được định nghĩa trong `database/migrations/001_create_cv_sinh_vien.sql` | Có CV nhưng chưa có bảng đơn ứng tuyển tham chiếu `MA_CV`. |
| Lịch sử đơn | Không có bảng tương ứng | Không lưu được lịch sử trạng thái của đơn ứng tuyển doanh nghiệp. |

Không có bảng `DON_UNG_TUYEN`, `UNG_TUYEN_DOANH_NGHIEP` hoặc bảng tương đương trong 19 bảng của schema gốc. Vì vậy, module không tạo danh sách giả, không truy vấn `DANG_KY_THUC_TAP` để giả lập đơn ứng tuyển và không cung cấp thao tác rút đơn giả.

## Phạm vi đã triển khai

- Route `?page=don-ung-tuyen`, yêu cầu phiên sinh viên đăng nhập theo cơ chế hiện tại.
- Tái sử dụng Master Layout, sidebar, topbar và breadcrumb.
- Trang giải thích rõ giới hạn dữ liệu, có liên kết đến Cơ hội thực tập và Theo dõi đăng ký.
- Không có truy vấn ghi dữ liệu và không thay đổi schema.
- Bỏ badge số lượng đơn trên sidebar vì trước đây giá trị này có nguy cơ lấy nhầm số đăng ký của Khoa thành số đơn ứng tuyển doanh nghiệp.
- Không thêm JavaScript vì trang hiện không có thao tác tương tác hợp lệ để xử lý; không tạo nút/modal chỉ mang tính trình diễn.

## Đề xuất migration cho giai đoạn tiếp theo

Đây là đề xuất thiết kế, **không phải migration đã chạy**. Cần chủ dự án duyệt nghiệp vụ và trạng thái trước khi tạo file SQL chính thức.

### 1. Bảng `DON_UNG_TUYEN_DOANH_NGHIEP`

Các trường đề xuất:

- `MA_DON` — khóa chính.
- `MA_SV` — FK đến `SINH_VIEN.MA_SV`.
- `MA_TIN` — FK đến `TIN_TUYEN_DUNG.MA_TIN`.
- `MA_CV` — FK đến `CV_SINH_VIEN.MA_CV`.
- `NGAY_NOP` — thời điểm gửi.
- `TRANG_THAI` — trạng thái nghiệp vụ được chủ dự án duyệt.
- `LOI_NHAN` — lời nhắn gửi nhà tuyển dụng, nullable.
- `NGAY_RUT` — thời điểm rút đơn, nullable.
- `CREATED_AT`, `UPDATED_AT`.

Nên có unique key `(MA_SV, MA_TIN)` để tránh nộp trùng cho cùng một tin, cùng các index cho `(MA_SV, NGAY_NOP)` và `(MA_SV, TRANG_THAI)`.

### 2. Bảng `LICH_SU_DON_UNG_TUYEN`

Các trường đề xuất:

- `MA_LICH_SU` — khóa chính.
- `MA_DON` — FK đến `DON_UNG_TUYEN_DOANH_NGHIEP.MA_DON`.
- `TRANG_THAI_CU`, `TRANG_THAI_MOI`.
- `GHI_CHU`, nullable.
- `THOI_DIEM` — thời điểm thay đổi.
- `NGUOI_THUC_HIEN` — tài khoản hoặc vai trò thực hiện thay đổi, cần chốt mô hình FK.

### 3. Liên kết lịch phỏng vấn

Bổ sung `MA_DON` nullable vào `LICH_PHONG_VAN` và FK đến bảng đơn mới, sau khi kiểm tra các lịch hiện có và xác định quy tắc chuyển đổi. Không được tự ghép lịch cũ theo tên doanh nghiệp vì có thể có nhiều đơn cho cùng một doanh nghiệp.

### 4. Điều kiện trước khi triển khai migration

1. Duyệt tên trạng thái và quy tắc chuyển trạng thái.
2. Duyệt chính sách rút đơn và thời điểm được rút.
3. Xác định CV có bắt buộc không và cách lưu phiên bản CV đã gửi.
4. Xác định ai được tạo/cập nhật lịch phỏng vấn và lịch sử.
5. Sao lưu database; chạy migration riêng trong môi trường thử nghiệm.
6. Chỉ sau khi schema được cập nhật mới triển khai danh sách, tìm kiếm, lọc, phân trang, chi tiết và rút đơn.

**Không chạy `schema.sql` hoặc `seed.sql` để bổ sung nghiệp vụ này.**
