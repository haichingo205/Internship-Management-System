# TIẾN ĐỘ THỰC TẬP — TRIỂN KHAI

## Route
- `?page=tien-do-thuc-tap`
- Dùng session sinh viên hiện tại, không nhận `MA_SV` hoặc `MA_DOT` từ URL.
- Dùng Master Layout, sidebar, topbar và helper sẵn có.

## File tạo mới
- `app/data/student_internship_progress.php`
- `app/view/student/internship_progress.php`
- `public/assets/css/student-internship-progress.css`

## File chỉnh sửa
- `public/web.php`: ánh xạ route `tien-do-thuc-tap`.
- `public/index.php`: truy vấn và render module Tiến độ thực tập.
- Không cần sửa `menu_student.php`: mục Tiến độ thực tập đã có trong menu nên tự động active khi route được ánh xạ.

## Nguồn dữ liệu và nghiệp vụ

### Hồ sơ chính thức
Tái sử dụng `StudentInternshipInformation::listOfficialAssignments()` để lấy các hồ sơ của `MA_SV` hiện tại có trạng thái:
- `DA_TIEP_NHAN`
- `DANG_THUC_TAP`
- `HOAN_THANH`

Không lấy `DA_DUYET` hoặc `DA_PHONG_VAN` làm hồ sơ thực tập chính thức.

### Thời gian và tuần thực tập
Lấy `DOT_THUC_TAP.NGAY_BAT_DAU` và `DOT_THUC_TAP.NGAY_KET_THUC`.
- Tổng số tuần = làm tròn lên của số ngày trong khoảng (tính cả ngày đầu và cuối) chia 7.
- Tuần hiện tại = phần số ngày đã trôi qua chia 7, cộng 1.
- Trước ngày bắt đầu: tuần 0/N, trạng thái Chưa bắt đầu.
- Sau ngày kết thúc: N/N, trạng thái Đã qua thời gian thực tập.
- Thiếu ngày hoặc ngày không hợp lệ: không tính.

### Nhật ký
Đọc `NHAT_KY_THUC_TAP` theo `MA_SV` trong session. Hiển thị trạng thái duyệt `DA_DUYET`, `CHO_DUYET`, `CAN_CHINH_SUA` và tiến độ do nhật ký lưu.
**Giới hạn:** bảng nhật ký không có `MA_DANG_KY`/`MA_DOT`, vì vậy không thể xác định một nhật ký thuộc đợt thực tập nào khi sinh viên có nhiều hồ sơ. Trang trình bày đây là nhật ký theo sinh viên, không gán vào hồ sơ cụ thể và không dùng chúng để tính % tiến độ.

### Báo cáo và đánh giá
- `BAO_CAO_THUC_TAP` truy vấn theo các `MA_DANG_KY` thuộc sinh viên.
- `DANH_GIA_THUC_TAP` truy vấn thông qua `MA_BC`.
- Chỉ hiển thị điểm và nhận xét khi `DANH_GIA_THUC_TAP.TRANG_THAI = 'DA_CONG_BO'`.
- Các đánh giá khác trạng thái được báo là chưa công bố, không lộ điểm/nhận xét.
- Schema không có loại báo cáo giữa kỳ/cuối kỳ, do đó chỉ hiển thị danh sách báo cáo chung.

## Những nội dung schema hiện chưa hỗ trợ
Không tìm thấy bảng/thuộc tính để xác định:
- Giai đoạn và cột mốc thực tập.
- Nhiệm vụ, trạng thái nhiệm vụ.
- Deadline của nhiệm vụ, nhật ký hoặc báo cáo.
- Công thức/tỷ lệ tiến độ chính thức.
- Phân loại báo cáo giữa kỳ và cuối kỳ.

Vì vậy:
- Phần trăm tiến độ hiển thị “Chưa đủ dữ liệu”.
- Lộ trình/cột mốc, nhiệm vụ và thời hạn hiển thị trạng thái chưa có dữ liệu.
- Không dùng số liệu ví dụ trong `code.html`.

## Liên kết
- Liên kết đến route hiện có `nhat-ky-thuc-tap`, `bao-cao-thuc-tap`, `thong-tin-thuc-tap`.
- Lưu ý: Nhật ký thực tập và Báo cáo thực tập hiện vẫn là route placeholder trong source; trang Tiến độ không giả định hai module này đã hoạt động.

## Bảo mật
- Route được bảo vệ bởi cơ chế session và role `SINH_VIEN` hiện có.
- Mọi truy vấn đều ràng buộc theo mã sinh viên lấy từ session hoặc theo mã đăng ký đã truy xuất từ hồ sơ của sinh viên.
- Sử dụng PDO prepared statements và escape HTML bằng `e()`.

## Kiểm thử
- PHP lint toàn bộ source.
- Kiểm tra route map.
- Kiểm tra render view với fixture tổng hợp (không ghi fixture vào database).
- Kiểm tra công thức tuần: trước ngày bắt đầu, trong kỳ, sau ngày kết thúc, thiếu ngày và ngày không hợp lệ.
- Chưa thể kiểm thử MySQL trực tiếp nếu môi trường chạy không có PDO MySQL driver.
