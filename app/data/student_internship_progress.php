<?php
declare(strict_types=1);

/**
 * Tổng hợp dữ liệu tiến độ của sinh viên từ các bảng hiện có.
 *
 * Lưu ý nghiệp vụ:
 * - NHAT_KY_THUC_TAP chỉ liên kết MA_SV, không liên kết MA_DANG_KY.
 * - BAO_CAO_THUC_TAP liên kết trực tiếp MA_DANG_KY.
 * - DANH_GIA_THUC_TAP liên kết BAO_CAO_THUC_TAP.
 * - Schema hiện không có bảng nhiệm vụ, giai đoạn, milestone hoặc deadline.
 */
final class StudentInternshipProgress
{
    public function __construct(private PDO $pdo)
    {
    }

    public function load(string $studentCode): array
    {
        require_once APP_PATH . '/data/student_internship_information.php';
        $information = new StudentInternshipInformation($this->pdo);
        $assignments = $information->listOfficialAssignments($studentCode);

        $registrationCodes = array_values(array_unique(array_filter(array_map(
            static fn (array $row): string => (string) ($row['MA_DANG_KY'] ?? ''),
            $assignments
        ))));

        $reportsByRegistration = [];
        $evaluationsByReport = [];
        if ($registrationCodes !== []) {
            [$in, $params] = $this->makeInClause($registrationCodes, 'registration');
            $reportQuery = $this->pdo->prepare(
                "SELECT MA_BC, MA_DANG_KY, TIEU_DE, NGAY_NOP, TRANG_THAI
                 FROM BAO_CAO_THUC_TAP
                 WHERE MA_DANG_KY IN ($in)
                 ORDER BY NGAY_NOP DESC, MA_BC DESC"
            );
            $reportQuery->execute($params);
            $reports = $reportQuery->fetchAll(PDO::FETCH_ASSOC);

            $reportCodes = [];
            foreach ($reports as $report) {
                $registrationCode = (string) $report['MA_DANG_KY'];
                $reportsByRegistration[$registrationCode][] = $report;
                $reportCodes[] = (string) $report['MA_BC'];
            }

            if ($reportCodes !== []) {
                [$reportIn, $reportParams] = $this->makeInClause($reportCodes, 'report');
                $evaluationQuery = $this->pdo->prepare(
                    "SELECT DG.MA_DG, DG.MA_BC, DG.MA_GV, DG.DIEM, DG.NHAN_XET,
                            DG.NGAY_DANH_GIA, DG.TRANG_THAI,
                            GV.HO_TEN AS TEN_GIANG_VIEN
                     FROM DANH_GIA_THUC_TAP DG
                     LEFT JOIN GIANG_VIEN GV ON GV.MA_GV = DG.MA_GV
                     WHERE DG.MA_BC IN ($reportIn)
                     ORDER BY DG.NGAY_DANH_GIA DESC, DG.MA_DG DESC"
                );
                $evaluationQuery->execute($reportParams);
                foreach ($evaluationQuery->fetchAll(PDO::FETCH_ASSOC) as $evaluation) {
                    $evaluationsByReport[(string) $evaluation['MA_BC']][] = $evaluation;
                }
            }
        }

        foreach ($assignments as &$assignment) {
            $registrationCode = (string) $assignment['MA_DANG_KY'];
            $assignmentReports = $reportsByRegistration[$registrationCode] ?? [];
            foreach ($assignmentReports as &$report) {
                $report['DANH_GIA'] = $evaluationsByReport[(string) $report['MA_BC']] ?? [];
            }
            unset($report);
            $assignment['BAO_CAO'] = $assignmentReports;
            $assignment['THOI_GIAN'] = self::calculatePeriod(
                $assignment['NGAY_BAT_DAU'] ?? null,
                $assignment['NGAY_KET_THUC'] ?? null
            );
        }
        unset($assignment);

        // Nhật ký chỉ gắn với MA_SV. Không gán chúng cho một MA_DANG_KY cụ thể.
        $journalQuery = $this->pdo->prepare(
            "SELECT MA_NK, NGAY, NOI_DUNG, TIEN_DO, TRANG_THAI_DUYET
             FROM NHAT_KY_THUC_TAP
             WHERE MA_SV = :student_code
             ORDER BY NGAY DESC, MA_NK DESC
             LIMIT 8"
        );
        $journalQuery->execute(['student_code' => $studentCode]);
        $journals = $journalQuery->fetchAll(PDO::FETCH_ASSOC);

        $journalCountQuery = $this->pdo->prepare(
            "SELECT TRANG_THAI_DUYET, COUNT(*) AS SO_LUONG
             FROM NHAT_KY_THUC_TAP
             WHERE MA_SV = :student_code
             GROUP BY TRANG_THAI_DUYET"
        );
        $journalCountQuery->execute(['student_code' => $studentCode]);
        $journalCounts = $journalCountQuery->fetchAll(PDO::FETCH_KEY_PAIR);

        return [
            'assignments' => $assignments,
            'journals' => $journals,
            'journalCounts' => $journalCounts,
            // Không có nguồn dữ liệu có thể kiểm chứng cho các trường này trong schema hiện tại.
            'milestonesAvailable' => false,
            'tasksAvailable' => false,
            'deadlinesAvailable' => false,
        ];
    }

