# Module Lịch phỏng vấn – Sinh viên

## Route
- `?page=lich-phong-van` – danh sách lịch, 10 bản ghi/trang.
- `?page=lich-phong-van&view=calendar&month=12&year=2026` – lịch tháng.
- Có thể truyền `id=MA_LICH` để mở chi tiết lịch nếu lịch thuộc sinh viên đang đăng nhập.

## Nguồn dữ liệu
Module sử dụng bảng `LICH_PHONG_VAN` và `DOANH_NGHIEP`:
- `LICH_PHONG_VAN`: `MA_LICH`, `MA_DN`, `MA_SV`, `THOI_GIAN`, `DIA_DIEM`, `HINH_THUC`, `TRANG_THAI`.
- `DOANH_NGHIEP`: `MA_DN`, `TEN_DN`.

Tất cả truy vấn đều ràng buộc `LICH_PHONG_VAN.MA_SV` với mã sinh viên lấy từ `$_SESSION['auth_user']['ma_sv']`. Chi tiết lịch cũng kiểm tra đồng thời mã lịch và mã sinh viên; không tiết lộ lịch thuộc tài khoản khác.

### Trạng thái
Trang hiển thị các trạng thái được định nghĩa trong dữ liệu nghiệp vụ: `CHO_PHONG_VAN`, `DA_PHONG_VAN`, `DAT`, `KHONG_DAT`. Lịch `HUY` bị loại khỏi danh sách và lịch tháng. `CHO_PHONG_VAN` được xếp vào lịch chờ phỏng vấn; `DA_PHONG_VAN`, `DAT`, `KHONG_DAT` được xếp vào nhóm đã có kết quả/trạng thái sau phỏng vấn.

Schema chưa có cột riêng thể hiện thời điểm doanh nghiệp xác nhận. Vì vậy module chỉ có thể dựa vào bản ghi lịch và trạng thái hiện lưu, không khẳng định có dấu xác nhận riêng.

## Giới hạn do schema
`LICH_PHONG_VAN` không có:
- Mã tin tuyển dụng / mã đơn ứng tuyển, nên không thể xác định chính xác vị trí ứng tuyển liên quan.
- Giờ kết thúc, nên chỉ hiển thị giờ bắt đầu.
- Ghi chú hoặc hướng dẫn riêng, nên không hiển thị nội dung giả.
- Trường URL họp riêng; `DIA_DIEM` được hiển thị nguyên văn, không tự tạo liên kết họp.

Không dùng `DANG_KY_THUC_TAP` để suy ra lịch hoặc vị trí; trạng thái đăng ký không thay thế dữ liệu lịch.

## File triển khai
### Tạo mới
- `app/data/student_interview_schedule.php`
- `app/view/student/interview_schedule.php`
- `public/assets/css/student-interview-schedule.css`
- `public/assets/js/student-interview-schedule.js`
- `INTERVIEW_SCHEDULE_IMPLEMENTATION.md`

### Chỉnh sửa
- `public/web.php` – ánh xạ route `lich-phong-van` sang view mới.
- `public/index.php` – xử lý danh sách, lịch tháng, phân trang và tra cứu chi tiết theo quyền sở hữu.

## Database
Không thay đổi `database/schema.sql`, `database/seed.sql`, `database/verify.sql`; không chạy migration. Không cần migration để đọc các trường lịch hiện có.

## Kiểm thử
Đã kiểm tra cú pháp PHP, cú pháp JavaScript, ánh xạ route và render view với fixture tổng hợp. Môi trường đóng gói không có PDO driver nào (bao gồm `pdo_mysql`), do đó chưa thể thực hiện truy vấn MySQL thực tế. Cần kiểm thử lại trên XAMPP/MySQL của dự án.
