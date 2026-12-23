<?php
declare(strict_types=1);

/** Repository quản lý tài khoản Admin. Mọi truy vấn đều dùng PDO prepared statements. */
final class AdminAccountsRepository
{
    public function __construct(private PDO $pdo) {}

    private function conditions(array $filters, array &$params): string
    {
        $where = [];
        $keyword = trim((string)($filters['q'] ?? ''));
        if ($keyword !== '') {
            $where[] = '(TK.MA_TK LIKE :keyword_code OR TK.TEN_DANG_NHAP LIKE :keyword_username)';
            $params['keyword_code'] = '%' . $keyword . '%';
            $params['keyword_username'] = '%' . $keyword . '%';
        }
        $role = (string)($filters['role'] ?? '');
        if (in_array($role, ['ADMIN','SINH_VIEN','GIANG_VIEN','DOANH_NGHIEP'], true)) {
            $where[] = 'TK.VAI_TRO = :role';
            $params['role'] = $role;
        }
        $status = (string)($filters['status'] ?? '');
        if (in_array($status, ['HOAT_DONG','KHOA','CHO_KICH_HOAT'], true)) {
            $where[] = 'TK.TRANG_THAI = :status';
            $params['status'] = $status;
        }
        $date = (string)($filters['date'] ?? '');
        if ($date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $where[] = 'TK.NGAY_TAO = :created_date';
            $params['created_date'] = $date;
        }
        return $where ? ' WHERE ' . implode(' AND ', $where) : '';
    }

    public function getAccounts(array $filters, int $page, int $perPage): array
    {
        $params = [];
        $where = $this->conditions($filters, $params);
        $offset = ($page - 1) * $perPage;
        $sql = "SELECT TK.MA_TK, TK.MA_ADMIN, TK.TEN_DANG_NHAP, TK.VAI_TRO, TK.TRANG_THAI,
                       TK.NGAY_TAO, TK.CREATED_AT,
                       CASE TK.VAI_TRO
                         WHEN 'ADMIN' THEN AD.HO_TEN
                         WHEN 'SINH_VIEN' THEN SV.HO_TEN
                         WHEN 'GIANG_VIEN' THEN GV.HO_TEN
                         WHEN 'DOANH_NGHIEP' THEN DN.TEN_DN
                       END AS PROFILE_NAME,
                       CASE TK.VAI_TRO
                         WHEN 'ADMIN' THEN AD.EMAIL
                         WHEN 'SINH_VIEN' THEN SV.EMAIL
                         WHEN 'GIANG_VIEN' THEN GV.EMAIL
                         WHEN 'DOANH_NGHIEP' THEN DN.EMAIL
                       END AS PROFILE_EMAIL
                FROM TAI_KHOAN TK
                LEFT JOIN ADMIN AD ON AD.MA_TK=TK.MA_TK
                LEFT JOIN SINH_VIEN SV ON SV.MA_TK=TK.MA_TK
                LEFT JOIN GIANG_VIEN GV ON GV.MA_TK=TK.MA_TK
                LEFT JOIN DOANH_NGHIEP DN ON DN.MA_TK=TK.MA_TK
                {$where}
                ORDER BY TK.NGAY_TAO DESC, TK.CREATED_AT DESC, TK.MA_TK DESC
                LIMIT :limit OFFSET :offset";
        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) $stmt->bindValue(':' . $key, $value, PDO::PARAM_STR);
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function countAccounts(array $filters): int
    {
        $params = [];
        $where = $this->conditions($filters, $params);
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM TAI_KHOAN TK {$where}");
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    public function getAccountById(string $id): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT TK.MA_TK, TK.MA_ADMIN, TK.TEN_DANG_NHAP, TK.VAI_TRO, TK.TRANG_THAI,
                    TK.NGAY_TAO, TK.CREATED_AT, TK.UPDATED_AT,
                    AD.MA_ADMIN AS PROFILE_ID_ADMIN, AD.HO_TEN AS ADMIN_NAME, AD.EMAIL AS ADMIN_EMAIL, AD.SDT AS ADMIN_PHONE,
                    SV.MA_SV, SV.HO_TEN AS STUDENT_NAME, SV.EMAIL AS STUDENT_EMAIL, SV.SDT AS STUDENT_PHONE,
                    SV.LOP AS STUDENT_CLASS, SV.KHOA_HOC AS STUDENT_COHORT, SV.MA_NGANH AS STUDENT_MAJOR_ID,
                    NSV.TEN_NGANH AS STUDENT_MAJOR_NAME,
                    GV.MA_GV, GV.HO_TEN AS TEACHER_NAME, GV.EMAIL AS TEACHER_EMAIL, GV.SDT AS TEACHER_PHONE,
                    GV.HOC_VI AS TEACHER_DEGREE, GV.MA_NGANH AS TEACHER_MAJOR_ID, NGV.TEN_NGANH AS TEACHER_MAJOR_NAME,
                    DN.MA_DN, DN.TEN_DN AS COMPANY_NAME, DN.EMAIL AS COMPANY_EMAIL, DN.SDT AS COMPANY_PHONE,
                    DN.DIA_CHI AS COMPANY_ADDRESS, DN.WEBSITE AS COMPANY_WEBSITE,
                    DN.NGUOI_LIEN_HE AS COMPANY_CONTACT, DN.LINH_VUC AS COMPANY_INDUSTRY
             FROM TAI_KHOAN TK
             LEFT JOIN ADMIN AD ON AD.MA_TK=TK.MA_TK
             LEFT JOIN SINH_VIEN SV ON SV.MA_TK=TK.MA_TK
             LEFT JOIN NGANH NSV ON NSV.MA_NGANH=SV.MA_NGANH
             LEFT JOIN GIANG_VIEN GV ON GV.MA_TK=TK.MA_TK
             LEFT JOIN NGANH NGV ON NGV.MA_NGANH=GV.MA_NGANH
             LEFT JOIN DOANH_NGHIEP DN ON DN.MA_TK=TK.MA_TK
             WHERE TK.MA_TK=:id LIMIT 1"
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public function isUsernameExists(string $username): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM TAI_KHOAN WHERE TEN_DANG_NHAP=:username LIMIT 1');
        $stmt->execute(['username' => $username]);
        return (bool)$stmt->fetchColumn();
    }

