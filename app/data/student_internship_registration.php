<?php
declare(strict_types=1);

/**
 * Nghiệp vụ đăng ký thực tập. Mã sinh viên luôn lấy từ session ở front controller.
 */
final class StudentInternshipRegistration
{
    public function __construct(private PDO $pdo) {}

    public function formData(string $studentCode): array
    {
        $studentQuery = $this->pdo->prepare(
            'SELECT SV.MA_SV, SV.HO_TEN, SV.MA_NGANH, N.TEN_NGANH, SV.LOP, SV.KHOA_HOC,
                    SV.EMAIL, SV.SDT, TK.TEN_DANG_NHAP
             FROM SINH_VIEN SV
             INNER JOIN NGANH N ON N.MA_NGANH = SV.MA_NGANH
             INNER JOIN TAI_KHOAN TK ON TK.MA_TK = SV.MA_TK
             WHERE SV.MA_SV = :ma_sv AND TK.VAI_TRO = \'SINH_VIEN\'
             LIMIT 1'
        );
        $studentQuery->execute(['ma_sv' => $studentCode]);
        $student = $studentQuery->fetch();
        if (!$student) {
            throw new DomainException('Không tìm thấy hồ sơ sinh viên của tài khoản đang đăng nhập.');
        }

        $academicQuery = $this->pdo->prepare(
            'SELECT COALESCE(SUM(K.TIN_CHI), 0) AS TONG_TIN_CHI,
                    CASE WHEN COALESCE(SUM(K.TIN_CHI), 0) > 0
                         THEN ROUND(SUM(K.DIEM_TONG_KET * K.TIN_CHI) / SUM(K.TIN_CHI), 2)
                         ELSE NULL END AS GPA_TICH_LUY,
                    COUNT(K.MA_KQ) AS SO_BAN_GHI
             FROM SO_YEU_LY_LICH SY
             LEFT JOIN KET_QUA_HOC_TAP K ON K.MA_SYLL = SY.MA_SYLL
             WHERE SY.MA_SV = :ma_sv'
        );
        $academicQuery->execute(['ma_sv' => $studentCode]);
        $academic = $academicQuery->fetch() ?: [
            'TONG_TIN_CHI' => 0, 'GPA_TICH_LUY' => null, 'SO_BAN_GHI' => 0,
        ];

        $cv = $this->findDefaultCv($studentCode);

        $periods = $this->pdo->query(
            'SELECT D.MA_DOT, D.TEN_DOT, D.HOC_KY, D.NGAY_BAT_DAU, D.NGAY_KET_THUC,
                    D.TRANG_THAI, N.TEN_NAM_HOC, CURRENT_DATE AS NGAY_HIEN_TAI
             FROM DOT_THUC_TAP D
             INNER JOIN NAM_HOC N ON N.MA_NAM_HOC = D.MA_NAM_HOC
             ORDER BY FIELD(D.TRANG_THAI, \'DANG_MO\', \'SAP_MO\', \'DANG_DIEN_RA\', \'DA_KET_THUC\'),
                      D.NGAY_BAT_DAU DESC, D.MA_DOT'
        )->fetchAll();

        $jobsQuery = $this->pdo->prepare(
            "SELECT T.MA_TIN, T.MA_DOT, T.TIEU_DE, T.MO_TA, T.NGAY_DANG, T.HAN_NOP,
                    T.TRANG_THAI AS TRANG_THAI_TIN, DN.TEN_DN, VT.TEN_VI_TRI, T.SO_LUONG,
                    NG.TEN_NGANH,
                    DK.MA_DANG_KY AS MA_DANG_KY_DA_CO, DK.TRANG_THAI AS TRANG_THAI_DA_CO
             FROM TIN_TUYEN_DUNG T
             INNER JOIN DOANH_NGHIEP DN ON DN.MA_DN = T.MA_DN
             INNER JOIN VI_TRI_THUC_TAP VT ON VT.MA_VI_TRI = T.MA_VI_TRI
             INNER JOIN NGANH NG ON NG.MA_NGANH = T.MA_NGANH
             LEFT JOIN DANG_KY_THUC_TAP DK
               ON DK.MA_TIN = T.MA_TIN AND DK.MA_DOT = T.MA_DOT AND DK.MA_SV = :ma_sv
             WHERE T.MA_DOT IS NOT NULL AND T.TRANG_THAI <> 'AN'
             ORDER BY T.MA_DOT, T.HAN_NOP, T.TIEU_DE"
        );
        $jobsQuery->execute(['ma_sv' => $studentCode]);
        $jobsByPeriod = [];
        foreach ($jobsQuery->fetchAll() as $job) {
            $jobsByPeriod[(string) $job['MA_DOT']][] = $job;
        }

        $missing = [];
        foreach ([
            'HO_TEN' => 'Họ và tên',
            'MA_SV' => 'Mã sinh viên',
            'TEN_NGANH' => 'Ngành học',
            'LOP' => 'Lớp',
            'KHOA_HOC' => 'Khóa học',
            'EMAIL' => 'Email',
            'SDT' => 'Số điện thoại',
        ] as $field => $label) {
            if (trim((string) ($student[$field] ?? '')) === '') $missing[] = $label;
        }

        return [
            'student' => $student,
            'academic' => $academic,
            'cv' => $cv,
            'periods' => $periods,
            'jobsByPeriod' => $jobsByPeriod,
            'missingStudentFields' => $missing,
        ];
    }

    /**
     * Tạo đơn trong transaction. Unique key UQ_DK_SV_TIN_DOT vẫn là lớp bảo vệ cuối.
     */
    public function create(string $studentCode, string $periodCode, string $jobCode, string $note): array
    {
        foreach ([$studentCode, $periodCode, $jobCode] as $code) {
            if ($code === '' || !preg_match('/^[A-Za-z0-9_-]{1,20}$/', $code)) {
                throw new InvalidArgumentException('Mã đợt hoặc mã tin tuyển dụng không hợp lệ.');
            }
        }
        $note = trim($note);
        if (function_exists('mb_strlen') ? mb_strlen($note, 'UTF-8') > 5000 : strlen($note) > 5000) {
            throw new InvalidArgumentException('Ghi chú không được vượt quá 5.000 ký tự.');
        }

        $this->pdo->beginTransaction();
        try {
            // Khóa dòng sinh viên để tuần tự hóa các lần gửi đăng ký của cùng tài khoản.
            $studentLock = $this->pdo->prepare(
                'SELECT SV.MA_SV, SV.HO_TEN, SV.MA_NGANH, SV.LOP, SV.KHOA_HOC, SV.EMAIL, SV.SDT
                 FROM SINH_VIEN SV WHERE SV.MA_SV = :ma_sv FOR UPDATE'
            );
            $studentLock->execute(['ma_sv' => $studentCode]);
            $student = $studentLock->fetch();
            if (!$student) throw new DomainException('Không tìm thấy sinh viên đang đăng nhập.');

            foreach (['HO_TEN', 'MA_NGANH', 'LOP', 'KHOA_HOC', 'EMAIL', 'SDT'] as $field) {
                if (trim((string) ($student[$field] ?? '')) === '') {
                    throw new DomainException('Hồ sơ sinh viên còn thiếu thông tin bắt buộc. Vui lòng cập nhật Hồ sơ cá nhân trước khi đăng ký.');
                }
            }

            $periodQuery = $this->pdo->prepare(
                'SELECT MA_DOT, TRANG_THAI, NGAY_KET_THUC, CURRENT_DATE AS NGAY_HIEN_TAI FROM DOT_THUC_TAP WHERE MA_DOT = :ma_dot FOR UPDATE'
            );
            $periodQuery->execute(['ma_dot' => $periodCode]);
            $period = $periodQuery->fetch();
            if (!$period) throw new DomainException('Đợt thực tập không tồn tại hoặc đã bị xóa.');
            if ($period['TRANG_THAI'] !== 'DANG_MO') {
                throw new DomainException('Đợt thực tập hiện không mở đăng ký.');
            }
            if ((string) $period['NGAY_KET_THUC'] < (string) $period['NGAY_HIEN_TAI']) {
                throw new DomainException('Đợt thực tập đã kết thúc theo ngày kết thúc được lưu trong hệ thống.');
            }

            $jobQuery = $this->pdo->prepare(
                'SELECT MA_TIN, MA_DOT, TRANG_THAI, HAN_NOP, CURRENT_DATE AS NGAY_HIEN_TAI
                 FROM TIN_TUYEN_DUNG WHERE MA_TIN = :ma_tin FOR UPDATE'
            );
            $jobQuery->execute(['ma_tin' => $jobCode]);
            $job = $jobQuery->fetch();
            if (!$job || (string) $job['MA_DOT'] !== $periodCode) {
                throw new DomainException('Tin tuyển dụng không thuộc đợt thực tập đã chọn.');
            }
            if ($job['TRANG_THAI'] !== 'DANG_TUYEN') {
                throw new DomainException('Tin tuyển dụng đã đóng hoặc không còn nhận hồ sơ.');
            }
            if ((string) $job['HAN_NOP'] < (string) $job['NGAY_HIEN_TAI']) {
                throw new DomainException('Tin tuyển dụng đã quá hạn nộp hồ sơ.');
            }

            $duplicate = $this->pdo->prepare(
                'SELECT MA_DANG_KY, NGAY_DANG_KY, TRANG_THAI
                 FROM DANG_KY_THUC_TAP
                 WHERE MA_SV = :ma_sv AND MA_TIN = :ma_tin AND MA_DOT = :ma_dot
                 LIMIT 1'
            );
            $duplicate->execute(['ma_sv' => $studentCode, 'ma_tin' => $jobCode, 'ma_dot' => $periodCode]);
            $existing = $duplicate->fetch();
            if ($existing) {
                $this->pdo->commit();
                return ['duplicate' => true, 'registration' => $existing];
            }

            $registrationCode = 'DK' . strtoupper(bin2hex(random_bytes(9)));
            $insert = $this->pdo->prepare(
                'INSERT INTO DANG_KY_THUC_TAP
                 (MA_DANG_KY, MA_SV, MA_TIN, MA_DOT, MA_GV, NGAY_DANG_KY, TRANG_THAI, NGAY_DUYET, GHI_CHU)
                 VALUES (:ma_dang_ky, :ma_sv, :ma_tin, :ma_dot, NULL, CURRENT_TIMESTAMP, \'CHO_DUYET\', NULL, :ghi_chu)'
            );
            $insert->execute([
                'ma_dang_ky' => $registrationCode,
                'ma_sv' => $studentCode,
                'ma_tin' => $jobCode,
                'ma_dot' => $periodCode,
                'ghi_chu' => $note !== '' ? $note : null,
            ]);

            $resultQuery = $this->pdo->prepare(
                'SELECT MA_DANG_KY, NGAY_DANG_KY, TRANG_THAI
                 FROM DANG_KY_THUC_TAP WHERE MA_DANG_KY = :id LIMIT 1'
            );
            $resultQuery->execute(['id' => $registrationCode]);
            $registration = $resultQuery->fetch();
            $this->pdo->commit();
            return ['duplicate' => false, 'registration' => $registration ?: [
                'MA_DANG_KY' => $registrationCode,
                'NGAY_DANG_KY' => date('Y-m-d H:i:s'),
                'TRANG_THAI' => 'CHO_DUYET',
            ]];
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            if ($error instanceof PDOException && (string) $error->getCode() === '23000' && (int) ($error->errorInfo[1] ?? 0) === 1062) {
                throw new DomainException('Bạn đã gửi đơn đăng ký cho tin tuyển dụng này trong đợt thực tập. Hệ thống không tạo đơn trùng.');
            }
            throw $error;
        }
    }

    private function findDefaultCv(string $studentCode): array
    {
        try {
            $query = $this->pdo->prepare(
                'SELECT MA_CV, TEN_FILE_GOC, DUONG_DAN, LA_MAC_DINH
                 FROM CV_SINH_VIEN
                 WHERE MA_SV = :ma_sv AND LA_MAC_DINH = 1
                 LIMIT 1'
            );
            $query->execute(['ma_sv' => $studentCode]);
            $cv = $query->fetch();
            if ($cv) return ['available' => true, 'source' => 'cv_sinh_vien', 'file' => $cv];
        } catch (PDOException $error) {
            // CV_SINH_VIEN được tạo bởi migration riêng; fallback trường FILE_CV legacy.
            error_log('CV_SINH_VIEN lookup unavailable: ' . $error->getMessage());
        }

        $legacy = $this->pdo->prepare(
            'SELECT FILE_CV FROM SO_YEU_LY_LICH WHERE MA_SV = :ma_sv LIMIT 1'
        );
        $legacy->execute(['ma_sv' => $studentCode]);
        $path = $legacy->fetchColumn();
        if (is_string($path) && trim($path) !== '') {
            return ['available' => true, 'source' => 'so_yeu_ly_lich', 'file' => ['TEN_FILE_GOC' => basename($path), 'DUONG_DAN' => $path]];
        }
        return ['available' => false, 'source' => 'none', 'file' => null];
    }
}
