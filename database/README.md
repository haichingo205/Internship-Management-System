# Cơ sở dữ liệu Hệ thống Quản lý Thực tập Thực tế Sinh viên

Cơ sở dữ liệu vật lý (`quan_ly_thuc_tap`) được chuyển đổi chuẩn hóa từ file thiết kế khái niệm PowerDesigner CDM `nl(3).cdm`, sử dụng **MySQL 8.0+ / MariaDB 10.4+** với engine **InnoDB** và bảng mã **utf8mb4** (`utf8mb4_unicode_ci`) hỗ trợ đầy đủ tiếng Việt.

---

## 1. Danh sách file trong thư mục `database/`

| File | Mô tả |
|---|---|
| [`schema.sql`](./schema.sql) | Tạo database `quan_ly_thuc_tap`, 19 bảng, khóa chính, khóa ngoại, ràng buộc `UNIQUE`/`CHECK` và chỉ mục (`INDEX`). |
| [`seed.sql`](./seed.sql) | Dữ liệu mẫu phong phú, liên kết nhất quán cho toàn bộ 19 bảng (theo đúng thứ tự phụ thuộc khóa ngoại). |
| [`verify.sql`](./verify.sql) | Tập truy vấn kiểm thử toàn vẹn dữ liệu, kiểm tra không có bản ghi mồ côi và các truy vấn `JOIN` đa bảng. |
| [`README.md`](./README.md) | Hướng dẫn cài đặt, import dữ liệu, danh sách tài khoản mẫu và quy ước trạng thái nghiệp vụ. |

---

## 2. Hướng dẫn tạo database và import dữ liệu

### Cách 1: Dùng MySQL / MariaDB CLI (khuyên dùng)

Mở terminal tại thư mục gốc của project (`TieuLuan`) và chạy lần lượt theo loại terminal đang dùng:

#### Trên Windows PowerShell (terminal mặc định trong VS Code / Antigravity)
> PowerShell không hỗ trợ toán tử `<` (`The '<' operator is reserved for future use`), hãy dùng `Get-Content ... | ...` và đường dẫn đầy đủ của `mysql.exe` (nếu dùng XAMPP):

```powershell
# 1. Tạo cấu trúc database và 19 bảng
Get-Content -Raw -Encoding UTF8 database/schema.sql | & "C:\xampp\mysql\bin\mysql.exe" -u root --default-character-set=utf8mb4

# 2. Nạp dữ liệu mẫu
Get-Content -Raw -Encoding UTF8 database/seed.sql   | & "C:\xampp\mysql\bin\mysql.exe" -u root --default-character-set=utf8mb4

# 3. Chạy truy vấn kiểm thử
Get-Content -Raw -Encoding UTF8 database/verify.sql | & "C:\xampp\mysql\bin\mysql.exe" -u root --default-character-set=utf8mb4 -t
```

*(Nếu tài khoản `root` của bạn có đặt mật khẩu, thêm `-p` vào sau `-u root`.)*

#### Trên Command Prompt (`cmd`) hoặc Git Bash / Linux / macOS

```bash
# 1. Tạo cấu trúc database và 19 bảng
mysql -u root -p --default-character-set=utf8mb4 < database/schema.sql

# 2. Nạp dữ liệu mẫu
mysql -u root -p --default-character-set=utf8mb4 < database/seed.sql

# 3. Chạy truy vấn kiểm thử
mysql -u root -p --default-character-set=utf8mb4 -t < database/verify.sql
```

### Cách 2: Dùng phpMyAdmin / MySQL Workbench / DBeaver

1. Mở công cụ quản trị CSDL (phpMyAdmin hoặc MySQL Workbench).
2. Import file `database/schema.sql` trước (chọn charset `utf8mb4`).
3. Import file `database/seed.sql` sau.
4. Kiểm tra bằng cách chạy các câu lệnh trong `database/verify.sql`.

---

## 3. Tài khoản đăng nhập mẫu

