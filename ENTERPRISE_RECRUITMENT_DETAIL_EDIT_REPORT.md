# Báo cáo triển khai: Chi tiết và chỉnh sửa tin tuyển dụng

## Source nền
Đã tiếp tục trên `TieuLuan_EnterpriseRecruitment_implemented.zip` của module doanh nghiệp trước đó; không tạo project mới.

## File tạo mới
- `app/view/enterprise/recruitment_detail.php`: trang chi tiết tin.
- `app/view/enterprise/recruitment_edit.php`: trang chỉnh sửa tin.

## File cập nhật
- `app/data/enterprise_recruitment.php`: bổ sung truy vấn chi tiết, thống kê hồ sơ, tùy chọn ngành/đợt và cập nhật tin/yêu cầu bằng transaction.
- `public/index.php`: thêm hai route doanh nghiệp, xử lý GET/POST, quyền sở hữu, CSRF, validation và PRG.
- `app/view/enterprise/recruitment_list.php`: liên kết mã tin/tiêu đề đến trang chi tiết; thêm thao tác chi tiết và sửa.
- `public/assets/css/enterprise-recruitment.css`: bổ sung style chi tiết, thống kê, vị trí, yêu cầu và responsive.
- `public/assets/js/enterprise-recruitment.js`: modal xác nhận lưu, thêm/xóa yêu cầu, loading và ngăn submit lặp.

## Route
- `?page=dn-chi-tiet-tin&ma_tin=...`
- `?page=dn-chinh-sua-tin&ma_tin=...`

## Đối chiếu schema
- `TIN_TUYEN_DUNG` chỉ có một `MA_VI_TRI`; trang chi tiết hiển thị một vị trí.
- `VI_TRI_THUC_TAP` là danh mục dùng chung, vì vậy form chỉnh sửa chỉ hiển thị vị trí dạng chỉ đọc. Không UPDATE dữ liệu dùng chung.
- `YEU_CAU_THUC_TAP` có quan hệ nhiều-yêu-cầu theo `MA_TIN`; trang sửa hỗ trợ cập nhật, thêm và xóa yêu cầu của đúng tin.
- Hồ sơ lấy từ `DANG_KY_THUC_TAP`, đếm trực tiếp theo `MA_TIN`, không JOIN gây nhân bản.
- KPI: tổng hồ sơ, chờ duyệt, đã phỏng vấn (`DA_PHONG_VAN`), đã tiếp nhận (`DA_TIEP_NHAN`), cùng nhóm đã duyệt/từ chối/đang thực tập/hoàn thành.
- Seed hiện có các trạng thái tin `DANG_TUYEN`, `DA_DONG`, `HET_HAN`. Tin `HET_HAN` và `DA_DONG` được hiển thị riêng, không cho mở lại. Tin đang tuyển chỉ có thể giữ nguyên hoặc đóng.
- `NGAY_DANG` được giữ nguyên khi chỉnh sửa; hạn nộp phải hợp lệ và không nhỏ hơn ngày đăng.

## Bảo mật và nghiệp vụ
- Tất cả truy vấn chi tiết/cập nhật đều giới hạn đồng thời theo `MA_TIN` và `MA_DN` lấy từ session.
- CSRF cho POST; không dùng GET để thay đổi dữ liệu.
- Kiểm tra quyền sở hữu, trạng thái chuyển đổi, mã ngành/đợt và quyền sở hữu từng yêu cầu.
- Prepared statements, escape HTML, transaction + rollback.
- PRG sau khi lưu thành công; flash chỉ xuất hiện sau commit.
- Không có nút hủy tin vì schema/source chưa xác nhận nghiệp vụ hủy.

## Kiểm thử
- Đã chạy `php -l` cho toàn bộ file PHP trong `app/` và `public/`: không có lỗi cú pháp.
- Chưa kiểm thử tích hợp MySQL hoặc trình duyệt trong môi trường này; không tuyên bố truy vấn đã chạy thành công.
- Không chạy SQL; không sửa `schema.sql`, `seed.sql`, `verify.sql`; không thay đổi dữ liệu database.
