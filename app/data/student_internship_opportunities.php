<?php
declare(strict_types=1);

/**
 * Truy vấn cơ hội thực tập. Chỉ đọc dữ liệu, không ghi vào database.
 */
final class StudentInternshipOpportunities
{
    public function __construct(private PDO $pdo) {}

    public function filters(): array
    {
        return [
            'companies' => $this->pdo->query(
                "SELECT DISTINCT DN.MA_DN, DN.TEN_DN
                 FROM DOANH_NGHIEP DN
                 INNER JOIN TIN_TUYEN_DUNG T ON T.MA_DN = DN.MA_DN
                 WHERE T.TRANG_THAI <> 'AN'
                 ORDER BY DN.TEN_DN"
            )->fetchAll(),
            'positions' => $this->pdo->query(
                "SELECT DISTINCT VT.MA_VI_TRI, VT.TEN_VI_TRI
                 FROM VI_TRI_THUC_TAP VT
                 INNER JOIN TIN_TUYEN_DUNG T ON T.MA_VI_TRI = VT.MA_VI_TRI
                 WHERE T.TRANG_THAI <> 'AN'
                 ORDER BY VT.TEN_VI_TRI"
            )->fetchAll(),
            'industries' => $this->pdo->query(
                "SELECT DISTINCT DN.LINH_VUC
                 FROM DOANH_NGHIEP DN
                 INNER JOIN TIN_TUYEN_DUNG T ON T.MA_DN = DN.MA_DN
                 WHERE T.TRANG_THAI <> 'AN' AND DN.LINH_VUC <> ''
                 ORDER BY DN.LINH_VUC"
            )->fetchAll(PDO::FETCH_COLUMN),
            'locations' => $this->pdo->query(
                "SELECT DISTINCT DN.DIA_CHI
                 FROM DOANH_NGHIEP DN
                 INNER JOIN TIN_TUYEN_DUNG T ON T.MA_DN = DN.MA_DN
                 WHERE T.TRANG_THAI <> 'AN' AND DN.DIA_CHI <> ''
                 ORDER BY DN.DIA_CHI"
            )->fetchAll(PDO::FETCH_COLUMN),
        ];
    }

    public function list(array $filters, string $studentCode): array
    {
        $where = ["T.TRANG_THAI <> 'AN'"];
        $params = ['ma_sv' => $studentCode];

        $keyword = trim((string) ($filters['q'] ?? ''));
        if ($keyword !== '') {
            $where[] = "(
                T.TIEU_DE LIKE :kw_title OR T.MO_TA LIKE :kw_desc
                OR DN.TEN_DN LIKE :kw_company OR DN.LINH_VUC LIKE :kw_industry
                OR DN.DIA_CHI LIKE :kw_address OR VT.TEN_VI_TRI LIKE :kw_position
                OR NG.TEN_NGANH LIKE :kw_major
                OR EXISTS (SELECT 1 FROM YEU_CAU_THUC_TAP YS
                           WHERE YS.MA_TIN = T.MA_TIN AND YS.NOI_DUNG_YEU_CAU LIKE :kw_requirement)
            )";
            $like = '%' . $keyword . '%';
            foreach (['kw_title','kw_desc','kw_company','kw_industry','kw_address','kw_position','kw_major','kw_requirement'] as $key) {
                $params[$key] = $like;
            }
        }

        foreach ([
            'company' => ['T.MA_DN', 'company'],
            'position' => ['T.MA_VI_TRI', 'position'],
            'industry' => ['DN.LINH_VUC', 'industry'],
            'location' => ['DN.DIA_CHI', 'location'],
        ] as $key => [$column, $param]) {
            $value = trim((string) ($filters[$key] ?? ''));
            if ($value !== '') {
                $where[] = $column . ' = :' . $param;
                $params[$param] = $value;
            }
        }

