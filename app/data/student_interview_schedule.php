<?php
declare(strict_types=1);

/**
 * Truy vấn lịch phỏng vấn của đúng sinh viên đang đăng nhập.
 *
 * LICH_PHONG_VAN chỉ có MA_LICH, MA_DN, MA_SV, THOI_GIAN,
 * DIA_DIEM, HINH_THUC và TRANG_THAI. Không suy diễn mã tin,
 * vị trí ứng tuyển, giờ kết thúc hoặc ghi chú khi schema chưa lưu.
 */
final class StudentInterviewSchedule
{
    public function __construct(private PDO $pdo)
    {
    }

    public function listForStudent(string $studentCode, int $page = 1, int $perPage = 10): array
    {
        $page = max(1, $page);
        $perPage = min(50, max(1, $perPage));

        $count = $this->pdo->prepare(
            "SELECT COUNT(*)
             FROM LICH_PHONG_VAN LPV
             WHERE LPV.MA_SV = :student_code
               AND LPV.TRANG_THAI IN ('CHO_PHONG_VAN', 'DA_PHONG_VAN', 'DAT', 'KHONG_DAT')"
        );
        $count->execute(['student_code' => $studentCode]);
        $total = (int) $count->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $statement = $this->pdo->prepare(
            "SELECT
                LPV.MA_LICH,
                LPV.MA_DN,
                LPV.MA_SV,
                LPV.THOI_GIAN,
                LPV.DIA_DIEM,
                LPV.HINH_THUC,
                LPV.TRANG_THAI,
                DN.TEN_DN
             FROM LICH_PHONG_VAN LPV
             INNER JOIN DOANH_NGHIEP DN ON DN.MA_DN = LPV.MA_DN
             WHERE LPV.MA_SV = :student_code
               AND LPV.TRANG_THAI IN ('CHO_PHONG_VAN', 'DA_PHONG_VAN', 'DAT', 'KHONG_DAT')
             ORDER BY
                CASE WHEN LPV.THOI_GIAN >= CURRENT_TIMESTAMP THEN 0 ELSE 1 END,
                LPV.THOI_GIAN ASC,
                LPV.MA_LICH ASC
             LIMIT :limit OFFSET :offset"
        );
        $statement->bindValue(':student_code', $studentCode, PDO::PARAM_STR);
        $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return [
            'items' => $statement->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => max(1, (int) ceil($total / $perPage)),
        ];
    }

    /**
     * Lịch theo tháng; điều kiện MA_SV luôn được áp dụng ở SQL.
     */
    public function listMonthForStudent(string $studentCode, int $month, int $year): array
    {
        if ($month < 1 || $month > 12 || $year < 2000 || $year > 2100) {
            throw new InvalidArgumentException('Tháng hoặc năm không hợp lệ.');
        }

        $start = new DateTimeImmutable(sprintf('%04d-%02d-01 00:00:00', $year, $month));
        $end = $start->modify('+1 month');

        $statement = $this->pdo->prepare(
            "SELECT
                LPV.MA_LICH,
                LPV.MA_DN,
                LPV.MA_SV,
                LPV.THOI_GIAN,
                LPV.DIA_DIEM,
                LPV.HINH_THUC,
                LPV.TRANG_THAI,
                DN.TEN_DN
             FROM LICH_PHONG_VAN LPV
             INNER JOIN DOANH_NGHIEP DN ON DN.MA_DN = LPV.MA_DN
             WHERE LPV.MA_SV = :student_code
               AND LPV.TRANG_THAI IN ('CHO_PHONG_VAN', 'DA_PHONG_VAN', 'DAT', 'KHONG_DAT')
               AND LPV.THOI_GIAN >= :month_start
               AND LPV.THOI_GIAN < :month_end
             ORDER BY LPV.THOI_GIAN ASC, LPV.MA_LICH ASC"
        );
        $statement->execute([
            'student_code' => $studentCode,
            'month_start' => $start->format('Y-m-d H:i:s'),
            'month_end' => $end->format('Y-m-d H:i:s'),
        ]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Trả null cả khi mã lịch không tồn tại lẫn khi lịch thuộc sinh viên khác.
     */
    public function findOwned(string $studentCode, string $scheduleCode): ?array
    {
        if ($scheduleCode === '' || !preg_match('/^[A-Za-z0-9_-]{1,20}$/', $scheduleCode)) {
            return null;
        }

        $statement = $this->pdo->prepare(
            "SELECT
                LPV.MA_LICH,
                LPV.MA_DN,
                LPV.MA_SV,
                LPV.THOI_GIAN,
                LPV.DIA_DIEM,
                LPV.HINH_THUC,
                LPV.TRANG_THAI,
                DN.TEN_DN
             FROM LICH_PHONG_VAN LPV
             INNER JOIN DOANH_NGHIEP DN ON DN.MA_DN = LPV.MA_DN
             WHERE LPV.MA_LICH = :schedule_code
               AND LPV.MA_SV = :student_code
               AND LPV.TRANG_THAI IN ('CHO_PHONG_VAN', 'DA_PHONG_VAN', 'DAT', 'KHONG_DAT')
             LIMIT 1"
        );
        $statement->execute([
            'schedule_code' => $scheduleCode,
            'student_code' => $studentCode,
        ]);

        $row = $statement->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? $row : null;
    }

    public static function statusLabel(string $status): string
    {
        return [
            'CHO_PHONG_VAN' => 'Chờ phỏng vấn',
            'DA_PHONG_VAN' => 'Đã phỏng vấn',
            'DAT' => 'Đạt',
            'KHONG_DAT' => 'Không đạt',
            'HUY' => 'Đã hủy',
        ][$status] ?? 'Chưa xác định';
    }

    public static function statusClass(string $status): string
    {
        return [
            'CHO_PHONG_VAN' => 'bg-info-container text-on-info-container',
            'DA_PHONG_VAN' => 'bg-success-container text-on-success-container',
            'DAT' => 'bg-success-container text-on-success-container',
            'KHONG_DAT' => 'bg-error-container text-on-error-container',
            'HUY' => 'bg-error-container text-on-error-container',
        ][$status] ?? 'bg-surface-secondary text-text-muted';
    }

    public static function formatLabel(string $format): string
    {
        return [
            'TRUC_TIEP' => 'Trực tiếp',
            'TRUC_TUYEN' => 'Trực tuyến',
        ][$format] ?? ($format !== '' ? $format : 'Chưa cập nhật');
    }

    public static function bucket(array $schedule, ?DateTimeImmutable $now = null): string
    {
        $now ??= new DateTimeImmutable('now');
        $status = (string) ($schedule['TRANG_THAI'] ?? '');
        if (in_array($status, ['DA_PHONG_VAN', 'DAT', 'KHONG_DAT'], true)) {
            return 'completed';
        }

        try {
            $time = new DateTimeImmutable((string) ($schedule['THOI_GIAN'] ?? ''));
        } catch (Throwable $error) {
            return 'past_pending';
        }

        return $time >= $now ? 'upcoming' : 'past_pending';
    }
}
