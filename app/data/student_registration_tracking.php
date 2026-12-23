<?php
declare(strict_types=1);

/**
 * Truy vấn theo dõi đơn đăng ký của đúng sinh viên đang đăng nhập.
 * Chỉ đọc dữ liệu; không thay đổi schema hoặc trạng thái đăng ký.
 */
final class StudentRegistrationTracking
{
    private const STATUSES = [
        'CHO_DUYET',
        'DA_DUYET',
        'TU_CHOI',
        'DA_PHONG_VAN',
        'DA_TIEP_NHAN',
        'DANG_THUC_TAP',
        'HOAN_THANH',
    ];

    public function __construct(private PDO $pdo)
    {
    }

    /**
     * Lấy tất cả đơn của một sinh viên. Mã sinh viên chỉ được truyền từ session.
     */
    public function listForStudent(string $studentCode): array
    {
        $statement = $this->pdo->prepare(
            'SELECT
                DK.MA_DANG_KY,
                DK.MA_SV,
                DK.MA_TIN,
                DK.MA_DOT,
                DK.MA_GV,
                DK.NGAY_DANG_KY,
                DK.TRANG_THAI,
                DK.NGAY_DUYET,
                DK.GHI_CHU,
                D.TEN_DOT,
                D.HOC_KY,
                D.NGAY_BAT_DAU,
                D.NGAY_KET_THUC,
                N.TEN_NAM_HOC,
                T.TIEU_DE,
                T.NGAY_DANG,
                T.HAN_NOP,
                T.TRANG_THAI AS TRANG_THAI_TIN,
                DN.TEN_DN,
                DN.EMAIL AS EMAIL_DOANH_NGHIEP,
                VT.TEN_VI_TRI,
                GV.HO_TEN AS TEN_GIANG_VIEN,
                GV.EMAIL AS EMAIL_GIANG_VIEN
             FROM DANG_KY_THUC_TAP DK
             LEFT JOIN DOT_THUC_TAP D ON D.MA_DOT = DK.MA_DOT
             LEFT JOIN NAM_HOC N ON N.MA_NAM_HOC = D.MA_NAM_HOC
             LEFT JOIN TIN_TUYEN_DUNG T ON T.MA_TIN = DK.MA_TIN
             LEFT JOIN DOANH_NGHIEP DN ON DN.MA_DN = T.MA_DN
             LEFT JOIN VI_TRI_THUC_TAP VT ON VT.MA_VI_TRI = T.MA_VI_TRI
             LEFT JOIN GIANG_VIEN GV ON GV.MA_GV = DK.MA_GV
             WHERE DK.MA_SV = :student_code
             ORDER BY DK.NGAY_DANG_KY DESC, DK.MA_DANG_KY DESC'
        );
        $statement->execute(['student_code' => $studentCode]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Lấy đơn theo ID nhưng luôn giới hạn bởi MA_SV trong session.
     * Trả null cho cả mã không tồn tại và mã không thuộc sinh viên hiện tại.
     */
    public function findOwned(string $studentCode, string $registrationCode): ?array
    {
        if ($registrationCode === '' || !preg_match('/^[A-Za-z0-9_-]{1,20}$/', $registrationCode)) {
            return null;
        }

        $statement = $this->pdo->prepare(
            'SELECT
                DK.MA_DANG_KY,
                DK.MA_SV,
                DK.MA_TIN,
                DK.MA_DOT,
                DK.MA_GV,
                DK.NGAY_DANG_KY,
                DK.TRANG_THAI,
                DK.NGAY_DUYET,
                DK.GHI_CHU,
                D.TEN_DOT,
                D.HOC_KY,
                D.NGAY_BAT_DAU,
                D.NGAY_KET_THUC,
                N.TEN_NAM_HOC,
                T.TIEU_DE,
                T.NGAY_DANG,
                T.HAN_NOP,
                T.TRANG_THAI AS TRANG_THAI_TIN,
                DN.TEN_DN,
                DN.EMAIL AS EMAIL_DOANH_NGHIEP,
                VT.TEN_VI_TRI,
                GV.HO_TEN AS TEN_GIANG_VIEN,
                GV.EMAIL AS EMAIL_GIANG_VIEN
             FROM DANG_KY_THUC_TAP DK
             LEFT JOIN DOT_THUC_TAP D ON D.MA_DOT = DK.MA_DOT
             LEFT JOIN NAM_HOC N ON N.MA_NAM_HOC = D.MA_NAM_HOC
             LEFT JOIN TIN_TUYEN_DUNG T ON T.MA_TIN = DK.MA_TIN
             LEFT JOIN DOANH_NGHIEP DN ON DN.MA_DN = T.MA_DN
             LEFT JOIN VI_TRI_THUC_TAP VT ON VT.MA_VI_TRI = T.MA_VI_TRI
             LEFT JOIN GIANG_VIEN GV ON GV.MA_GV = DK.MA_GV
             WHERE DK.MA_SV = :student_code
               AND DK.MA_DANG_KY = :registration_code
             LIMIT 1'
        );
        $statement->execute([
            'student_code' => $studentCode,
            'registration_code' => $registrationCode,
        ]);

        $row = $statement->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? $row : null;
    }

    public static function statusLabel(string $status): string
    {
        return [
            'CHO_DUYET' => 'Chờ xét duyệt',
            'DA_DUYET' => 'Đã duyệt',
            'TU_CHOI' => 'Từ chối',
            'DA_PHONG_VAN' => 'Đã phỏng vấn',
            'DA_TIEP_NHAN' => 'Đã tiếp nhận',
            'DANG_THUC_TAP' => 'Đang thực tập',
            'HOAN_THANH' => 'Hoàn thành',
        ][$status] ?? 'Chưa xác định';
    }

    public static function statusClass(string $status): string
    {
        return [
            'CHO_DUYET' => 'bg-warning-container text-on-warning-container',
            'DA_DUYET' => 'bg-success-container text-on-success-container',
            'TU_CHOI' => 'bg-error-container text-on-error-container',
            'DA_PHONG_VAN' => 'bg-info-container text-on-info-container',
            'DA_TIEP_NHAN' => 'bg-success-container text-on-success-container',
            'DANG_THUC_TAP' => 'bg-info-container text-on-info-container',
            'HOAN_THANH' => 'bg-success-container text-on-success-container',
        ][$status] ?? 'bg-surface-secondary text-text-muted';
    }

    public static function statusDescription(string $status): string
    {
        return [
            'CHO_DUYET' => 'Đơn đã được ghi nhận và hiện đang chờ cán bộ có thẩm quyền xét duyệt.',
            'DA_DUYET' => 'Đơn đã được duyệt. Thông tin phân công được hiển thị theo dữ liệu hiện có.',
            'TU_CHOI' => 'Đơn đã bị từ chối. Hãy xem ghi chú trong đơn nếu có thông tin liên quan.',
            'DA_PHONG_VAN' => 'Đơn đã chuyển sang trạng thái phỏng vấn.',
            'DA_TIEP_NHAN' => 'Đơn đã được tiếp nhận theo trạng thái hiện lưu trong hệ thống.',
            'DANG_THUC_TAP' => 'Đơn đang ở trạng thái thực tập.',
            'HOAN_THANH' => 'Đơn đã ở trạng thái hoàn thành.',
        ][$status] ?? 'Trạng thái hiện tại được lấy trực tiếp từ cơ sở dữ liệu.';
    }

    public static function hasConfirmedProgress(string $status): bool
    {
        return in_array($status, [
            'DA_DUYET',
            'DA_PHONG_VAN',
            'DA_TIEP_NHAN',
            'DANG_THUC_TAP',
            'HOAN_THANH',
        ], true);
    }
}