Tất cả 77 tài khoản trong `TAI_KHOAN` đều lưu mật khẩu đã băm bằng **bcrypt** (`$2b$10$...`), tương thích trực tiếp với `bcryptjs`/`bcrypt` (Node.js), `password_verify()` (PHP), `bcrypt` (Python) và `BCryptPasswordEncoder` (Java Spring).

### Tài khoản đại diện kiểm thử nhanh

| Vai trò | Tên đăng nhập | Mật khẩu mẫu | Mã TK | Đối tượng liên kết |
|---|---|---|---|---|
| Quản trị viên (`ADMIN`) | `admin` | `Admin@123` | `TK001` | `AD001` – Nguyễn Minh Quân |
| Quản trị viên (`ADMIN`) | `admin02` | `Admin@123` | `TK002` | `AD002` – Trần Thị Thu Hà |
| Giảng viên (`GIANG_VIEN`) | `gv001` | `Gv@123456` | `TK003` | `GV001` – TS. Phạm Văn Hưng |
| Doanh nghiệp (`DOANH_NGHIEP`) | `dn001` | `Dn@123456` | `TK013` | `DN001` – VietSoft Solutions |
| Sinh viên (`SINH_VIEN`) | `sv001` | `Sv@123456` | `TK028` | `SV001` – Nguyễn Văn An |

### Dải tài khoản mở rộng

- **Giảng viên**: `gv001` đến `gv010` (mật khẩu chung: `Gv@123456`).
- **Doanh nghiệp**: `dn001` đến `dn015` (mật khẩu chung: `Dn@123456`).
- **Sinh viên**: `sv001` đến `sv050` (mật khẩu chung: `Sv@123456`).
  - `sv001` – `sv025`: Sinh viên khóa K2022 đã hoàn thành thực tập (`HOAN_THANH`), có đầy đủ nhật ký, báo cáo và điểm đánh giá.
  - `sv026` – `sv040`: Sinh viên khóa K2023 đang thực tập (`DANG_THUC_TAP`), có lịch phỏng vấn đạt, nhiều nhật ký và báo cáo tiến độ.
  - `sv041` – `sv045`: Sinh viên đã được tiếp nhận (`DA_TIEP_NHAN`).
  - `sv046` – `sv048`: Sinh viên đã phỏng vấn (`DA_PHONG_VAN`).
  - `sv049` – `sv050`: Sinh viên đã được giảng viên duyệt hồ sơ (`DA_DUYET`), đồng thời có đơn `CHO_DUYET`.

---

## 4. Quy ước trạng thái nghiệp vụ

### `TAI_KHOAN.VAI_TRO` & `TAI_KHOAN.TRANG_THAI`
- `VAI_TRO`: `ADMIN`, `GIANG_VIEN`, `SINH_VIEN`, `DOANH_NGHIEP`
- `TRANG_THAI`: `HOAT_DONG`, `KHOA`, `CHO_KICH_HOAT`

### `DANG_KY_THUC_TAP.TRANG_THAI`
- `CHO_DUYET`: Sinh viên vừa đăng ký ứng tuyển, chờ giảng viên duyệt.
- `DA_DUYET`: Giảng viên đã duyệt hồ sơ, chờ phỏng vấn doanh nghiệp.
- `TU_CHOI`: Hồ sơ/ứng viên không được duyệt hoặc không đạt.
- `DA_PHONG_VAN`: Đã tham gia phỏng vấn theo lịch của doanh nghiệp.
- `DA_TIEP_NHAN`: Doanh nghiệp đồng ý tiếp nhận sinh viên thực tập.
- `DANG_THUC_TAP`: Sinh viên đang trong quá trình thực tập thực tế.
- `HOAN_THANH`: Sinh viên đã kết thúc đợt thực tập và hoàn thành báo cáo.

