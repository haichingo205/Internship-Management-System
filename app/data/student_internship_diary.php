<?php
declare(strict_types=1);

/**
 * Repository nhật ký thực tập của sinh viên.
 *
 * Schema hiện tại chỉ liên kết NHAT_KY_THUC_TAP với MA_SV (không có MA_DANG_KY/MA_DOT).
 * Tuần và đợt được suy ra theo NGAY nếu ngày đó chỉ khớp duy nhất một hồ sơ chính thức.
 */
final class StudentInternshipDiary
{
    private const OFFICIAL_STATUSES = ['DA_TIEP_NHAN', 'DANG_THUC_TAP', 'HOAN_THANH'];
    private const EDITABLE_STATUSES = ['CHO_DUYET', 'CAN_CHINH_SUA'];

    public function __construct(private PDO $pdo)
    {
    }

    public function loadForStudent(string $studentCode): array
    {
        $assignments = $this->listOfficialAssignments($studentCode);
        $statement = $this->pdo->prepare(
            'SELECT MA_NK, MA_SV, NGAY, NOI_DUNG, TIEN_DO, TRANG_THAI_DUYET, CREATED_AT, UPDATED_AT
             FROM NHAT_KY_THUC_TAP
             WHERE MA_SV = :student_code
             ORDER BY NGAY DESC, CREATED_AT DESC, MA_NK DESC'
        );
        $statement->execute(['student_code' => $studentCode]);
        $diaries = $statement->fetchAll(PDO::FETCH_ASSOC);

        $weekOptions = [];
        foreach ($diaries as &$diary) {
            $parts = self::parseContent((string) $diary['NOI_DUNG']);
            $diary = array_merge($diary, $parts);
            $match = $this->matchAssignmentForDate((string) $diary['NGAY'], $assignments);
            if ($match !== null) {
                $diary['MA_DANG_KY_SUY_RA'] = (string) $match['MA_DANG_KY'];
                $diary['TEN_DOT_SUY_RA'] = (string) $match['TEN_DOT'];
                $diary['TUAN'] = $match['week'];
                $diary['TUAN_LABEL'] = 'Tuần ' . $match['week'];
                $diary['FILTER_KEY'] = (string) $match['MA_DANG_KY'] . ':' . $match['week'];
                $diary['WEEK_RANGE'] = $match['weekStart']->format('d/m/Y') . ' – ' . $match['weekEnd']->format('d/m/Y');
                $weekOptions[$diary['FILTER_KEY']] = [
                    'value' => $diary['FILTER_KEY'],
                    'label' => (string) $match['TEN_DOT'] . ' · Tuần ' . $match['week'],
                ];
            } else {
                $diary['MA_DANG_KY_SUY_RA'] = null;
                $diary['TEN_DOT_SUY_RA'] = null;
                $diary['TUAN'] = null;
                $diary['TUAN_LABEL'] = 'Chưa xác định tuần';
                $diary['FILTER_KEY'] = 'unmapped';
                $diary['WEEK_RANGE'] = null;
                $weekOptions['unmapped'] = [
                    'value' => 'unmapped',
                    'label' => 'Chưa xác định đợt/tuần',
                ];
            }
            $diary['CAN_SUA'] = in_array((string) $diary['TRANG_THAI_DUYET'], self::EDITABLE_STATUSES, true);
            $diary['CAN_XOA'] = $diary['CAN_SUA'];
            $diary['TIEU_DE_HIEN_THI'] = self::makeTitle((string) $diary['CONG_VIEC']);
        }
        unset($diary);

        return [
            'assignments' => $assignments,
            'diaries' => $diaries,
            'weekOptions' => array_values($weekOptions),
        ];
    }

