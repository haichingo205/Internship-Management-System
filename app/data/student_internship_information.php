<?php
declare(strict_types=1);

/**
 * Dữ liệu Thông tin thực tập của sinh viên.
 * Chỉ đọc các hồ sơ đã được tiếp nhận/đang thực tập/hoàn thành.
 */
final class StudentInternshipInformation
{
    private const OFFICIAL_STATUSES = ['DA_TIEP_NHAN', 'DANG_THUC_TAP', 'HOAN_THANH'];

    public function __construct(private PDO $pdo)
    {
    }

    /**
     * Trả về tất cả hồ sơ chính thức thuộc sinh viên hiện tại.
     * Không chọn tùy tiện một hồ sơ nếu sinh viên có nhiều đợt thực tập.
     */
    public function listOfficialAssignments(string $studentCode): array
    {
        $statement = $this->pdo->prepare(
            "SELECT
                DK.MA_DANG_KY,
                DK.MA_SV,
                DK.MA_TIN,
                DK.MA_DOT,
                DK.MA_GV,
                DK.TRANG_THAI,
                DK.NGAY_DUYET,
                SV.HO_TEN AS TEN_SINH_VIEN,
                D.TEN_DOT,
                D.HOC_KY,
                D.NGAY_BAT_DAU,
                D.NGAY_KET_THUC,
                NH.TEN_NAM_HOC,
                T.TIEU_DE,
                DN.TEN_DN,
                DN.DIA_CHI AS DIA_CHI_DOANH_NGHIEP,
                DN.EMAIL AS EMAIL_DOANH_NGHIEP,
                DN.SDT AS SDT_DOANH_NGHIEP,
                DN.NGUOI_LIEN_HE,
                VT.TEN_VI_TRI,
                GV.HO_TEN AS TEN_GIANG_VIEN,
                GV.HOC_VI AS HOC_VI_GIANG_VIEN,
                GV.EMAIL AS EMAIL_GIANG_VIEN,
                GV.SDT AS SDT_GIANG_VIEN,
                N.TEN_NGANH
             FROM DANG_KY_THUC_TAP DK
             INNER JOIN SINH_VIEN SV ON SV.MA_SV = DK.MA_SV
             LEFT JOIN DOT_THUC_TAP D ON D.MA_DOT = DK.MA_DOT
             LEFT JOIN NAM_HOC NH ON NH.MA_NAM_HOC = D.MA_NAM_HOC
             LEFT JOIN TIN_TUYEN_DUNG T ON T.MA_TIN = DK.MA_TIN
             LEFT JOIN DOANH_NGHIEP DN ON DN.MA_DN = T.MA_DN
             LEFT JOIN VI_TRI_THUC_TAP VT ON VT.MA_VI_TRI = T.MA_VI_TRI
             LEFT JOIN GIANG_VIEN GV ON GV.MA_GV = DK.MA_GV
             LEFT JOIN NGANH N ON N.MA_NGANH = GV.MA_NGANH
             WHERE DK.MA_SV = :student_code
               AND DK.TRANG_THAI IN ('DA_TIEP_NHAN', 'DANG_THUC_TAP', 'HOAN_THANH')
             ORDER BY
                CASE DK.TRANG_THAI
                    WHEN 'DANG_THUC_TAP' THEN 1
                    WHEN 'DA_TIEP_NHAN' THEN 2
                    WHEN 'HOAN_THANH' THEN 3
                    ELSE 4
                END,
                D.NGAY_BAT_DAU DESC,
                DK.MA_DANG_KY DESC"
        );
        $statement->execute(['student_code' => $studentCode]);
        $assignments = $statement->fetchAll(PDO::FETCH_ASSOC);

        if ($assignments === []) {
            return [];
        }

        $jobCodes = array_values(array_unique(array_filter(array_map(
            static fn (array $row): string => (string) ($row['MA_TIN'] ?? ''),
            $assignments
        ))));

        if ($jobCodes !== []) {
            $placeholders = [];
            $params = [];
            foreach ($jobCodes as $index => $jobCode) {
                $key = 'job_' . $index;
                $placeholders[] = ':' . $key;
                $params[$key] = $jobCode;
            }

            $requirementsQuery = $this->pdo->prepare(
                'SELECT MA_TIN, NOI_DUNG_YEU_CAU
                 FROM YEU_CAU_THUC_TAP
                 WHERE MA_TIN IN (' . implode(', ', $placeholders) . ')
                 ORDER BY MA_TIN, MA_YC'
            );
            $requirementsQuery->execute($params);
            $requirementsByJob = [];
            foreach ($requirementsQuery->fetchAll(PDO::FETCH_ASSOC) as $requirement) {
                $requirementsByJob[(string) $requirement['MA_TIN']][] = (string) $requirement['NOI_DUNG_YEU_CAU'];
            }
        } else {
            $requirementsByJob = [];
        }

        foreach ($assignments as &$assignment) {
            $jobCode = (string) ($assignment['MA_TIN'] ?? '');
            $assignment['YEU_CAU'] = $requirementsByJob[$jobCode] ?? [];
        }
        unset($assignment);

        return $assignments;
    }

    public static function statusLabel(string $status): string
    {
        return [
            'DA_TIEP_NHAN' => 'Đã tiếp nhận',
            'DANG_THUC_TAP' => 'Đang thực tập',
            'HOAN_THANH' => 'Đã hoàn thành',
        ][$status] ?? 'Chưa xác định';
    }

    public static function statusClass(string $status): string
    {
        return match ($status) {
            'DANG_THUC_TAP' => 'is-info',
            'DA_TIEP_NHAN' => 'is-success',
            'HOAN_THANH' => 'is-complete',
            default => 'is-muted',
        };
    }
}
