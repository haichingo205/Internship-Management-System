# PROJECT_CONTEXT — Hệ thống Quản lý Thực tập Thực tế Sinh viên

> Cập nhật: 09/12/2026 · Giai đoạn: PHÂN TÍCH (chưa có code mới)
> Quy ước: **[ĐÃ XÁC ĐỊNH]** = đọc trực tiếp từ file · **[SUY LUẬN]** = suy ra, cần xác nhận · **[CHƯA XÁC ĐỊNH]** = không có thông tin trong tài liệu.

## 1. Phạm vi giai đoạn hiện tại
Master Application Layout + kết nối DB `quan_ly_thuc_tap` + dashboard cơ bản + nền tảng đăng nhập/nhận diện vai trò. KHÔNG làm nghiệp vụ thực tập đầy đủ.

## 2. Tài liệu thực sự có (đã đọc)
| File | Vai trò | Ghi chú |
|---|---|---|
| `schema.sql` (522 dòng) | Nguồn chuẩn DB | 19 bảng, InnoDB, utf8mb4_unicode_ci |
| `seed.sql` (797 dòng) | Dữ liệu mẫu | Có `TRUNCATE` 19 bảng. Chưa đọc chi tiết |
| `verify.sql` (115 dòng) | Truy vấn kiểm thử | Dùng để kiểm tra kết nối/dữ liệu |
| `README.md` | Tài khoản mẫu, quy ước trạng thái | Xem mục 5 |
| `code.html` (633 dòng) | Thiết kế tham chiếu UI | Instructions gọi là `code(4).html` — giả định cùng file |

**Mã nguồn project (frontend/backend): KHÔNG có trong dữ liệu đã nhận.** Không thấy `package.json`, `composer.json`, `requirements.txt`, `pom.xml`, `.env`, cấu hình bundler, thư mục `src/`.

## 3. Công nghệ
| Hạng mục | Trạng thái |
|---|---|
| Frontend framework / phiên bản | **[CHƯA XÁC ĐỊNH]** |
| Backend ngôn ngữ / framework | **[CHƯA XÁC ĐỊNH]** |
| Package manager, thư viện, file khởi chạy | **[CHƯA XÁC ĐỊNH]** |
| Routing / authentication / kết nối DB trong code | **[CHƯA XÁC ĐỊNH]** (chưa có code để kiểm tra) |
| CSS của mẫu UI | [ĐÃ XÁC ĐỊNH] Tailwind CSS qua CDN (plugin forms, container-queries), `darkMode: 'class'` |
| Font / icon của mẫu UI | [ĐÃ XÁC ĐỊNH] Inter; Material Symbols Outlined (Google Fonts) |
| JS của mẫu UI | [ĐÃ XÁC ĐỊNH] Vanilla JS inline (dòng ~537–633), không framework |
| Nguồn gốc mẫu UI | [SUY LUẬN] Xuất từ công cụ thiết kế (có thuộc tính `data-stitch-vh`, `data-component-id`) |

## 4. Database `quan_ly_thuc_tap` [ĐÃ XÁC ĐỊNH từ schema.sql]
- 19 bảng: NAM_HOC, NGANH, TAI_KHOAN, ADMIN, GIANG_VIEN, DOANH_NGHIEP, SINH_VIEN, SO_YEU_LY_LICH, KET_QUA_HOC_TAP, DOT_THUC_TAP, VI_TRI_THUC_TAP, TIN_TUYEN_DUNG, YEU_CAU_THUC_TAP, DANG_KY_THUC_TAP, LICH_PHONG_VAN, NHAT_KY_THUC_TAP, BAO_CAO_THUC_TAP, DANH_GIA_THUC_TAP, THONG_BAO.
- Đăng nhập: `TAI_KHOAN(MA_TK, TEN_DANG_NHAP UNIQUE, MAT_KHAU bcrypt, VAI_TRO, TRANG_THAI)`.
  - `VAI_TRO`: ADMIN | GIANG_VIEN | SINH_VIEN | DOANH_NGHIEP
  - `TRANG_THAI`: HOAT_DONG | KHOA | CHO_KICH_HOAT → chỉ cho đăng nhập khi `HOAT_DONG`.
- Hồ sơ theo vai trò (nối bằng `MA_TK`, quan hệ 1–1): `ADMIN(MA_ADMIN, HO_TEN, EMAIL, SDT)`, `GIANG_VIEN(MA_GV, MA_NGANH, HO_TEN, HOC_VI, ...)`, `SINH_VIEN(MA_SV, MA_NGANH, HO_TEN, LOP, KHOA_HOC, ...)`, `DOANH_NGHIEP(MA_DN, TEN_DN, NGUOI_LIEN_HE, ...)`.
- Vòng tham chiếu: `TAI_KHOAN.MA_ADMIN → ADMIN` và `ADMIN.MA_TK → TAI_KHOAN` (FK thứ hai thêm bằng `ALTER TABLE`). Chỉ ảnh hưởng khi INSERT/seed.
- `DOT_THUC_TAP(MA_DOT, TEN_DOT, NGAY_BAT_DAU, NGAY_KET_THUC, HOC_KY, TRANG_THAI)`; `DANG_KY_THUC_TAP(MA_DANG_KY, MA_SV, MA_TIN, MA_DOT, MA_GV, TRANG_THAI)`.
- `THONG_BAO(MA_TB, MA_SV|MA_DN|MA_GV, TIEU_DE, NOI_DUNG, NGAY_GUI, LOAI_TB)`.
- Tên bảng/cột viết HOA; tên bảng có phân biệt hoa/thường trên Linux MySQL → giữ đúng chữ HOA như schema.
- DB đang chạy thật: **[CHƯA XÁC ĐỊNH]** (chưa có thông tin host/port/user, chưa kiểm tra được).