    private function makeInClause(array $values, string $prefix): array
    {
        $holders = [];
        $params = [];
        foreach (array_values($values) as $index => $value) {
            $key = $prefix . '_' . $index;
            $holders[] = ':' . $key;
            $params[$key] = $value;
        }
        return [implode(', ', $holders), $params];
    }

    public static function calculatePeriod(mixed $startValue, mixed $endValue, ?DateTimeImmutable $today = null): array
    {
        $empty = [
            'valid' => false,
            'totalWeeks' => null,
            'currentWeek' => null,
            'state' => 'unknown',
            'label' => 'Chưa đủ dữ liệu thời gian',
        ];
        if (!is_string($startValue) || !is_string($endValue) || $startValue === '' || $endValue === '') {
            return $empty;
        }

        $startText = substr($startValue, 0, 10);
        $endText = substr($endValue, 0, 10);
        $start = DateTimeImmutable::createFromFormat('!Y-m-d', $startText);
        $end = DateTimeImmutable::createFromFormat('!Y-m-d', $endText);
        if (
            !$start || !$end
            || $start->format('Y-m-d') !== $startText
            || $end->format('Y-m-d') !== $endText
            || $end < $start
        ) {
            return $empty;
        }

        $today = ($today ?? new DateTimeImmutable('today'))->setTime(0, 0);
        $totalDays = (int) $start->diff($end)->format('%a') + 1;
        $totalWeeks = max(1, (int) ceil($totalDays / 7));

        if ($today < $start) {
            return [
                'valid' => true,
                'totalWeeks' => $totalWeeks,
                'currentWeek' => 0,
                'state' => 'upcoming',
                'label' => 'Chưa bắt đầu',
            ];
        }
        if ($today > $end) {
            return [
                'valid' => true,
                'totalWeeks' => $totalWeeks,
                'currentWeek' => $totalWeeks,
                'state' => 'ended',
                'label' => 'Đã qua thời gian thực tập',
            ];
        }

        $elapsedDays = (int) $start->diff($today)->format('%a');
        $currentWeek = min($totalWeeks, (int) floor($elapsedDays / 7) + 1);
        return [
            'valid' => true,
            'totalWeeks' => $totalWeeks,
            'currentWeek' => $currentWeek,
            'state' => 'ongoing',
            'label' => 'Đang trong thời gian thực tập',
        ];
    }

    public static function journalStatusLabel(string $status): string
    {
        return [
            'DA_DUYET' => 'Đã duyệt',
            'CHO_DUYET' => 'Chờ duyệt',
            'CAN_CHINH_SUA' => 'Cần chỉnh sửa',
        ][$status] ?? 'Trạng thái: ' . $status;
    }

    public static function reportStatusLabel(string $status): string
    {
        return [
            'DA_NOP' => 'Đã nộp',
            'DA_CHAM' => 'Đã chấm',
        ][$status] ?? 'Trạng thái: ' . $status;
    }
}
