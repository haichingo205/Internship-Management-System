# Báo cáo rà soát và hoàn thiện phân hệ lịch phỏng vấn

## Source sử dụng
- Tiếp tục từ `TieuLuan_EnterpriseInterviewManagement.zip`.
- Giữ nguyên cấu trúc project PHP thuần + PDO.
- Không tạo project mới.

## Lưu ý về ZIP Stitch đính kèm lần này
ZIP `stitch_apple_inspired_internship_design_system (9).zip` chứa:
- `update_interview_result_c_p_nh_t_k_t_qu_ph_ng_v_n/code.html`
- `enterprise_interns_qu_n_l_th_c_t_p_sinh/code.html`

Hai màn hình này lần lượt là **Cập nhật kết quả phỏng vấn** và **Quản lý thực tập sinh**, không phải hai màn hình **Quản lý lịch phỏng vấn** và **Lên lịch phỏng vấn** được yêu cầu trong nội dung task. Vì vậy không lấy hai thiết kế không khớp này để thay thế giao diện lịch phỏng vấn hiện có.

## Các trang/route lịch phỏng vấn hiện có được giữ và rà soát
- `?page=dn-lich-phong-van`
- `?page=dn-tao-lich-phong-van`
- `?page=dn-chi-tiet-lich-phong-van&ma_lich=...` (trang chi tiết/sửa lịch đã có trong project)

## Cải tiến trong lượt này
- Phân trang tự đưa số trang vượt giới hạn về trang cuối hợp lệ, tránh trả về bảng rỗng khi người dùng nhập page quá lớn.
- Liên kết phân trang giữ lại tháng/năm calendar, page size và toàn bộ bộ lọc hiện tại.
- Không thay đổi layout doanh nghiệp hoặc sidebar.

## Database đã đối chiếu trong source
### `LICH_PHONG_VAN`
- `MA_LICH`, `MA_DN`, `MA_SV`, `THOI_GIAN`, `DIA_DIEM`, `HINH_THUC`, `TRANG_THAI`, `CREATED_AT`, `UPDATED_AT`.
- FK tới `DOANH_NGHIEP(MA_DN)` và `SINH_VIEN(MA_SV)`.
- Không có `MA_DANG_KY`, trường kết quả riêng hoặc bảng lịch sử được thể hiện trong schema.

### `THONG_BAO`
- Có `MA_TB`, `MA_SV`, `MA_DN`, `TIEU_DE`, `NOI_DUNG`, `NGAY_GUI`, `LOAI_TB` cùng timestamp.
- Quy trình tạo thông báo lịch đang được dùng trong cùng transaction tạo lịch.

### Quy tắc nghiệp vụ hiện có
- Hình thức: `TRUC_TIEP`, `TRUC_TUYEN`.
- Trạng thái lịch được module sinh viên và dữ liệu seed tham chiếu: `CHO_PHONG_VAN`, `DA_PHONG_VAN`, `DAT`, `KHONG_DAT`, `HUY`.
- Lịch được giới hạn theo `MA_DN` lấy từ session.
- Sinh viên được chọn phải có đăng ký thuộc tin tuyển dụng của doanh nghiệp.
- Kiểm tra trùng theo cùng thời điểm; schema không có thời lượng nên không thể kiểm tra giao nhau của khoảng thời gian.
- Lịch chỉ liên kết với doanh nghiệp và sinh viên, không khẳng định gắn trực tiếp một hồ sơ ứng tuyển.

## File đã chỉnh sửa trong lượt này
- `app/data/enterprise_interviews.php`
- `app/view/enterprise/interviews.php`

## Những giới hạn không tự ý vượt qua
- Không thêm `MA_DANG_KY`.
- Không thêm cột/bảng kết quả hoặc lịch sử phỏng vấn.
- Không tự giả lập gửi email/SMS; thông báo nội bộ chỉ được tạo qua bảng `THONG_BAO` hiện có.
- Không thay đổi `database/schema.sql`, `database/seed.sql`, `database/verify.sql`.

## Kiểm thử
- Chạy kiểm tra cú pháp PHP cho toàn bộ file PHP trong project.
- Kiểm tra JavaScript syntax nếu runtime Node có sẵn.
- Chưa kết nối MySQL thực tế và chưa thao tác kiểm thử trên trình duyệt/XAMPP trong môi trường này.