### Các trạng thái khác
- `DOT_THUC_TAP.TRANG_THAI`: `SAP_MO`, `DANG_MO`, `DANG_DIEN_RA`, `DA_KET_THUC`
- `TIN_TUYEN_DUNG.TRANG_THAI`: `DANG_TUYEN`, `HET_HAN`, `DA_DONG`, `AN`
- `LICH_PHONG_VAN.TRANG_THAI`: `CHO_PHONG_VAN`, `DA_PHONG_VAN`, `DAT`, `KHONG_DAT`, `HUY`
- `NHAT_KY_THUC_TAP.TRANG_THAI_DUYET`: `CHO_DUYET`, `DA_DUYET`, `CAN_CHINH_SUA`
- `BAO_CAO_THUC_TAP.TRANG_THAI`: `DA_NOP`, `DANG_CHAM`, `DA_CHAM`, `YEU_CAU_NOP_LAI`
- `DANH_GIA_THUC_TAP.TRANG_THAI`: `NHAP`, `DA_CONG_BO`

---

## 5. Ghi chú chuyển đổi từ CDM (`nl(3).cdm`) sang PDM

1. **Bổ sung khóa ngoại vật lý**: Trong CDM chỉ biểu diễn liên kết khái niệm (`o:Relationship`), khi chuyển sang CSDL quan hệ đã bổ sung đầy đủ các cột `MA_*` làm khóa ngoại kèm `FOREIGN KEY` và `INDEX` tương ứng cho cả 28 quan hệ (và `ADMIN.MA_TK` để hỗ trợ quản trị viên đăng nhập qua `TAI_KHOAN`).
2. **Chuẩn hóa kiểu dữ liệu**: Trong CDM đa số thuộc tính đang để mặc định `VA8(8)` của PowerDesigner; schema vật lý đã chọn kiểu phù hợp thực tế (`VARCHAR`, `TEXT`, `INT`, `DECIMAL(4,2)`, `DATE`, `DATETIME`).
3. **Trường kỹ thuật**: Bổ sung `CREATED_AT` và `UPDATED_AT` trên các bảng để phục vụ theo dõi dấu vết thời gian tạo/cập nhật trong backend mà không làm thay đổi cấu trúc nghiệp vụ của CDM.

## 6. Cấu hình kết nối ứng dụng PHP

Dashboard đọc dữ liệu từ MySQL qua PDO. Trước khi chạy PHP server, cấu hình các biến môi trường trong PowerShell (tại thư mục gốc project):

```powershell
$env:DB_HOST = '127.0.0.1'
$env:DB_PORT = '3306'
$env:DB_NAME = 'quan_ly_thuc_tap'
$env:DB_USERNAME = 'root'
$env:DB_PASSWORD = 'mat-khau-mysql' # Bỏ dòng này nếu tài khoản MySQL không có mật khẩu
$env:DASHBOARD_STUDENT_ID = 'SV001'

& 'C:\xampp\php\php.exe' -S 127.0.0.1:8080 -t public
```

`DB_USERNAME` phải được thiết lập trong môi trường chạy ứng dụng; `DB_PASSWORD` có thể bỏ qua nếu tài khoản không có mật khẩu. Không lưu thông tin xác thực vào mã nguồn. Dùng tài khoản MySQL riêng, có quyền đọc cần thiết, thay vì `root` ngoài môi trường phát triển. `DASHBOARD_STUDENT_ID` chọn sinh viên hiển thị và mặc định là `SV001`.


---

## 7. Migration chức năng Quản lý CV

Nếu triển khai trang `?page=quan-ly-cv`, hãy sao lưu database trước, sau đó chạy thủ công:

```sql
SOURCE database/migrations/001_create_cv_sinh_vien.sql;
```

Hoặc mở `database/migrations/001_create_cv_sinh_vien.sql` trong phpMyAdmin / Workbench và thực thi riêng file này.

Migration chỉ tạo bảng `CV_SINH_VIEN`, không xóa hoặc cập nhật `SO_YEU_LY_LICH.FILE_CV`. Dữ liệu CV cũ không được tự động chuyển vì cần xác minh tệp vật lý tương ứng còn tồn tại. Không import lại `schema.sql` hoặc `seed.sql` vào database đang sử dụng.

Tệp mới được lưu tại `TieuLuan/storage/cv/{MA_SV}/`, nằm ngoài `public/`. Cấp quyền ghi cho tiến trình PHP trên thư mục `storage/cv` và không commit CV thật vào Git.