    public function findOwned(string $studentCode, string $diaryCode): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT MA_NK, MA_SV, NGAY, NOI_DUNG, TIEN_DO, TRANG_THAI_DUYET, CREATED_AT, UPDATED_AT
             FROM NHAT_KY_THUC_TAP
             WHERE MA_NK = :diary_code AND MA_SV = :student_code
             LIMIT 1'
        );
        $statement->execute(['diary_code' => $diaryCode, 'student_code' => $studentCode]);
        $diary = $statement->fetch();
        if (!$diary) {
            return null;
        }

        $diary = array_merge($diary, self::parseContent((string) $diary['NOI_DUNG']));
        $diary['CAN_SUA'] = in_array((string) $diary['TRANG_THAI_DUYET'], self::EDITABLE_STATUSES, true);
        $diary['TIEU_DE_HIEN_THI'] = self::makeTitle((string) $diary['CONG_VIEC']);
        return $diary;
    }

    public function create(string $studentCode, array $input): string
    {
        $validated = $this->validateInput($studentCode, $input);
        $diaryCode = 'NK' . strtoupper(bin2hex(random_bytes(9)));

        $statement = $this->pdo->prepare(
            "INSERT INTO NHAT_KY_THUC_TAP
                (MA_NK, MA_SV, NGAY, NOI_DUNG, TIEN_DO, TRANG_THAI_DUYET)
             VALUES
                (:diary_code, :student_code, :diary_date, :content, :progress, 'CHO_DUYET')"
        );
        $statement->execute([
            'diary_code' => $diaryCode,
            'student_code' => $studentCode,
            'diary_date' => $validated['date'],
            'content' => self::encodeContent($validated),
            'progress' => $validated['progress'],
        ]);
        return $diaryCode;
    }

    public function update(string $studentCode, string $diaryCode, array $input): void
    {
        $existing = $this->findOwned($studentCode, $diaryCode);
        if (!$existing) {
            throw new DomainException('Không tìm thấy nhật ký hoặc bạn không có quyền thao tác.');
        }
        if (!in_array((string) $existing['TRANG_THAI_DUYET'], self::EDITABLE_STATUSES, true)) {
            throw new DomainException('Nhật ký đã được duyệt nên không thể chỉnh sửa. Nếu cần thay đổi, vui lòng liên hệ giảng viên hướng dẫn.');
        }

        $validated = $this->validateInput($studentCode, $input);
        $statement = $this->pdo->prepare(
            "UPDATE NHAT_KY_THUC_TAP
             SET NGAY = :diary_date,
                 NOI_DUNG = :content,
                 TIEN_DO = :progress,
                 TRANG_THAI_DUYET = 'CHO_DUYET'
             WHERE MA_NK = :diary_code
               AND MA_SV = :student_code
               AND TRANG_THAI_DUYET IN ('CHO_DUYET', 'CAN_CHINH_SUA')"
        );
        $statement->execute([
            'diary_date' => $validated['date'],
            'content' => self::encodeContent($validated),
            'progress' => $validated['progress'],
            'diary_code' => $diaryCode,
            'student_code' => $studentCode,
        ]);
        if ($statement->rowCount() === 0) {
            // UPDATE có thể rowCount=0 khi dữ liệu không đổi; nhưng phải xác nhận trạng thái vẫn cho phép sửa.
            $current = $this->findOwned($studentCode, $diaryCode);
            if ($current === null) {
                throw new DomainException('Không tìm thấy nhật ký hoặc bạn không có quyền thao tác.');
            }
            if (!in_array((string) $current['TRANG_THAI_DUYET'], self::EDITABLE_STATUSES, true)) {
                throw new DomainException('Nhật ký vừa được duyệt nên không thể tiếp tục chỉnh sửa.');
            }
        }
    }

    public function delete(string $studentCode, string $diaryCode): void
    {
        $statement = $this->pdo->prepare(
            "DELETE FROM NHAT_KY_THUC_TAP
             WHERE MA_NK = :diary_code
               AND MA_SV = :student_code
               AND TRANG_THAI_DUYET IN ('CHO_DUYET', 'CAN_CHINH_SUA')"
        );
        $statement->execute(['diary_code' => $diaryCode, 'student_code' => $studentCode]);
        if ($statement->rowCount() !== 1) {
            throw new DomainException('Không thể xóa nhật ký này. Nhật ký có thể đã được duyệt hoặc không thuộc tài khoản của bạn.');
        }
    }

    public static function statusLabel(string $status): string
    {
        return [
            'CHO_DUYET' => 'Chờ duyệt',
            'DA_DUYET' => 'Đã duyệt',
            'CAN_CHINH_SUA' => 'Cần chỉnh sửa',
        ][$status] ?? 'Trạng thái: ' . $status;
    }

    public static function statusClass(string $status): string
    {
        return match ($status) {
            'DA_DUYET' => 'diary-status-approved',
            'CAN_CHINH_SUA' => 'diary-status-revision',
            'CHO_DUYET' => 'diary-status-pending',
            default => 'diary-status-muted',
        };
    }

    public static function parseContent(string $content): array
    {
        $pattern = '/\\ACông việc đã hoàn thành:\\R(.*?)\\R{2,}Kỹ năng học được:\\R(.*?)\\R{2,}Khó khăn gặp phải:\\R(.*?)\\R{2,}Giải pháp & ghi chú:\\R(.*)\\z/su';
        if (preg_match($pattern, $content, $matches) === 1) {
            return [
                'CONG_VIEC' => trim($matches[1]),
                'KY_NANG' => trim($matches[2]),
                'KHO_KHAN' => trim($matches[3]),
                'GIAI_PHAP' => trim($matches[4]),
            ];
        }

        // Tương thích các nhật ký cũ: NOI_DUNG trước đây chỉ là nội dung công việc.
        return [
            'CONG_VIEC' => $content,
            'KY_NANG' => '',
            'KHO_KHAN' => '',
            'GIAI_PHAP' => '',
        ];
    }

    private function validateInput(string $studentCode, array $input): array
    {
        $assignmentCode = self::clean($input['ma_dang_ky'] ?? '');
        $date = self::clean($input['ngay'] ?? '');
        $week = filter_var($input['tuan'] ?? null, FILTER_VALIDATE_INT);
        $work = trim((string) ($input['cong_viec'] ?? ''));
        $skills = trim((string) ($input['ky_nang'] ?? ''));
        $challenges = trim((string) ($input['kho_khan'] ?? ''));
        $solution = trim((string) ($input['giai_phap'] ?? ''));
        $progress = trim((string) ($input['tien_do'] ?? ''));

        if ($assignmentCode === '') {
            throw new DomainException('Vui lòng chọn đợt thực tập chính thức.');
        }
        if (!self::isValidDate($date)) {
            throw new DomainException('Ngày ghi nhận không hợp lệ.');
        }
        if ($week === false || $week < 1) {
            throw new DomainException('Vui lòng chọn tuần thực tập hợp lệ.');
        }
        if ($work === '') {
            throw new DomainException('Vui lòng nhập công việc đã thực hiện.');
        }
        foreach ([
            'Công việc' => $work,
            'Kỹ năng học được' => $skills,
            'Khó khăn' => $challenges,
            'Giải pháp' => $solution,
        ] as $label => $value) {
            if (function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') > 20000 : strlen($value) > 60000) {
                throw new DomainException($label . ' vượt quá độ dài cho phép.');
            }
        }
        $progressLength = function_exists('mb_strlen')
            ? mb_strlen($progress, 'UTF-8')
            : (preg_match_all('/./us', $progress) ?: strlen($progress));
        if ($progressLength > 100) {
            throw new DomainException('Tiến độ/kết quả ghi nhận tối đa 100 ký tự.');
        }

        $assignments = $this->listOfficialAssignments($studentCode);
        $selected = null;
        foreach ($assignments as $assignment) {
            if (hash_equals((string) $assignment['MA_DANG_KY'], $assignmentCode)) {
                $selected = $assignment;
                break;
            }
        }
        if ($selected === null) {
            throw new DomainException('Đợt thực tập đã chọn không thuộc hồ sơ chính thức của bạn.');
        }

        $dateObject = new DateTimeImmutable($date);
        $start = new DateTimeImmutable((string) $selected['NGAY_BAT_DAU']);
        $end = new DateTimeImmutable((string) $selected['NGAY_KET_THUC']);
        if ($end < $start || $dateObject < $start || $dateObject > $end) {
            throw new DomainException('Ngày ghi nhận phải nằm trong thời gian của đợt thực tập đã chọn.');
        }

        $matching = [];
        foreach ($assignments as $assignment) {
            if (self::isValidDate((string) $assignment['NGAY_BAT_DAU']) && self::isValidDate((string) $assignment['NGAY_KET_THUC'])) {
                $periodStart = new DateTimeImmutable((string) $assignment['NGAY_BAT_DAU']);
                $periodEnd = new DateTimeImmutable((string) $assignment['NGAY_KET_THUC']);
                if ($dateObject >= $periodStart && $dateObject <= $periodEnd) {
                    $matching[] = $assignment;
                }
            }
        }
        if (count($matching) !== 1 || (string) $matching[0]['MA_DANG_KY'] !== $assignmentCode) {
            throw new DomainException('Ngày này trùng hoặc thuộc nhiều đợt thực tập chính thức. Database chưa lưu mã hồ sơ trong nhật ký nên không thể xác định duy nhất đợt; vui lòng liên hệ quản trị viên để được hỗ trợ.');
        }

        $computedWeek = (int) floor(((int) $start->diff($dateObject)->format('%a')) / 7) + 1;
        $totalDays = (int) $start->diff($end)->format('%a') + 1;
        $totalWeeks = max(1, (int) ceil($totalDays / 7));
        if ($computedWeek > $totalWeeks || $week !== $computedWeek) {
            throw new DomainException('Tuần được chọn không khớp với ngày ghi nhận. Vui lòng kiểm tra lại ngày và tuần.');
        }

        return [
            'date' => $date,
            'week' => $computedWeek,
            'work' => $work,
            'skills' => $skills,
            'challenges' => $challenges,
            'solution' => $solution,
            'progress' => $progress,
        ];
    }

    private function listOfficialAssignments(string $studentCode): array
    {
        $statement = $this->pdo->prepare(
            "SELECT DK.MA_DANG_KY, DK.MA_DOT, DK.TRANG_THAI,
                    D.TEN_DOT, D.NGAY_BAT_DAU, D.NGAY_KET_THUC
             FROM DANG_KY_THUC_TAP DK
             INNER JOIN DOT_THUC_TAP D ON D.MA_DOT = DK.MA_DOT
             WHERE DK.MA_SV = :student_code
               AND DK.TRANG_THAI IN ('DA_TIEP_NHAN', 'DANG_THUC_TAP', 'HOAN_THANH')
             ORDER BY D.NGAY_BAT_DAU DESC, DK.MA_DANG_KY DESC"
        );
        $statement->execute(['student_code' => $studentCode]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    private function matchAssignmentForDate(string $date, array $assignments): ?array
    {
        if (!self::isValidDate($date)) {
            return null;
        }
        $dateObject = new DateTimeImmutable($date);
        $matches = [];
        foreach ($assignments as $assignment) {
            $startValue = (string) ($assignment['NGAY_BAT_DAU'] ?? '');
            $endValue = (string) ($assignment['NGAY_KET_THUC'] ?? '');
            if (!self::isValidDate($startValue) || !self::isValidDate($endValue)) {
                continue;
            }
            $start = new DateTimeImmutable($startValue);
            $end = new DateTimeImmutable($endValue);
            if ($end >= $start && $dateObject >= $start && $dateObject <= $end) {
                $matches[] = ['assignment' => $assignment, 'start' => $start, 'end' => $end];
            }
        }
        if (count($matches) !== 1) {
            return null;
        }

        $match = $matches[0];
        $elapsed = (int) $match['start']->diff($dateObject)->format('%a');
        $week = (int) floor($elapsed / 7) + 1;
        $weekStart = $match['start']->modify('+' . (($week - 1) * 7) . ' days');
        $weekEnd = $weekStart->modify('+6 days');
        if ($weekEnd > $match['end']) {
            $weekEnd = $match['end'];
        }
        return [
            'MA_DANG_KY' => $match['assignment']['MA_DANG_KY'],
            'TEN_DOT' => $match['assignment']['TEN_DOT'],
            'week' => $week,
            'weekStart' => $weekStart,
            'weekEnd' => $weekEnd,
        ];
    }

    private static function encodeContent(array $data): string
    {
        return "Công việc đã hoàn thành:\n" . $data['work'] . "\n\n"
            . "Kỹ năng học được:\n" . $data['skills'] . "\n\n"
            . "Khó khăn gặp phải:\n" . $data['challenges'] . "\n\n"
            . "Giải pháp & ghi chú:\n" . $data['solution'];
    }

    private static function makeTitle(string $work): string
    {
        $line = trim((string) (preg_split('/\\R/u', $work, 2)[0] ?? ''));
        if ($line === '') {
            $line = 'Nhật ký thực tập';
        }
        if (function_exists('mb_strlen') && mb_strlen($line, 'UTF-8') > 90) {
            return mb_substr($line, 0, 87, 'UTF-8') . '…';
        }
        return strlen($line) > 90 ? substr($line, 0, 87) . '…' : $line;
    }

    private static function clean(mixed $value): string
    {
        return is_string($value) ? trim($value) : (is_int($value) ? (string) $value : '');
    }

    private static function isValidDate(string $date): bool
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }
}