    public function createAccount(array $data): string
    {
        // ID có timestamp + entropy; UNIQUE PK là lớp bảo vệ cuối cùng khi có request đồng thời.
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $id = 'TK' . date('ymdHis') . strtoupper(bin2hex(random_bytes(3)));
            try {
                $stmt = $this->pdo->prepare(
                    "INSERT INTO TAI_KHOAN (MA_TK, MA_ADMIN, TEN_DANG_NHAP, MAT_KHAU, VAI_TRO, TRANG_THAI, NGAY_TAO)
                     VALUES (:id, :admin, :username, :password, :role, :status, CURDATE())"
                );
                $stmt->execute([
                    'id' => $id,
                    'admin' => $data['created_by_admin'],
                    'username' => $data['username'],
                    'password' => $data['password_hash'],
                    'role' => $data['role'],
                    'status' => $data['status'],
                ]);
                return $id;
            } catch (PDOException $e) {
                if ($e->getCode() === '23000' && $attempt < 4 && !$this->isUsernameExists($data['username'])) continue;
                throw $e;
            }
        }
        throw new RuntimeException('Không thể tạo mã tài khoản duy nhất. Vui lòng thử lại.');
    }

    public function updateAccountStatus(string $id, string $status): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE TAI_KHOAN SET TRANG_THAI=:status, UPDATED_AT=CURRENT_TIMESTAMP WHERE MA_TK=:id"
        );
        $stmt->execute(['status' => $status, 'id' => $id]);
        if ($stmt->rowCount() < 1) {
            $check = $this->pdo->prepare('SELECT 1 FROM TAI_KHOAN WHERE MA_TK=:id');
            $check->execute(['id' => $id]);
            if (!$check->fetchColumn()) throw new RuntimeException('Tài khoản không tồn tại.');
        }
    }

    public function activeAdminIdsForUpdate(): array
    {
        $stmt = $this->pdo->query(
            "SELECT TK.MA_TK FROM TAI_KHOAN TK INNER JOIN ADMIN AD ON AD.MA_TK=TK.MA_TK WHERE TK.VAI_TRO='ADMIN' AND TK.TRANG_THAI='HOAT_DONG' FOR UPDATE"
        );
        return array_column($stmt->fetchAll(), 'MA_TK');
    }

    /** Khóa bản ghi tài khoản trong transaction trước khi kiểm tra và cập nhật vai trò. */
    public function getAccountByIdForUpdate(string $id): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT MA_TK, TEN_DANG_NHAP, VAI_TRO, TRANG_THAI
             FROM TAI_KHOAN WHERE MA_TK=:id FOR UPDATE"
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /** Phát hiện hồ sơ đã liên kết ở bất kỳ tác nhân nào; không được đổi vai trò khi còn hồ sơ. */
    public function hasLinkedProfile(string $id): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT EXISTS(
                SELECT 1 FROM ADMIN WHERE MA_TK=:admin_id
                UNION ALL SELECT 1 FROM SINH_VIEN WHERE MA_TK=:student_id
                UNION ALL SELECT 1 FROM GIANG_VIEN WHERE MA_TK=:teacher_id
                UNION ALL SELECT 1 FROM DOANH_NGHIEP WHERE MA_TK=:company_id
             )"
        );
        $stmt->execute([
            'admin_id' => $id,
            'student_id' => $id,
            'teacher_id' => $id,
            'company_id' => $id,
        ]);
        return (bool)$stmt->fetchColumn();
    }

    public function updateAccountRole(string $id, string $role): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE TAI_KHOAN SET VAI_TRO=:role, UPDATED_AT=CURRENT_TIMESTAMP WHERE MA_TK=:id"
        );
        $stmt->execute(['role' => $role, 'id' => $id]);
        if ($stmt->rowCount() < 1) {
            $check = $this->pdo->prepare('SELECT 1 FROM TAI_KHOAN WHERE MA_TK=:id');
            $check->execute(['id' => $id]);
            if (!$check->fetchColumn()) throw new RuntimeException('Tài khoản không tồn tại.');
        }
    }

    public function updateAccountPassword(string $id, string $passwordHash): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE TAI_KHOAN SET MAT_KHAU=:password, UPDATED_AT=CURRENT_TIMESTAMP WHERE MA_TK=:id"
        );
        $stmt->execute(['password' => $passwordHash, 'id' => $id]);
        if ($stmt->rowCount() < 1) {
            $check = $this->pdo->prepare('SELECT 1 FROM TAI_KHOAN WHERE MA_TK=:id');
            $check->execute(['id' => $id]);
            if (!$check->fetchColumn()) {
                throw new RuntimeException('Tài khoản không tồn tại.');
            }
        }
    }
}
