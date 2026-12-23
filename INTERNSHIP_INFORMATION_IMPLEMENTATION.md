# Triển khai trang Thông tin thực tập

## Route
- `?page=thong-tin-thuc-tap`

## Files tạo mới
- `app/data/student_internship_information.php`
- `app/view/student/internship_information.php`
- `public/assets/css/student-internship-information.css`

Không tạo JavaScript riêng vì trang hiện chỉ hiển thị dữ liệu và điều hướng bằng liên kết.

## Files chỉnh sửa
- `public/web.php`: ánh xạ slug `thong-tin-thuc-tap` vào view.
- `public/index.php`: nạp repository, lấy hồ sơ theo mã sinh viên từ session và render trang.

Menu đã có sẵn mục `Thông tin thực tập`, do đó không thêm menu trùng lặp. Master Layout, sidebar, topbar và breadcrumb dùng chung được giữ nguyên.

## Nghiệp vụ xác định hồ sơ chính thức
Chỉ hiển thị các bản ghi `DANG_KY_THUC_TAP` thuộc `MA_SV` lấy từ session và có một trong các trạng thái:
- `DA_TIEP_NHAN`
- `DANG_THUC_TAP`
- `HOAN_THANH`

Không coi `DA_DUYET` hoặc `DA_PHONG_VAN` là đã được doanh nghiệp tiếp nhận. Nếu có nhiều hồ sơ chính thức, trang hiển thị từng hồ sơ, ưu tiên hồ sơ `DANG_THUC_TAP`, sau đó `DA_TIEP_NHAN`, rồi `HOAN_THANH`; không chọn ngẫu nhiên một bản ghi.

## Bảng và quan hệ sử dụng
- `DANG_KY_THUC_TAP` -> `SINH_VIEN` qua `MA_SV`.
- `DANG_KY_THUC_TAP` -> `DOT_THUC_TAP` qua `MA_DOT`.
- `DOT_THUC_TAP` -> `NAM_HOC` qua `MA_NAM_HOC`.
- `DANG_KY_THUC_TAP` -> `TIN_TUYEN_DUNG` qua `MA_TIN`.
- `TIN_TUYEN_DUNG` -> `DOANH_NGHIEP` qua `MA_DN`.
- `TIN_TUYEN_DUNG` -> `VI_TRI_THUC_TAP` qua `MA_VI_TRI`.
- `DANG_KY_THUC_TAP` -> `GIANG_VIEN` qua `MA_GV`.
- `GIANG_VIEN` -> `NGANH` qua `MA_NGANH`.
- `YEU_CAU_THUC_TAP` -> `TIN_TUYEN_DUNG` qua `MA_TIN`.

Tất cả truy vấn dùng PDO prepared statements. Mã sinh viên không lấy từ URL. Không có truy vấn ghi dữ liệu.

## Giới hạn dữ liệu theo schema hiện tại
- `DOT_THUC_TAP.NGAY_BAT_DAU` và `NGAY_KET_THUC` là mốc ngày của đợt, không phải ngày phân công riêng theo sinh viên. Trang hiển thị theo đúng ý nghĩa dữ liệu này.
- `DOANH_NGHIEP.DIA_CHI` là địa chỉ doanh nghiệp; schema không có địa điểm làm việc riêng theo hồ sơ sinh viên.
- `DOANH_NGHIEP.NGUOI_LIEN_HE` có tên người liên hệ nhưng không có chức vụ/email/số điện thoại riêng. Email và số điện thoại hiển thị là thông tin chung của doanh nghiệp.
- Có thể lấy giảng viên hướng dẫn từ `DANG_KY_THUC_TAP.MA_GV` và thông tin từ `GIANG_VIEN`; nếu `MA_GV` null thì hiển thị chưa được gán.
- `YEU_CAU_THUC_TAP` lưu yêu cầu theo tin tuyển dụng. Schema không có bảng quy định thực tập chung của trường hoặc quy định riêng của từng sinh viên.
- Không tìm thấy bảng thông tin văn phòng khoa/đơn vị hỗ trợ.
- Không có trường chức danh của người hướng dẫn doanh nghiệp, địa điểm làm việc, thời lượng/giờ thực tập riêng, hay mốc bắt đầu/kết thúc riêng theo sinh viên.

## Migration đề xuất (chưa tạo/chưa chạy)
Nếu cần dữ liệu đầy đủ hơn, cân nhắc migration riêng bổ sung:
1. Bảng phân công/người hướng dẫn doanh nghiệp liên kết `MA_DANG_KY` hoặc `MA_SV` và `MA_DN`, gồm họ tên, chức vụ, email, số điện thoại.
2. Trường `DIA_DIEM_LAM_VIEC` và ngày bắt đầu/kết thúc thực tế theo hồ sơ phân công.
3. Bảng quy định thực tập có phạm vi áp dụng (toàn trường/đợt/tin tuyển dụng).
4. Bảng thông tin đơn vị hỗ trợ của khoa.

Migration cần được thiết kế theo dữ liệu thực tế và kiểm thử trước; không tự động chạy trong module này.

## Liên kết Tiến độ thực tập
Nút dùng slug hiện có `tien-do-thuc-tap`. Trong source hiện tại, mục menu này đang được router ánh xạ về `student/placeholder`; trang Tiến độ thực tập chuyên biệt chưa được triển khai trong baseline. Module này không tạo trang tiến độ mới và không giả vờ rằng trang đích đã hoàn thiện.

## Kiểm thử đã thực hiện
- PHP lint toàn bộ 36 file PHP: đạt.
- Node syntax check file layout JS: đạt.
- Kiểm tra ánh xạ route: đạt.
- View smoke test với dữ liệu fixture: đạt.
- View smoke test trường hợp không có hồ sơ chính thức: đạt.
- Không có PDO driver trong môi trường kiểm thử hiện tại (`PDO::getAvailableDrivers()` rỗng), do đó chưa thể xác nhận truy vấn trực tiếp trên MySQL đang chạy.
- Không sửa `schema.sql`, `seed.sql`, `verify.sql`; không thực thi SQL và không thay đổi dữ liệu.
