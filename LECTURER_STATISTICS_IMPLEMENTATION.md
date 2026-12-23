# Báo cáo triển khai 3 trang thống kê giảng viên

## Trang và route
- `?page=gv-thong-ke-thuc-tap`
- `?page=gv-thong-ke-bao-cao`
- `?page=gv-thong-ke-danh-gia`

Cả ba trang dùng `master_lecturer.php`, menu giảng viên, breadcrumb, topbar và các thành phần thông báo/hồ sơ sẵn có. Không tạo layout hoặc router mới.

## File tạo mới
- `app/data/teacher_statistics.php`: repository truy vấn, lọc và tổng hợp.
- `app/view/teacher/internship_statistics.php`
- `app/view/teacher/report_statistics.php`
- `app/view/teacher/evaluation_statistics.php`
- `public/assets/css/lecturer-statistics.css`

## File chỉnh sửa
- `public/index.php`: đăng ký 3 route và gọi repository; sử dụng `$teacherId` lấy từ session `auth_user.ma_gv`.
- `app/view/teacher/menu_teacher.php`: bật đúng 3 menu thống kê sau khi có trang.

## Quy tắc dữ liệu
- Phạm vi tất cả truy vấn được giới hạn bởi `DANG_KY_THUC_TAP.MA_GV` từ session. Thống kê đánh giá còn ràng buộc `DANH_GIA_THUC_TAP.MA_GV`.
- Năm học và đợt thực tập chỉ lấy các mục có đăng ký thuộc giảng viên; ngành lấy từ sinh viên thuộc các đăng ký của giảng viên. Bộ lọc được kiểm tra lại với danh sách hợp lệ ở backend.
- Sinh viên dùng `COUNT(DISTINCT MA_SV)`, lượt đăng ký dùng `MA_DANG_KY`, báo cáo dùng `MA_BC`, bản ghi đánh giá dùng `MA_DG`.
- Trạng thái đăng ký lấy đúng CHECK constraint trong schema: `CHO_DUYET`, `DA_DUYET`, `TU_CHOI`, `DA_PHONG_VAN`, `DA_TIEP_NHAN`, `DANG_THUC_TAP`, `HOAN_THANH`.
- Đang thực tập: sinh viên có đăng ký `DANG_THUC_TAP`. Hoàn thành: sinh viên có đăng ký `HOAN_THANH`. Chưa hoàn thành (KPI thay thế theo phạm vi trạng thái đã xử lý): sinh viên có đăng ký `DA_DUYET`, `DA_PHONG_VAN`, `DA_TIEP_NHAN` hoặc `DANG_THUC_TAP`; không gộp `CHO_DUYET`/`TU_CHOI`.
- Đăng ký chưa có báo cáo là số đăng ký được phân công không có bản ghi `BAO_CAO_THUC_TAP`; đây không được gọi là báo cáo quá hạn hay số báo cáo bắt buộc chưa nộp.
- Báo cáo chờ đánh giá là báo cáo chưa có đánh giá `DA_CONG_BO`; báo cáo đã đánh giá là báo cáo có ít nhất một đánh giá `DA_CONG_BO`. Bản nháp không được tính là kết quả chính thức.
- Xu hướng báo cáo tính tuần kể từ `DOT_THUC_TAP.NGAY_BAT_DAU`, với `FLOOR(DATEDIFF(NGAY_NOP, NGAY_BAT_DAU)/7)+1`; không dùng tuần ISO.
- Điểm trung bình và phân bố điểm chỉ dùng đánh giá `DA_CONG_BO`. Bản nháp `NHAP` được đếm riêng. Trạng thái khác (nếu phát sinh) được hiển thị số lượng riêng, không bị tự gán vào hai nhóm này.
- Nhật ký được tính trong khoảng ngày bắt đầu–kết thúc của đợt thực tập; schema nhật ký không có khóa đợt nên không quy kết nhật ký ngoài khoảng ngày của đợt đang lọc.

## Các chỉ số không triển khai từ Stitch
- Không hiển thị % tiến độ hoàn thành, phân nhóm tiến độ 0–25/26–50/51–75/76–100, yêu cầu quá hạn hoặc nhiệm vụ chưa hoàn thành vì schema không có bảng nhiệm vụ/tiến độ công việc phù hợp.
- Không tạo loại báo cáo giữa kỳ/tổng kết vì schema không có trường loại báo cáo.
- Không tính số báo cáo bắt buộc chưa nộp vì schema không có quy định số lượng hoặc hạn nộp báo cáo theo đăng ký.
- Thay bằng trạng thái đăng ký, nhật ký, số báo cáo thực tế, đăng ký chưa có báo cáo và đánh giá đã công bố.

## Kiểm tra
- PHP syntax: kiểm tra lại toàn bộ file PHP sau cập nhật; kết quả được ghi nhận trong báo cáo bàn giao.
- Database: chưa kiểm tra kết nối MySQL thực tế trong môi trường kiểm thử này; PHP hiện không có PDO driver khả dụng. Không chạy SQL, migration hoặc thay đổi dữ liệu.
- `schema.sql`, `seed.sql`, `verify.sql` được giữ nguyên; không sửa cấu trúc database.
- Biểu đồ dùng CSS/HTML theo dữ liệu truy vấn, không thêm thư viện chart bên ngoài.

## Cập nhật trên source ngày 11/12/2026
- Source ZIP mới đã có sẵn ba trang thống kê; các trang và route được rà soát, không tạo lại kiến trúc.
- Dropdown năm học được giới hạn theo các đợt có đăng ký thuộc giảng viên hiện tại.
- Thống kê nhật ký được giới hạn theo khoảng ngày của đợt thực tập để giảm việc gán nhật ký ngoài kỳ.
- Data layer bổ sung số lượng đánh giá có trạng thái khác `DA_CONG_BO` và `NHAP`, tránh view đọc thiếu khóa.
- Nhãn biểu đồ báo cáo được làm rõ là chưa có đánh giá công bố, vì đánh giá nháp không được tính là đã đánh giá chính thức.
- ZIP Stitch được đính kèm trong lượt này chứa trang đăng nhập và dashboard doanh nghiệp, không chứa ba trang thống kê giảng viên; do đó không sử dụng hai HTML đó để thay thế giao diện thống kê hiện hữu.