        $sql = "SELECT T.MA_TIN, T.MA_DOT, T.TIEU_DE, T.MO_TA, T.NGAY_DANG, T.HAN_NOP,
                       T.TRANG_THAI AS TRANG_THAI_TIN,
                       DN.MA_DN, DN.TEN_DN, DN.DIA_CHI, DN.LINH_VUC, DN.EMAIL AS EMAIL_DN,
                       DN.SDT AS SDT_DN, DN.WEBSITE,
                       VT.MA_VI_TRI, VT.TEN_VI_TRI, VT.MO_TA_CONG_VIEC, T.SO_LUONG,
                       NG.MA_NGANH, NG.TEN_NGANH,
                       D.TEN_DOT, D.HOC_KY, D.NGAY_KET_THUC AS NGAY_KET_THUC_DOT,
                       D.TRANG_THAI AS TRANG_THAI_DOT,
                       CURRENT_DATE AS NGAY_HIEN_TAI,
                       DK.MA_DANG_KY, DK.TRANG_THAI AS TRANG_THAI_DANG_KY,
                       DK.NGAY_DANG_KY,
                       (SELECT GROUP_CONCAT(Y.NOI_DUNG_YEU_CAU ORDER BY Y.MA_YC SEPARATOR '\\n')
                        FROM YEU_CAU_THUC_TAP Y WHERE Y.MA_TIN = T.MA_TIN) AS CAC_YEU_CAU
                FROM TIN_TUYEN_DUNG T
                INNER JOIN DOANH_NGHIEP DN ON DN.MA_DN = T.MA_DN
                INNER JOIN VI_TRI_THUC_TAP VT ON VT.MA_VI_TRI = T.MA_VI_TRI
                INNER JOIN NGANH NG ON NG.MA_NGANH = T.MA_NGANH
                LEFT JOIN DOT_THUC_TAP D ON D.MA_DOT = T.MA_DOT
                LEFT JOIN DANG_KY_THUC_TAP DK
                  ON DK.MA_TIN = T.MA_TIN AND DK.MA_DOT = T.MA_DOT AND DK.MA_SV = :ma_sv
                WHERE " . implode(' AND ', $where) . "
                ORDER BY
                  CASE WHEN T.TRANG_THAI = 'DANG_TUYEN' AND T.HAN_NOP >= CURRENT_DATE
                              AND D.TRANG_THAI = 'DANG_MO' AND D.NGAY_KET_THUC >= CURRENT_DATE
                       THEN 0 ELSE 1 END,
                  T.NGAY_DANG DESC, T.HAN_NOP ASC, T.TIEU_DE ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $items = $stmt->fetchAll();
        foreach ($items as &$item) {
            $item['CO_THE_UNG_TUYEN'] = self::canApply($item);
            $item['TRANG_THAI_HIEN_THI'] = self::jobStatusLabel($item);
        }
        unset($item);
        return $items;
    }

    public function detail(string $jobCode, string $studentCode): ?array
    {
        if ($jobCode === '' || !preg_match('/^[A-Za-z0-9_-]{1,20}$/', $jobCode)) {
            return null;
        }

        $stmt = $this->pdo->prepare(
            "SELECT T.MA_TIN, T.MA_DOT, T.TIEU_DE, T.MO_TA, T.NGAY_DANG, T.HAN_NOP,
                    T.TRANG_THAI AS TRANG_THAI_TIN,
                    DN.MA_DN, DN.TEN_DN, DN.DIA_CHI, DN.LINH_VUC, DN.EMAIL AS EMAIL_DN,
                    DN.SDT AS SDT_DN, DN.WEBSITE, DN.MO_TA AS MO_TA_DN,
                    VT.MA_VI_TRI, VT.TEN_VI_TRI, VT.MO_TA_CONG_VIEC, T.SO_LUONG,
                    NG.MA_NGANH, NG.TEN_NGANH,
                    D.TEN_DOT, D.HOC_KY, D.NGAY_BAT_DAU, D.NGAY_KET_THUC,
                    D.TRANG_THAI AS TRANG_THAI_DOT,
                    CURRENT_DATE AS NGAY_HIEN_TAI,
                    DK.MA_DANG_KY, DK.TRANG_THAI AS TRANG_THAI_DANG_KY, DK.NGAY_DANG_KY
             FROM TIN_TUYEN_DUNG T
             INNER JOIN DOANH_NGHIEP DN ON DN.MA_DN = T.MA_DN
             INNER JOIN VI_TRI_THUC_TAP VT ON VT.MA_VI_TRI = T.MA_VI_TRI
             INNER JOIN NGANH NG ON NG.MA_NGANH = T.MA_NGANH
             LEFT JOIN DOT_THUC_TAP D ON D.MA_DOT = T.MA_DOT
             LEFT JOIN DANG_KY_THUC_TAP DK
               ON DK.MA_TIN = T.MA_TIN AND DK.MA_DOT = T.MA_DOT AND DK.MA_SV = :ma_sv
             WHERE T.MA_TIN = :ma_tin AND T.TRANG_THAI <> 'AN'
             LIMIT 1"
        );
        $stmt->execute(['ma_sv' => $studentCode, 'ma_tin' => $jobCode]);
        $item = $stmt->fetch();
        if (!$item) return null;

        $requirements = $this->pdo->prepare(
            'SELECT MA_YC, NOI_DUNG_YEU_CAU FROM YEU_CAU_THUC_TAP
             WHERE MA_TIN = :ma_tin ORDER BY MA_YC'
        );
        $requirements->execute(['ma_tin' => $jobCode]);
        $item['requirements'] = $requirements->fetchAll();
        $item['CO_THE_UNG_TUYEN'] = self::canApply($item);
        $item['TRANG_THAI_HIEN_THI'] = self::jobStatusLabel($item);
        return $item;
    }

    public static function canApply(array $item): bool
    {
        return (string) ($item['TRANG_THAI_TIN'] ?? '') === 'DANG_TUYEN'
            && (string) ($item['HAN_NOP'] ?? '') >= (string) ($item['NGAY_HIEN_TAI'] ?? date('Y-m-d'))
            && !empty($item['MA_DOT'])
            && (string) ($item['TRANG_THAI_DOT'] ?? '') === 'DANG_MO'
            && (string) ($item['NGAY_KET_THUC_DOT'] ?? $item['NGAY_KET_THUC'] ?? '') >= (string) ($item['NGAY_HIEN_TAI'] ?? date('Y-m-d'))
            && empty($item['MA_DANG_KY']);
    }

    public static function jobStatusLabel(array $item): string
    {
        $status = (string) ($item['TRANG_THAI_TIN'] ?? '');
        $today = (string) ($item['NGAY_HIEN_TAI'] ?? date('Y-m-d'));

        if ($status === 'HET_HAN' || ($status === 'DANG_TUYEN' && (string) ($item['HAN_NOP'] ?? '') < $today)) {
            return 'Hết hạn';
        }
        if ($status === 'DA_DONG') {
            return 'Đã đóng';
        }
        if ($status !== 'DANG_TUYEN') {
            return 'Không khả dụng';
        }
        if (empty($item['MA_DOT'])) {
            return 'Chưa gắn đợt thực tập';
        }
        if ((string) ($item['NGAY_KET_THUC'] ?? $item['NGAY_KET_THUC_DOT'] ?? '') !== ''
            && (string) ($item['NGAY_KET_THUC'] ?? $item['NGAY_KET_THUC_DOT']) < $today) {
            return 'Đợt thực tập đã kết thúc';
        }

        return match ((string) ($item['TRANG_THAI_DOT'] ?? '')) {
            'DANG_MO' => 'Đang tuyển',
            'SAP_MO' => 'Đợt thực tập chưa mở',
            'DANG_DIEN_RA' => 'Đợt thực tập đang diễn ra',
            'DA_KET_THUC' => 'Đợt thực tập đã kết thúc',
            default => 'Chưa thể đăng ký',
        };
    }

    public static function applyUnavailableMessage(array $item): string
    {
        $today = (string) ($item['NGAY_HIEN_TAI'] ?? date('Y-m-d'));
        if (!empty($item['MA_DANG_KY'])) {
            return 'Bạn đã có hồ sơ đăng ký cho cơ hội này.';
        }
        if ((string) ($item['TRANG_THAI_TIN'] ?? '') === 'HET_HAN'
            || ((string) ($item['HAN_NOP'] ?? '') !== '' && (string) $item['HAN_NOP'] < $today)) {
            return 'Tin tuyển dụng đã hết hạn nhận đăng ký.';
        }
        if ((string) ($item['TRANG_THAI_TIN'] ?? '') === 'DA_DONG') {
            return 'Doanh nghiệp đã đóng tin tuyển dụng này.';
        }
        if (empty($item['MA_DOT'])) {
            return 'Tin tuyển dụng chưa được liên kết với đợt thực tập của Khoa.';
        }
        $periodStatus = (string) ($item['TRANG_THAI_DOT'] ?? '');
        if ($periodStatus === 'SAP_MO') {
            return 'Đợt thực tập chưa mở đăng ký.';
        }
        if ($periodStatus === 'DANG_DIEN_RA') {
            return 'Đợt thực tập đang diễn ra, hiện không nhận đăng ký mới.';
        }
        if ($periodStatus === 'DA_KET_THUC'
            || ((string) ($item['NGAY_KET_THUC'] ?? '') !== '' && (string) $item['NGAY_KET_THUC'] < $today)) {
            return 'Đợt thực tập đã kết thúc.';
        }
        if ($periodStatus !== 'DANG_MO') {
            return 'Đợt thực tập hiện không ở trạng thái cho phép đăng ký.';
        }
        return 'Hiện tại bạn chưa thể đăng ký cơ hội này.';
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