## 5. Quy ước từ README (tài khoản mẫu, mật khẩu mẫu chỉ dùng DEV)
`admin`/`admin02`, `gv001–gv010`, `dn001–dn015`, `sv001–sv050`. Mật khẩu mẫu theo README (Admin@123, Gv@123456, Dn@123456, Sv@123456). KHÔNG đưa vào mã nguồn, chỉ dùng để thử đăng nhập.
Trạng thái đăng ký: CHO_DUYET, DA_DUYET, TU_CHOI, DA_PHONG_VAN, DA_TIEP_NHAN, DANG_THUC_TAP, HOAN_THANH. Không đổi tên các giá trị này.

## 6. Giao diện tham chiếu `code.html` [ĐÃ XÁC ĐỊNH]
- Cấu trúc: Sidebar 250px (`#app-sidebar`, 5 nhóm: Tổng quan, Tài khoản, Thực tập, Quá trình thực tập, Hệ thống; 15 liên kết), Topbar 64px, Breadcrumb (`#breadcrumb-group`, `#breadcrumb-current`), tiêu đề trang (`#header-page-title`), tìm kiếm, chuông thông báo (`#notif-btn`/`#notif-dropdown`), menu hồ sơ (`#profile-btn`/`#profile-dropdown`), nút thu gọn (`#desktop-collapse-btn`), drawer mobile (`#mobile-menu-btn`, `#mobile-close-btn`, `#mobile-backdrop`), Main (banner + 4 thẻ KPI + lưới 8/4).
- Token thiết kế trong `tailwind.config`: primary `#0066CC`, surface/border/divider, success/warning/error/info, radius xs–lg–pill, spacing xxs–xl... → giữ nguyên.
- Toàn bộ dữ liệu đang **cứng** (tên "Nguyễn Văn An", MSSV 20231048, "HK1 2026–2027", "3 chưa đọc", "160/480 giờ", "TS. Trần Minh Tuấn").
- Liên kết đang là đường dẫn tương đối kiểu `../student-dashboard/StudentDashboard.html`, `../login/Login.html` → cần ánh xạ sang routing của stack thật.
- Giao diện tham chiếu là **cổng Sinh viên**. Ứng dụng hiện hỗ trợ đăng nhập SINH_VIEN và GIANG_VIEN; giảng viên có trang tổng quan riêng để xem hồ sơ được phân công. ADMIN / DOANH_NGHIEP chưa được hỗ trợ.
- Còn dấu vết công cụ xuất: `min-h-[1024px]` (kèm `data-stitch-vh`) nên đổi thành chiều cao viewport khi chuyển sang layout thật.

## 7. Khoảng trống giữa UI và DB (cần quyết định trước khi hiển thị)
1. "160 / 480 giờ" — schema không có cột số giờ thực tập. Không tự thêm cột; phương án: bỏ thẻ này hoặc đổi sang chỉ số có trong DB.
2. "4 / 12 Tuần" — có thể tính từ `DOT_THUC_TAP.NGAY_BAT_DAU/NGAY_KET_THUC` so với ngày hiện tại.
3. "3 chưa đọc" — `THONG_BAO` không có cột đã đọc/chưa đọc. Chỉ đếm được tổng số hoặc số trong N ngày gần nhất.
4. `THONG_BAO` chỉ có người nhận SV/DN/GV, không có ADMIN → ADMIN không có thông báo theo schema.
5. Số thẻ KPI "Đơn ứng tuyển", "Nhật ký đã duyệt" lấy từ `DANG_KY_THUC_TAP`, `NHAT_KY_THUC_TAP.TRANG_THAI_DUYET`; "Hồ sơ & CV" từ `SO_YEU_LY_LICH`. Cột chính xác của hai bảng sau cần đọc trước khi viết truy vấn.

## 8. An toàn
- Không chạy `schema.sql` (có `DROP TABLE` 19 bảng, và 2 bảng cũ `thong_bao_nhan`, `tin_nganh` không được tạo lại) hoặc `seed.sql` (`TRUNCATE`) trên DB có dữ liệu khi chưa được xác nhận.
- Thông tin kết nối đặt trong biến môi trường (`.env`, không commit). Không trả lỗi DB chi tiết ra người dùng cuối.
- Xác minh mật khẩu bằng bcrypt (hash dạng `$2b$10$...`) bằng thư viện phù hợp với backend thật.

## 9. Việc đang chờ
1. Cung cấp mã nguồn project (zip hoặc cây thư mục + file cấu hình chính) HOẶC chọn stack.
2. Xác nhận `code.html` = `code(4).html`, `schema.sql` = `schema(3).sql`, `seed.sql` = `seed(3).sql`.
3. Quyết định xử lý các khoảng trống ở mục 7.
4. Phạm vi vai trò hiện tại: SINH_VIEN và GIANG_VIEN; ADMIN / DOANH_NGHIEP chưa hỗ trợ.
5. Cho biết DB đã có dữ liệu thật chưa (để quyết định có được import schema/seed không).
