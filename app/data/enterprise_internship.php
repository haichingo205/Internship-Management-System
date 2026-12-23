<?php
declare(strict_types=1);

/**
 * Dữ liệu thực tập sinh dành cho Cổng Doanh nghiệp.
 * Mọi truy vấn đều xác minh quyền sở hữu qua DK -> TIN_TUYEN_DUNG -> DOANH_NGHIEP.
 */
final class EnterpriseInternshipRepository
{
    private const OFFICIAL_STATUSES = ['DA_TIEP_NHAN', 'DANG_THUC_TAP', 'HOAN_THANH'];

    public function __construct(private PDO $pdo) {}

    public function detail(string $companyId, string $assignmentId): ?array
    {
        $sql = "SELECT DK.MA_DANG_KY, DK.MA_SV, DK.MA_TIN, DK.MA_DOT, DK.MA_GV,
                       DK.NGAY_DANG_KY, DK.NGAY_DUYET, DK.TRANG_THAI AS TRANG_THAI_DANG_KY,
                       SV.HO_TEN, SV.LOP, SV.KHOA_HOC, SV.EMAIL, SV.SDT, SV.NGAY_SINH,
                       SV.GIOI_TINH, SV.DIA_CHI, SV.MA_NGANH, NG.TEN_NGANH,
                       TT.TIEU_DE AS TEN_TIN, VT.TEN_VI_TRI,
                       DN.MA_DN, DN.TEN_DN,
                       DT.TEN_DOT, DT.HOC_KY, DT.NGAY_BAT_DAU, DT.NGAY_KET_THUC,
                       DT.TRANG_THAI AS TRANG_THAI_DOT
                FROM DANG_KY_THUC_TAP DK
                INNER JOIN TIN_TUYEN_DUNG TT ON TT.MA_TIN = DK.MA_TIN
                INNER JOIN DOANH_NGHIEP DN ON DN.MA_DN = TT.MA_DN
                INNER JOIN SINH_VIEN SV ON SV.MA_SV = DK.MA_SV
                LEFT JOIN NGANH NG ON NG.MA_NGANH = SV.MA_NGANH
                LEFT JOIN VI_TRI_THUC_TAP VT ON VT.MA_VI_TRI = TT.MA_VI_TRI
                LEFT JOIN DOT_THUC_TAP DT ON DT.MA_DOT = DK.MA_DOT
                WHERE DK.MA_DANG_KY = :assignment AND DN.MA_DN = :company
                LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['assignment' => $assignmentId, 'company' => $companyId]);
        $assignment = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$assignment) return null;

        $assignment['BAO_CAO'] = $this->reports($companyId, $assignmentId);
        $assignment['DANH_GIA'] = $this->evaluations($companyId, $assignmentId);
        $assignment['SO_BAO_CAO'] = count($assignment['BAO_CAO']);
        $assignment['SO_DANH_GIA'] = count($assignment['DANH_GIA']);
        return $assignment;
    }

    public function reports(string $companyId, string $assignmentId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT BC.MA_BC, BC.TIEU_DE, BC.NOI_DUNG, BC.FILE_DINH_KEM,
                    BC.NGAY_NOP, BC.TRANG_THAI, BC.CREATED_AT, BC.UPDATED_AT, DK.MA_SV
             FROM BAO_CAO_THUC_TAP BC
             INNER JOIN DANG_KY_THUC_TAP DK ON DK.MA_DANG_KY = BC.MA_DANG_KY
             INNER JOIN TIN_TUYEN_DUNG TT ON TT.MA_TIN = DK.MA_TIN
             WHERE BC.MA_DANG_KY = :assignment AND TT.MA_DN = :company
             ORDER BY BC.NGAY_NOP DESC, BC.CREATED_AT DESC, BC.MA_BC DESC"
        );
        $stmt->execute(['assignment' => $assignmentId, 'company' => $companyId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$row) {
            $row['FILE_AVAILABLE'] = self::reportFilePath((string)($row['MA_SV'] ?? ''), (string)($row['FILE_DINH_KEM'] ?? '')) !== '';
        }
        unset($row);
        return $rows;
    }

    public function evaluations(string $companyId, string $assignmentId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT DG.MA_DG, DG.MA_BC, DG.MA_GV, DG.DIEM, DG.NHAN_XET,
                    DG.NGAY_DANH_GIA, DG.TRANG_THAI,
                    BC.TIEU_DE AS TEN_BAO_CAO, GV.HO_TEN AS TEN_GIANG_VIEN
             FROM DANH_GIA_THUC_TAP DG
             INNER JOIN BAO_CAO_THUC_TAP BC ON BC.MA_BC = DG.MA_BC
             INNER JOIN DANG_KY_THUC_TAP DK ON DK.MA_DANG_KY = BC.MA_DANG_KY
             INNER JOIN TIN_TUYEN_DUNG TT ON TT.MA_TIN = DK.MA_TIN
             LEFT JOIN GIANG_VIEN GV ON GV.MA_GV = DG.MA_GV
             WHERE DK.MA_DANG_KY = :assignment AND TT.MA_DN = :company
             ORDER BY DG.NGAY_DANH_GIA DESC, DG.CREATED_AT DESC, DG.MA_DG DESC"
        );
        $stmt->execute(['assignment' => $assignmentId, 'company' => $companyId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    /** Chi tiết một báo cáo, luôn giới hạn theo doanh nghiệp sở hữu tin tuyển dụng. */
    public function reportDetail(string $companyId, string $reportId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT BC.MA_BC, BC.MA_DANG_KY, BC.TIEU_DE, BC.NOI_DUNG, BC.FILE_DINH_KEM,
                    BC.NGAY_NOP, BC.TRANG_THAI, BC.CREATED_AT, BC.UPDATED_AT,
                    DK.MA_SV, DK.TRANG_THAI AS TRANG_THAI_THUC_TAP,
                    SV.HO_TEN, SV.LOP, SV.KHOA_HOC, SV.EMAIL,
                    DT.TEN_DOT, DT.HOC_KY, DT.NGAY_BAT_DAU, DT.NGAY_KET_THUC,
                    DN.MA_DN, DN.TEN_DN
             FROM BAO_CAO_THUC_TAP BC
             INNER JOIN DANG_KY_THUC_TAP DK ON DK.MA_DANG_KY = BC.MA_DANG_KY
             INNER JOIN TIN_TUYEN_DUNG TT ON TT.MA_TIN = DK.MA_TIN
             INNER JOIN DOANH_NGHIEP DN ON DN.MA_DN = TT.MA_DN
             INNER JOIN SINH_VIEN SV ON SV.MA_SV = DK.MA_SV
             LEFT JOIN DOT_THUC_TAP DT ON DT.MA_DOT = DK.MA_DOT
             WHERE BC.MA_BC = :report AND DN.MA_DN = :company
             LIMIT 1"
        );
        $stmt->execute(['report' => $reportId, 'company' => $companyId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) return null;
        $row['FILE_AVAILABLE'] = self::reportFilePath((string)$row['MA_SV'], (string)($row['FILE_DINH_KEM'] ?? '')) !== '';
        return $row;
    }

    /** Các đánh giá hiện có của báo cáo; bản ghi do giảng viên tạo, chỉ đọc ở cổng doanh nghiệp. */
    public function evaluationsForReport(string $companyId, string $reportId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT DG.MA_DG, DG.MA_BC, DG.MA_GV, DG.DIEM, DG.NHAN_XET,
                    DG.NGAY_DANH_GIA, DG.TRANG_THAI, DG.CREATED_AT, DG.UPDATED_AT,
                    GV.HO_TEN AS TEN_GIANG_VIEN, BC.TIEU_DE AS TEN_BAO_CAO,
                    DK.MA_SV, SV.HO_TEN AS TEN_SINH_VIEN
             FROM DANH_GIA_THUC_TAP DG
             INNER JOIN BAO_CAO_THUC_TAP BC ON BC.MA_BC = DG.MA_BC
             INNER JOIN DANG_KY_THUC_TAP DK ON DK.MA_DANG_KY = BC.MA_DANG_KY
             INNER JOIN TIN_TUYEN_DUNG TT ON TT.MA_TIN = DK.MA_TIN
             INNER JOIN SINH_VIEN SV ON SV.MA_SV = DK.MA_SV
             LEFT JOIN GIANG_VIEN GV ON GV.MA_GV = DG.MA_GV
             WHERE DG.MA_BC = :report AND TT.MA_DN = :company
             ORDER BY DG.NGAY_DANH_GIA DESC, DG.CREATED_AT DESC, DG.MA_DG DESC"
        );
        $stmt->execute(['report' => $reportId, 'company' => $companyId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Danh sách đánh giá thuộc các báo cáo của doanh nghiệp đăng nhập. */
    public function evaluationList(string $companyId, int $page = 1, int $perPage = 10): array
    {
        $where = " FROM DANH_GIA_THUC_TAP DG
                   INNER JOIN BAO_CAO_THUC_TAP BC ON BC.MA_BC = DG.MA_BC
                   INNER JOIN DANG_KY_THUC_TAP DK ON DK.MA_DANG_KY = BC.MA_DANG_KY
                   INNER JOIN TIN_TUYEN_DUNG TT ON TT.MA_TIN = DK.MA_TIN
                   INNER JOIN SINH_VIEN SV ON SV.MA_SV = DK.MA_SV
                   LEFT JOIN GIANG_VIEN GV ON GV.MA_GV = DG.MA_GV
                   WHERE TT.MA_DN = :company";
        $count = $this->pdo->prepare("SELECT COUNT(*)" . $where);
        $count->execute(['company' => $companyId]);
        $total = (int)$count->fetchColumn();
        $perPage = in_array($perPage, [10, 20, 50], true) ? $perPage : 10;
        $pages = max(1, (int)ceil($total / $perPage));
        $page = max(1, min($page, $pages));
        $stmt = $this->pdo->prepare(
            "SELECT DG.MA_DG, DG.MA_BC, DG.DIEM, DG.NHAN_XET, DG.NGAY_DANH_GIA,
                    DG.TRANG_THAI, GV.HO_TEN AS TEN_GIANG_VIEN,
                    BC.TIEU_DE AS TEN_BAO_CAO, DK.MA_SV, DK.MA_DANG_KY,
                    SV.HO_TEN AS TEN_SINH_VIEN" . $where .
            " ORDER BY DG.NGAY_DANH_GIA DESC, DG.CREATED_AT DESC, DG.MA_DG DESC
              LIMIT :limit OFFSET :offset"
        );
        $stmt->bindValue(':company', $companyId, PDO::PARAM_STR);
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
        $stmt->execute();
        return ['items' => $stmt->fetchAll(PDO::FETCH_ASSOC), 'total' => $total,
                'page' => $page, 'per_page' => $perPage, 'pages' => $pages];
    }

    public function timeline(string $companyId, string $assignmentId): array
    {
        $assignment = $this->detailBase($companyId, $assignmentId);
        if (!$assignment) return [];
        $events = [];
        if (!empty($assignment['NGAY_DUYET'])) {
            $events[] = ['date' => $assignment['NGAY_DUYET'], 'title' => 'Doanh nghiệp tiếp nhận thực tập sinh', 'description' => 'Ngày duyệt hồ sơ đăng ký thực tập.', 'type' => 'accepted'];
        }
        if (!empty($assignment['NGAY_BAT_DAU'])) {
            $events[] = ['date' => $assignment['NGAY_BAT_DAU'], 'title' => 'Bắt đầu đợt thực tập', 'description' => (string)($assignment['TEN_DOT'] ?? 'Đợt thực tập'), 'type' => 'period'];
        }
        foreach ($this->reports($companyId, $assignmentId) as $report) {
            $events[] = ['date' => $report['NGAY_NOP'], 'title' => 'Nộp báo cáo: ' . $report['TIEU_DE'], 'description' => 'Trạng thái: ' . $report['TRANG_THAI'], 'type' => 'report'];
        }
        foreach ($this->evaluations($companyId, $assignmentId) as $evaluation) {
            $events[] = ['date' => $evaluation['NGAY_DANH_GIA'], 'title' => 'Đánh giá báo cáo: ' . $evaluation['TEN_BAO_CAO'], 'description' => 'Trạng thái đánh giá: ' . $evaluation['TRANG_THAI'], 'type' => 'evaluation'];
        }
        if (!empty($assignment['NGAY_KET_THUC'])) {
            $events[] = ['date' => $assignment['NGAY_KET_THUC'], 'title' => 'Kết thúc đợt thực tập (theo kế hoạch)', 'description' => 'Ngày kết thúc được cấu hình trong đợt thực tập.', 'type' => 'planned'];
        }
        usort($events, static fn(array $a, array $b): int => strcmp((string)$a['date'], (string)$b['date']));
        return $events;
    }

    private function detailBase(string $companyId, string $assignmentId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT DK.NGAY_DUYET, DT.TEN_DOT, DT.NGAY_BAT_DAU, DT.NGAY_KET_THUC
             FROM DANG_KY_THUC_TAP DK
             INNER JOIN TIN_TUYEN_DUNG TT ON TT.MA_TIN = DK.MA_TIN
             INNER JOIN DOANH_NGHIEP DN ON DN.MA_DN = TT.MA_DN
             LEFT JOIN DOT_THUC_TAP DT ON DT.MA_DOT = DK.MA_DOT
             WHERE DK.MA_DANG_KY = :assignment AND DN.MA_DN = :company
             LIMIT 1"
        );
        $stmt->execute(['assignment' => $assignmentId, 'company' => $companyId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function findReportForCompany(string $companyId, string $reportId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT BC.MA_BC, BC.MA_DANG_KY, BC.FILE_DINH_KEM, SV.MA_SV
             FROM BAO_CAO_THUC_TAP BC
             INNER JOIN DANG_KY_THUC_TAP DK ON DK.MA_DANG_KY = BC.MA_DANG_KY
             INNER JOIN TIN_TUYEN_DUNG TT ON TT.MA_TIN = DK.MA_TIN
             INNER JOIN SINH_VIEN SV ON SV.MA_SV = DK.MA_SV
             WHERE BC.MA_BC = :report AND TT.MA_DN = :company
             LIMIT 1"
        );
        $stmt->execute(['report' => $reportId, 'company' => $companyId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function reportFilePath(string $studentId, string $relativePath): string
    {
        if (!preg_match('/^[A-Za-z0-9_-]{1,20}$/', $studentId) || str_contains($relativePath, "\0")) return '';
        $prefix = 'storage/reports/' . $studentId . '/';
        if (!str_starts_with($relativePath, $prefix)) return '';
        $reportsRoot = realpath(ROOT_PATH . '/storage/reports');
        $studentRoot = realpath(ROOT_PATH . '/storage/reports/' . $studentId);
        if ($reportsRoot === false || $studentRoot === false || !str_starts_with($studentRoot, $reportsRoot . DIRECTORY_SEPARATOR)) return '';
        $file = realpath(ROOT_PATH . '/' . $relativePath);
        if ($file === false || !str_starts_with($file, $studentRoot . DIRECTORY_SEPARATOR) || !is_file($file)) return '';
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        return in_array($ext, ['pdf', 'docx'], true) ? $file : '';
    }

    public static function officialStatuses(): array { return self::OFFICIAL_STATUSES; }
}
