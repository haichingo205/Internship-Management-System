# Triển khai Đợt thực tập và Chi tiết đợt thực tập

## Route
- Danh sách: `?page=dot-thuc-tap`
- Chi tiết: `?page=chi-tiet-dot-thuc-tap&id=<MA_DOT>`
- Từ chi tiết đến đăng ký: `?page=dang-ky-thuc-tap&ma_dot=<MA_DOT>&ma_tin=<MA_TIN>` (route đăng ký hiện vẫn dùng trang placeholder trong project).

## Dữ liệu và bảng sử dụng
- `DOT_THUC_TAP`, `NAM_HOC`: thông tin đợt, năm học, học kỳ, trạng thái, ngày bắt đầu/kết thúc.
- `TIN_TUYEN_DUNG`, `DOANH_NGHIEP`, `VI_TRI_THUC_TAP`, `NGANH`: tin tuyển dụng, doanh nghiệp, vị trí và ngành.
- `YEU_CAU_THUC_TAP`: yêu cầu chi tiết theo từng tin tuyển dụng.
- `DANG_KY_THUC_TAP`: trạng thái đăng ký của sinh viên theo từng tin và đợt.
- `SINH_VIEN`, `SO_YEU_LY_LICH`, `KET_QUA_HOC_TAP`: tổng tín chỉ và GPA có trọng số theo tín chỉ để cung cấp thông tin học tập hiện có.

Không thay đổi schema và không tạo migration. Không chạy lại `schema.sql` hoặc `seed.sql`.

## Nội dung trang chi tiết
- Header: mã/tên đợt, năm học, học kỳ, trạng thái và thời gian thực tập.
- Timeline: hiển thị giai đoạn thực tập chính thức từ `NGAY_BAT_DAU`/`NGAY_KET_THUC`. Ngày mở đăng ký, xét duyệt và phân công chưa có trong schema nên không tự dựng các giai đoạn đó.
- Điều kiện: hiển thị tổng tín chỉ và GPA tính từ dữ liệu học tập. Chưa thể kết luận đạt/không đạt vì schema chưa lưu ngưỡng tín chỉ/GPA hoặc học phần bắt buộc của đợt.
- Hồ sơ: hiển thị trạng thái chưa cấu hình danh mục hồ sơ vì chưa có bảng lưu tên tài liệu, mô tả, bắt buộc/tùy chọn và hướng dẫn nộp.
- Deadline: ngày bắt đầu/kết thúc đợt và hạn nộp của từng tin tuyển dụng (`TIN_TUYEN_DUNG.HAN_NOP`). Hạn nộp giấy tiếp nhận và báo cáo cuối kỳ chưa có trường dữ liệu.
- Đăng ký: chỉ hiện liên kết khi đợt `DANG_MO`, tin ở trạng thái `DANG_TUYEN` và chưa quá `HAN_NOP`. Nếu sinh viên đã đăng ký tin đó, trạng thái cá nhân được hiển thị và nút đăng ký trùng bị ẩn. Bảng có unique key `(MA_SV, MA_TIN, MA_DOT)` để bảo vệ trùng ở tầng database.

## Giới hạn nghiệp vụ cần lưu ý
- Route `dang-ky-thuc-tap` hiện là placeholder trong source; nút điều hướng mang theo `ma_dot`/`ma_tin` nhưng chưa có form/API ghi đăng ký thực tế.
- Vì chưa có cấu hình tiêu chí học vụ, trang không thể xác thực đủ điều kiện hoặc đưa ra lý do đạt/không đạt. Không tự thêm ngưỡng giả định.
- Các giai đoạn timeline khác, danh mục tài liệu, hạn giấy tiếp nhận và hạn báo cáo chưa được hỗ trợ bởi schema hiện tại.

## Chạy
Giữ nguyên cấu hình database trong `app/config/database.php`/môi trường đang dùng, bật Apache và MySQL trong XAMPP, truy cập `http://localhost/TieuLuan/public/?page=dot-thuc-tap`, đăng nhập tài khoản sinh viên và mở một đợt để xem chi tiết.

## Kiểm tra đã thực hiện
- PHP lint cho toàn bộ file PHP trong project.
- JavaScript syntax check cho các file JS.
- Đã kiểm tra cấu trúc route, query, tên bảng/cột và quan hệ trực tiếp từ source/schema.
- Chưa kiểm thử kết nối PDO/MySQL, dữ liệu thực tế hoặc giao diện trên trình duyệt trong môi trường đóng gói: môi trường hiện tại chỉ có extension `PDO`, không có `pdo_mysql` và không có MySQL/MariaDB để chạy truy vấn.
