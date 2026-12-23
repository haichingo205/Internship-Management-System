# Triển khai trang Cơ hội thực tập

## Route
- Danh sách: `?page=co-hoi-thuc-tap`
- Chi tiết: `?page=chi-tiet-co-hoi-thuc-tap&id=MA_TIN`

## File mới
- `app/data/student_internship_opportunities.php`: truy vấn danh sách, bộ lọc, chi tiết và điều kiện có thể ứng tuyển.
- `app/view/student/internship_opportunities.php`: giao diện danh sách.
- `app/view/student/internship_opportunity_detail.php`: giao diện chi tiết.
- `app/view/student/internship_opportunity_not_found.php`: trạng thái 404.
- `public/assets/css/student-internship-opportunities.css`: style riêng.
- `public/assets/js/student-internship-opportunities.js`: tương tác nhỏ, không điều khiển lại layout.

## File sửa
- `public/web.php`: ánh xạ route danh sách và chi tiết; giữ menu có sẵn.
- `public/index.php`: xử lý truy vấn và render hai route.

## Nguồn dữ liệu
Sử dụng `TIN_TUYEN_DUNG`, `DOANH_NGHIEP`, `VI_TRI_THUC_TAP`, `NGANH`, `DOT_THUC_TAP`, `DANG_KY_THUC_TAP`, `YEU_CAU_THUC_TAP`.

Bộ lọc được tạo động từ dữ liệu thật:
- Doanh nghiệp: `DOANH_NGHIEP.MA_DN`, `TEN_DN`
- Vị trí: `VI_TRI_THUC_TAP.MA_VI_TRI`, `TEN_VI_TRI`
- Lĩnh vực: `DOANH_NGHIEP.LINH_VUC`
- Địa điểm: `DOANH_NGHIEP.DIA_CHI`

Tìm kiếm theo tiêu đề, mô tả, tên doanh nghiệp, lĩnh vực, địa chỉ, vị trí, ngành và nội dung yêu cầu thực tập. Dùng prepared statements; không truy vấn N+1 cho danh sách.

## Điều kiện ứng tuyển
Nút ứng tuyển chỉ xuất hiện khi:
- Tin có trạng thái `DANG_TUYEN`.
- `HAN_NOP` chưa qua ngày hiện tại theo MySQL.
- Tin gắn với một đợt thực tập tồn tại.
- Đợt có trạng thái `DANG_MO` và chưa kết thúc.
- Sinh viên hiện tại chưa có đơn cho tin/đợt đó.

Nút chỉ chuyển đến route đăng ký hiện có, truyền `ma_dot` và `ma_tin`. Trang Cơ hội thực tập không INSERT đơn và không thay thế các kiểm tra ở trang Đăng ký thực tập.

Nếu đã đăng ký, trang hiển thị trạng thái đơn và liên kết đến Theo dõi đăng ký. Không tạo liên kết đến Đơn ứng tuyển của tôi vì route đó vẫn là placeholder trong source ZIP đầu vào.

## Giới hạn schema được giữ nguyên
- Không có trường thời lượng thực tập riêng cho từng tin nên không hiển thị thời lượng.
- Lĩnh vực lọc theo `DOANH_NGHIEP.LINH_VUC`.
- Địa điểm lọc theo toàn bộ chuỗi `DOANH_NGHIEP.DIA_CHI`.
- Không thêm bảng/cột, không sửa dữ liệu, không chạy `schema.sql` hoặc `seed.sql`.

## Kiểm thử
Đã kiểm tra cú pháp PHP và JavaScript, route map và render view bằng fixture kiểm thử cục bộ. Chưa thể chạy truy vấn trên MySQL thực tế trong môi trường tạo ZIP; cần kiểm tra kết nối XAMPP/database tại máy triển khai.
