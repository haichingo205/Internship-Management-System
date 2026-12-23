<?php
declare(strict_types=1);

/**
 * Truy vấn dữ liệu trang Đợt thực tập. Không ghi hoặc thay đổi schema.
 */
final class StudentInternshipPeriods
{
    private const STATUSES = ['SAP_MO', 'DANG_MO', 'DANG_DIEN_RA', 'DA_KET_THUC'];

    public function __construct(private PDO $pdo) {}

    public function years(): array
    {
        return $this->pdo->query(
            'SELECT MA_NAM_HOC, TEN_NAM_HOC
             FROM NAM_HOC
             ORDER BY NGAY_BAT_DAU DESC, TEN_NAM_HOC DESC'
        )->fetchAll();
    }

    public function list(string $keyword = '', string $year = '', string $status = ''): array
    {
        $where = [];
        $params = [];
        if ($keyword !== '') {
            $where[] = '(D.MA_DOT LIKE :keyword_code OR D.TEN_DOT LIKE :keyword_name OR D.HOC_KY LIKE :keyword_term OR N.TEN_NAM_HOC LIKE :keyword_year)';
            $like = '%' . $keyword . '%';
            $params += [
                'keyword_code' => $like,
                'keyword_name' => $like,
                'keyword_term' => $like,
                'keyword_year' => $like,
            ];
        }
        if ($year !== '') {
            $where[] = 'D.MA_NAM_HOC = :year_code';
            $params['year_code'] = $year;
        }
        if (in_array($status, self::STATUSES, true)) {
            $where[] = 'D.TRANG_THAI = :status';
            $params['status'] = $status;
        }

        $sql = "SELECT D.MA_DOT, D.TEN_DOT, D.MA_NAM_HOC, D.HOC_KY,
                       D.NGAY_BAT_DAU, D.NGAY_KET_THUC, D.TRANG_THAI,
                       N.TEN_NAM_HOC,
                       (SELECT COUNT(*) FROM TIN_TUYEN_DUNG T WHERE T.MA_DOT = D.MA_DOT AND T.TRANG_THAI <> 'AN') AS SO_TIN,
                       (SELECT COUNT(*) FROM TIN_TUYEN_DUNG T
                        WHERE T.MA_DOT = D.MA_DOT AND T.TRANG_THAI <> 'AN'
                          AND T.TRANG_THAI = 'DANG_TUYEN'
                          AND T.HAN_NOP >= CURRENT_DATE
                          AND D.NGAY_KET_THUC >= CURRENT_DATE) AS SO_TIN_DANG_TUYEN
                FROM DOT_THUC_TAP D
                INNER JOIN NAM_HOC N ON N.MA_NAM_HOC = D.MA_NAM_HOC";
        if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
        $sql .= " ORDER BY FIELD(D.TRANG_THAI, 'DANG_MO', 'SAP_MO', 'DANG_DIEN_RA', 'DA_KET_THUC'),
                          D.NGAY_BAT_DAU DESC, D.MA_DOT ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function detail(string $periodId, string $studentCode): ?array
    {
        if ($periodId === '' || !preg_match('/^[A-Za-z0-9_-]{1,20}$/', $periodId)) return null;

        $stmt = $this->pdo->prepare(
            'SELECT D.MA_DOT, D.TEN_DOT, D.MA_NAM_HOC, D.HOC_KY,
                    D.NGAY_BAT_DAU, D.NGAY_KET_THUC, D.TRANG_THAI, N.TEN_NAM_HOC, CURRENT_DATE AS NGAY_HIEN_TAI
             FROM DOT_THUC_TAP D
             INNER JOIN NAM_HOC N ON N.MA_NAM_HOC = D.MA_NAM_HOC
             WHERE D.MA_DOT = :period_id LIMIT 1'
        );
        $stmt->execute(['period_id' => $periodId]);
        $period = $stmt->fetch();
        if (!$period) return null;

        $jobs = $this->pdo->prepare(
            "SELECT T.MA_TIN, T.TIEU_DE, T.MO_TA, T.NGAY_DANG, T.HAN_NOP, T.TRANG_THAI AS TRANG_THAI_TIN,
                    DN.TEN_DN, VT.TEN_VI_TRI, NG.TEN_NGANH,
                    (SELECT GROUP_CONCAT(Y.NOI_DUNG_YEU_CAU ORDER BY Y.MA_YC SEPARATOR '\\n')
                     FROM YEU_CAU_THUC_TAP Y WHERE Y.MA_TIN = T.MA_TIN) AS CAC_YEU_CAU,
                    (SELECT DK.TRANG_THAI FROM DANG_KY_THUC_TAP DK
                     WHERE DK.MA_TIN = T.MA_TIN AND DK.MA_DOT = T.MA_DOT AND DK.MA_SV = :student_code
                     ORDER BY DK.NGAY_DANG_KY DESC LIMIT 1) AS TRANG_THAI_CA_NHAN
             FROM TIN_TUYEN_DUNG T
             INNER JOIN DOANH_NGHIEP DN ON DN.MA_DN = T.MA_DN
             INNER JOIN VI_TRI_THUC_TAP VT ON VT.MA_VI_TRI = T.MA_VI_TRI
             INNER JOIN NGANH NG ON NG.MA_NGANH = T.MA_NGANH
             WHERE T.MA_DOT = :period_id AND T.TRANG_THAI <> 'AN'
             ORDER BY T.NGAY_DANG DESC, T.TIEU_DE"
        );
        $jobs->execute(['student_code' => $studentCode, 'period_id' => $periodId]);
        $period['jobs'] = $jobs->fetchAll();

        $registration = $this->pdo->prepare(
            'SELECT TRANG_THAI, COUNT(*) AS SO_LUONG_TIN
             FROM DANG_KY_THUC_TAP
             WHERE MA_SV = :student_code AND MA_DOT = :period_id
             GROUP BY TRANG_THAI'
        );
        $registration->execute(['student_code' => $studentCode, 'period_id' => $periodId]);
        $period['registrations'] = $registration->fetchAll();

        // Kết quả học tập chỉ lưu điểm, tín chỉ và xếp loại; không có danh mục học phần.
        $academic = $this->pdo->prepare(
            'SELECT COALESCE(SUM(K.TIN_CHI), 0) AS TONG_TIN_CHI,
                    CASE WHEN COALESCE(SUM(K.TIN_CHI), 0) > 0
                         THEN ROUND(SUM(K.DIEM_TONG_KET * K.TIN_CHI) / SUM(K.TIN_CHI), 2)
                         ELSE NULL END AS GPA_TICH_LUY,
                    COUNT(K.MA_KQ) AS SO_BAN_GHI
             FROM SINH_VIEN SV
             LEFT JOIN SO_YEU_LY_LICH SY ON SY.MA_SV = SV.MA_SV
             LEFT JOIN KET_QUA_HOC_TAP K ON K.MA_SYLL = SY.MA_SYLL
             WHERE SV.MA_SV = :student_code'
        );
        $academic->execute(['student_code' => $studentCode]);
        $period['academic'] = $academic->fetch() ?: [
            'TONG_TIN_CHI' => 0,
            'GPA_TICH_LUY' => null,
            'SO_BAN_GHI' => 0,
        ];

        return $period;
    }

    public static function statusLabel(string $status): string
    {
        return [
            'SAP_MO' => 'Sắp mở',
            'DANG_MO' => 'Đang mở đăng ký',
            'DANG_DIEN_RA' => 'Đang diễn ra',
            'DA_KET_THUC' => 'Đã kết thúc',
        ][$status] ?? 'Chưa xác định';
    }

    public static function statusClass(string $status): string
    {
        return [
            'SAP_MO' => 'bg-warning-container text-on-warning-container',
            'DANG_MO' => 'bg-success-container text-on-success-container',
            'DANG_DIEN_RA' => 'bg-info-container text-on-info-container',
            'DA_KET_THUC' => 'bg-surface-secondary border border-border text-text-muted',
        ][$status] ?? 'bg-surface-secondary text-text-muted';
    }

    public static function jobStatusLabel(string $status): string
    {
        return [
            'DANG_TUYEN' => 'Đang tuyển',
            'HET_HAN' => 'Hết hạn',
            'DA_DONG' => 'Đã đóng',
            'AN' => 'Đã ẩn',
        ][$status] ?? 'Chưa xác định';
    }

    public static function registrationStatusLabel(string $status): string
    {
        return [
            'CHO_DUYET' => 'Chờ duyệt',
            'DA_DUYET' => 'Đã duyệt',
            'TU_CHOI' => 'Từ chối',
            'DA_PHONG_VAN' => 'Đã phỏng vấn',
            'DA_TIEP_NHAN' => 'Đã tiếp nhận',
            'DANG_THUC_TAP' => 'Đang thực tập',
            'HOAN_THANH' => 'Hoàn thành',
        ][$status] ?? $status;
    }
}
