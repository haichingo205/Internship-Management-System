<?php
declare(strict_types=1);

/**
 * Repository tổng hợp dữ liệu toàn hệ thống cho ADMIN.
 * Chỉ sử dụng SELECT; không thay đổi dữ liệu hoặc cấu trúc database.
 */
final class AdminDashboardRepository
{
    public function __construct(private PDO $pdo) {}

    public function summary(): array
    {
        $sql = "
            SELECT
              (SELECT COUNT(*) FROM SINH_VIEN) AS total_students,
              (SELECT COUNT(*) FROM GIANG_VIEN) AS total_teachers,
              (SELECT COUNT(*) FROM DOANH_NGHIEP) AS total_companies,
              (SELECT COUNT(*) FROM DOT_THUC_TAP) AS total_periods,
              (SELECT COUNT(*) FROM DANG_KY_THUC_TAP) AS total_registrations,
              (SELECT COUNT(DISTINCT MA_SV) FROM DANG_KY_THUC_TAP
                WHERE TRANG_THAI IN ('DA_TIEP_NHAN','DANG_THUC_TAP','HOAN_THANH')) AS accepted_students,
              (SELECT COUNT(*) FROM BAO_CAO_THUC_TAP) AS total_reports,
              (SELECT COUNT(*) FROM TAI_KHOAN WHERE TRANG_THAI='HOAT_DONG') AS active_accounts
        ";
        return $this->pdo->query($sql)->fetch() ?: [];
    }

    public function registrationStatus(): array
    {
        $sql = "SELECT TRANG_THAI AS status, COUNT(DISTINCT MA_SV) AS total
                FROM DANG_KY_THUC_TAP GROUP BY TRANG_THAI ORDER BY total DESC, status";
        return $this->pdo->query($sql)->fetchAll();
    }

    public function registrationCountsByStatus(): array
    {
        $sql = "SELECT TRANG_THAI AS status, COUNT(*) AS total
                FROM DANG_KY_THUC_TAP GROUP BY TRANG_THAI ORDER BY total DESC, status";
        return $this->pdo->query($sql)->fetchAll();
    }

    public function registrationsByPeriod(): array
    {
        $sql = "SELECT D.MA_DOT AS code, D.TEN_DOT AS label, COUNT(DISTINCT DK.MA_SV) AS total
                FROM DOT_THUC_TAP D
                LEFT JOIN DANG_KY_THUC_TAP DK ON DK.MA_DOT=D.MA_DOT
                GROUP BY D.MA_DOT,D.TEN_DOT,D.NGAY_BAT_DAU
                ORDER BY D.NGAY_BAT_DAU DESC, D.TEN_DOT";
        return $this->pdo->query($sql)->fetchAll();
    }

    public function reportStatus(): array
    {
        $statusRows = $this->pdo->query(
            "SELECT TRANG_THAI AS status, COUNT(*) AS total
             FROM BAO_CAO_THUC_TAP GROUP BY TRANG_THAI ORDER BY total DESC, status"
        )->fetchAll();

        // Chưa nộp = hồ sơ đã tiếp nhận/đang thực tập/hoàn thành chưa có báo cáo.
        $missing = $this->pdo->query(
            "SELECT COUNT(*) FROM DANG_KY_THUC_TAP DK
             LEFT JOIN BAO_CAO_THUC_TAP BC ON BC.MA_DANG_KY=DK.MA_DANG_KY
             WHERE DK.TRANG_THAI IN ('DA_TIEP_NHAN','DANG_THUC_TAP','HOAN_THANH')
               AND BC.MA_BC IS NULL"
        )->fetchColumn();

        return ['statuses' => $statusRows, 'not_submitted' => (int)$missing];
    }

    public function recentRegistrations(int $limit = 8): array
    {
        $limit = max(1, min(10, $limit));
        $sql = "SELECT DK.MA_DANG_KY, DK.NGAY_DANG_KY, DK.TRANG_THAI,
                       SV.HO_TEN, SV.MA_SV, D.TEN_DOT,
                       VT.TEN_VI_TRI, TT.TIEU_DE
                FROM DANG_KY_THUC_TAP DK
                INNER JOIN SINH_VIEN SV ON SV.MA_SV=DK.MA_SV
                INNER JOIN DOT_THUC_TAP D ON D.MA_DOT=DK.MA_DOT
                LEFT JOIN TIN_TUYEN_DUNG TT ON TT.MA_TIN=DK.MA_TIN
                LEFT JOIN VI_TRI_THUC_TAP VT ON VT.MA_VI_TRI=TT.MA_VI_TRI
                ORDER BY DK.NGAY_DANG_KY DESC, DK.MA_DANG_KY DESC
                LIMIT {$limit}";
        return $this->pdo->query($sql)->fetchAll();
    }

    /**
     * Schema DOANH_NGHIEP không có trạng thái xác minh/phê duyệt.
     * Chỉ thống kê trạng thái tài khoản TAI_KHOAN đã được định nghĩa.
     */
    public function companyAccounts(): array
    {
        $summary = $this->pdo->query(
            "SELECT TK.TRANG_THAI AS status, COUNT(*) AS total
             FROM DOANH_NGHIEP DN
             INNER JOIN TAI_KHOAN TK ON TK.MA_TK=DN.MA_TK
             GROUP BY TK.TRANG_THAI ORDER BY TK.TRANG_THAI"
        )->fetchAll();

        $recent = $this->pdo->query(
            "SELECT DN.MA_DN, DN.TEN_DN, DN.EMAIL, DN.SDT, DN.CREATED_AT,
                    TK.TRANG_THAI AS ACCOUNT_STATUS
             FROM DOANH_NGHIEP DN
             INNER JOIN TAI_KHOAN TK ON TK.MA_TK=DN.MA_TK
             ORDER BY DN.CREATED_AT DESC, DN.MA_DN DESC
             LIMIT 5"
        )->fetchAll();

        return ['summary' => $summary, 'recent' => $recent];
    }

    public function upcomingActivities(): array
    {
        $periods = $this->pdo->query(
            "SELECT MA_DOT, TEN_DOT, NGAY_BAT_DAU, NGAY_KET_THUC, TRANG_THAI
             FROM DOT_THUC_TAP
             WHERE NGAY_BAT_DAU >= CURDATE()
             ORDER BY NGAY_BAT_DAU ASC LIMIT 4"
        )->fetchAll();

        $pending = $this->pdo->query(
            "SELECT COUNT(*) FROM DANG_KY_THUC_TAP WHERE TRANG_THAI='CHO_DUYET'"
        )->fetchColumn();

        $pendingCompanyAccounts = $this->pdo->query(
            "SELECT COUNT(*) FROM DOANH_NGHIEP DN
             INNER JOIN TAI_KHOAN TK ON TK.MA_TK=DN.MA_TK
             WHERE TK.TRANG_THAI='CHO_KICH_HOAT'"
        )->fetchColumn();

        return [
            'periods' => $periods,
            'pending_registrations' => (int)$pending,
            'pending_company_accounts' => (int)$pendingCompanyAccounts,
        ];
    }
}
