<?php
declare(strict_types=1);

return static function (PDO $pdo, string $studentCode): array {
    $studentCode = strtoupper(trim($studentCode));
    if ($studentCode === '' || !preg_match('/^[A-Z0-9_-]{1,20}$/', $studentCode)) {
        throw new DomainException('Mã sinh viên không hợp lệ.');
    }

    $formatDate = static function (?string $value): string {
        if ($value === null || $value === '') {
            return '—';
        }

        return (new DateTimeImmutable($value))->format('d/m/Y');
    };

    $studentQuery = $pdo->prepare(
        'SELECT SV.MA_SV, SV.HO_TEN, NG.TEN_NGANH
         FROM SINH_VIEN SV
         INNER JOIN NGANH NG ON NG.MA_NGANH = SV.MA_NGANH
         WHERE SV.MA_SV = :student_code
         LIMIT 1'
    );
    $studentQuery->execute(['student_code' => $studentCode]);
    $student = $studentQuery->fetch();

    if ($student === false) {
        throw new DomainException('Không tìm thấy sinh viên trong cơ sở dữ liệu.');
    }

    $registrationQuery = $pdo->prepare(
        'SELECT DK.MA_DANG_KY, DK.TRANG_THAI, DK.NGAY_DANG_KY, DK.NGAY_DUYET,
                DOT.TEN_DOT, DOT.HOC_KY, DOT.NGAY_BAT_DAU, DOT.NGAY_KET_THUC,
                NH.TEN_NAM_HOC, DN.TEN_DN, VT.TEN_VI_TRI,
                (SELECT COUNT(*) FROM BAO_CAO_THUC_TAP BC
                 WHERE BC.MA_DANG_KY = DK.MA_DANG_KY) AS SO_BAO_CAO
         FROM DANG_KY_THUC_TAP DK
         INNER JOIN TIN_TUYEN_DUNG TIN ON TIN.MA_TIN = DK.MA_TIN
         INNER JOIN DOANH_NGHIEP DN ON DN.MA_DN = TIN.MA_DN
         INNER JOIN VI_TRI_THUC_TAP VT ON VT.MA_VI_TRI = TIN.MA_VI_TRI
         INNER JOIN DOT_THUC_TAP DOT ON DOT.MA_DOT = DK.MA_DOT
         INNER JOIN NAM_HOC NH ON NH.MA_NAM_HOC = DOT.MA_NAM_HOC
         WHERE DK.MA_SV = :student_code
         ORDER BY DK.NGAY_DANG_KY DESC'
    );
    $registrationQuery->execute(['student_code' => $studentCode]);
    $registrations = $registrationQuery->fetchAll();
    $latestRegistration = $registrations[0] ?? null;

    $notificationCountQuery = $pdo->prepare(
        'SELECT COUNT(*) FROM THONG_BAO WHERE MA_SV = :student_code OR (MA_SV IS NULL AND MA_DN IS NULL AND MA_GV IS NULL)'
    );
    $notificationCountQuery->execute(['student_code' => $studentCode]);
    $notificationCount = (int) $notificationCountQuery->fetchColumn();

    $notificationQuery = $pdo->prepare(
        'SELECT TIEU_DE, NOI_DUNG, NGAY_GUI, LOAI_TB
         FROM THONG_BAO
         WHERE MA_SV = :student_code OR (MA_SV IS NULL AND MA_DN IS NULL AND MA_GV IS NULL)
         ORDER BY NGAY_GUI DESC, CREATED_AT DESC
         LIMIT 5'
    );
    $notificationQuery->execute(['student_code' => $studentCode]);
    $notifications = array_map(static function (array $notification) use ($formatDate): array {
        return [
            'title' => $notification['TIEU_DE'],
            'desc' => $notification['NOI_DUNG'],
            'meta' => 'Gửi ngày ' . $formatDate($notification['NGAY_GUI']),
            'icon' => 'notifications',
            'tone' => 'info',
            // THONG_BAO không lưu trạng thái đã đọc.
            'unread' => false,
        ];
    }, $notificationQuery->fetchAll());

    $interviewQuery = $pdo->prepare(
        "SELECT LPV.THOI_GIAN, LPV.HINH_THUC, LPV.DIA_DIEM, DN.TEN_DN
         FROM LICH_PHONG_VAN LPV
         INNER JOIN DOANH_NGHIEP DN ON DN.MA_DN = LPV.MA_DN
         WHERE LPV.MA_SV = :student_code
           AND LPV.THOI_GIAN >= CURRENT_TIMESTAMP
           AND LPV.TRANG_THAI = 'CHO_PHONG_VAN'
         ORDER BY LPV.THOI_GIAN ASC
         LIMIT 1"
    );
    $interviewQuery->execute(['student_code' => $studentCode]);
    $upcomingInterview = $interviewQuery->fetch() ?: null;

    $approvedJournalQuery = $pdo->prepare(
        "SELECT COUNT(*)
         FROM NHAT_KY_THUC_TAP
         WHERE MA_SV = :student_code AND TRANG_THAI_DUYET = 'DA_DUYET'"
    );
    $approvedJournalQuery->execute(['student_code' => $studentCode]);
    $approvedJournalCount = (int) $approvedJournalQuery->fetchColumn();

    $reportQuery = $pdo->prepare(
        'SELECT COUNT(*)
         FROM BAO_CAO_THUC_TAP BC
         INNER JOIN DANG_KY_THUC_TAP DK ON DK.MA_DANG_KY = BC.MA_DANG_KY
         WHERE DK.MA_SV = :student_code'
    );
    $reportQuery->execute(['student_code' => $studentCode]);
    $reportCount = (int) $reportQuery->fetchColumn();

    $statusLabels = [
        'CHO_DUYET' => 'Chờ xét duyệt',
        'DA_DUYET' => 'Đã duyệt',
        'TU_CHOI' => 'Từ chối',
        'DA_PHONG_VAN' => 'Đã phỏng vấn',
        'DA_TIEP_NHAN' => 'Đã tiếp nhận',
        'DANG_THUC_TAP' => 'Đang thực tập',
        'HOAN_THANH' => 'Hoàn thành',
    ];
    $statusTones = [
        'DA_TIEP_NHAN' => 'success',
        'DANG_THUC_TAP' => 'success',
        'HOAN_THANH' => 'success',
        'DA_PHONG_VAN' => 'warning',
        'DA_DUYET' => 'warning',
        'TU_CHOI' => 'info',
        'CHO_DUYET' => 'info',
    ];

    $applicationRows = array_slice($registrations, 0, 5);
    $applications = array_map(static function (array $registration) use ($statusLabels, $statusTones, $formatDate): array {
        $status = $registration['TRANG_THAI'];

        return [
            'company' => $registration['TEN_DN'],
            'position' => $registration['TEN_VI_TRI'],
            'date' => $formatDate($registration['NGAY_DANG_KY']),
            'status' => $statusLabels[$status] ?? $status,
            'tone' => $statusTones[$status] ?? 'info',
        ];
    }, $applicationRows);

    $status = $latestRegistration['TRANG_THAI'] ?? null;
    $internshipStatus = $status === null
        ? 'Chưa đăng ký'
        : ($statusLabels[$status] ?? $status);
    $company = $latestRegistration['TEN_DN'] ?? 'Chưa có doanh nghiệp';

    $currentStage = match ($status) {
        'CHO_DUYET', 'TU_CHOI' => 2,
        'DA_DUYET', 'DA_PHONG_VAN', 'DA_TIEP_NHAN' => 3,
        'DANG_THUC_TAP' => 4,
        'HOAN_THANH' => 5,
        default => 1,
    };
    $progress = $latestRegistration === null ? 0 : $currentStage * 20;

    $weekLabel = 'Chưa có đợt thực tập';
    if ($latestRegistration !== null) {
        $start = new DateTimeImmutable($latestRegistration['NGAY_BAT_DAU']);
        $end = new DateTimeImmutable($latestRegistration['NGAY_KET_THUC']);
        if ($status === 'DANG_THUC_TAP') {
            $today = new DateTimeImmutable('today');
            $durationDays = max(1, (int) $start->diff($end)->format('%a') + 1);
            $elapsedDays = max(0, (int) $start->diff($today)->format('%r%a'));
            $totalWeeks = (int) ceil($durationDays / 7);
            $currentWeek = min($totalWeeks, (int) floor($elapsedDays / 7) + 1);
            $weekLabel = 'Tuần ' . $currentWeek . ' / ' . $totalWeeks;
        } else {
            $weekLabel = $start->format('d/m/Y') . ' – ' . $end->format('d/m/Y');
        }
    }

    $stageTitles = [
        'Đăng ký thực tập',
        'Chờ xét duyệt',
        'Được tiếp nhận',
        'Đang thực tập',
        'Hoàn thành thực tập',
    ];
    $stages = [];
    foreach ($stageTitles as $index => $title) {
        $stageNumber = $index + 1;
        $state = $stageNumber < $currentStage
            ? 'done'
            : ($stageNumber === $currentStage ? 'current' : 'upcoming');
        if ($status === 'HOAN_THANH') {
            $state = 'done';
        }

        $stageDate = match ($stageNumber) {
            1 => $latestRegistration === null ? 'Chưa đăng ký' : $formatDate($latestRegistration['NGAY_DANG_KY']),
            2 => $latestRegistration === null
                ? 'Chưa có dữ liệu'
                : ($latestRegistration['NGAY_DUYET'] === null
                    ? 'Đang chờ'
                    : $formatDate($latestRegistration['NGAY_DUYET'])),
            3 => in_array($status, ['DA_TIEP_NHAN', 'DANG_THUC_TAP', 'HOAN_THANH'], true)
                ? 'Ngày tiếp nhận chưa được lưu'
                : 'Chưa tiếp nhận',
            4 => $status === 'DANG_THUC_TAP' ? $weekLabel : 'Chưa bắt đầu',
            5 => $latestRegistration === null ? 'Chưa có dữ liệu' : $formatDate($latestRegistration['NGAY_KET_THUC']),
        };
        $stages[] = ['title' => $title, 'date' => $stageDate, 'state' => $state];
    }

    $periodLabel = $latestRegistration === null
        ? 'Chưa có đợt thực tập'
        : $latestRegistration['HOC_KY'] . ' · ' . $latestRegistration['TEN_NAM_HOC'];
    $applicationsCount = count($registrations);
    $acceptedCount = count(array_filter($registrations, static function (array $registration): bool {
        return in_array($registration['TRANG_THAI'], ['DA_TIEP_NHAN', 'DANG_THUC_TAP', 'HOAN_THANH'], true);
    }));
    $pendingCount = count(array_filter($registrations, static function (array $registration): bool {
        return in_array($registration['TRANG_THAI'], ['CHO_DUYET', 'DA_DUYET', 'DA_PHONG_VAN'], true);
    }));

    $interviewValue = $upcomingInterview === null
        ? '—'
        : (new DateTimeImmutable($upcomingInterview['THOI_GIAN']))->format('d/m/Y');
    $interviewCaption = $upcomingInterview === null
        ? 'Chưa có lịch phỏng vấn sắp tới'
        : (new DateTimeImmutable($upcomingInterview['THOI_GIAN']))->format('H:i')
            . ' · ' . $upcomingInterview['TEN_DN'] . ' · ' . $upcomingInterview['HINH_THUC'];

    $milestones = [];
    if ($upcomingInterview !== null) {
        $milestones[] = [
            'title' => 'Phỏng vấn ' . $upcomingInterview['TEN_DN'],
            'date' => (new DateTimeImmutable($upcomingInterview['THOI_GIAN']))->format('d/m/Y · H:i'),
            'type' => 'Phỏng vấn',
            'tone' => 'info',
        ];
    }
    if ($latestRegistration !== null && $status === 'DANG_THUC_TAP') {
        $milestones[] = [
            'title' => 'Kết thúc đợt thực tập',
            'date' => $formatDate($latestRegistration['NGAY_KET_THUC']),
            'type' => 'Thực tập',
            'tone' => 'warning',
        ];
    }

    $initials = '';
    foreach (preg_split('/\s+/u', trim($student['HO_TEN'])) ?: [] as $word) {
        if (preg_match('/^\p{L}/u', $word, $match) === 1) {
            $initials .= $match[0];
        }
    }

    return [
        'student' => [
            'name' => $student['HO_TEN'],
            'initials' => $initials,
            'code' => $student['MA_SV'],
            'faculty' => $student['TEN_NGANH'],
        ],
        'intro' => 'Chào mừng bạn quay trở lại hệ thống quản lý thực tập.',
        'internship_period' => $periodLabel,
        'semester_label' => $periodLabel,
        'badges' => [
            'applications' => $applicationsCount,
            'notifications' => $notificationCount,
        ],
        'notifications' => array_map(static function (array $notification): array {
            return [
                'title' => $notification['title'],
                'meta' => $notification['meta'],
                'icon' => $notification['icon'],
                'tone' => $notification['tone'],
                'unread' => $notification['unread'],
            ];
        }, $notifications),
        'dashboard' => [
            'internship' => [
                'status' => $internshipStatus,
                'company' => $company,
                'week' => $weekLabel,
                'progress' => $progress,
                'current_stage' => $currentStage,
            ],
            'kpis' => [
                [
                    'title' => 'Trạng thái thực tập',
                    'value' => $internshipStatus,
                    'caption' => $company . ' · ' . $weekLabel,
                    'icon' => 'verified',
                    'tone' => 'success',
                    'kind' => 'status',
                ],
                [
                    'title' => 'Số đơn ứng tuyển',
                    'value' => (string) $applicationsCount,
                    'caption' => $acceptedCount . ' đã tiếp nhận · ' . $pendingCount . ' đang xử lý',
                    'icon' => 'description',
                    'tone' => 'primary',
                ],
                [
                    'title' => 'Lịch phỏng vấn sắp tới',
                    'value' => $interviewValue,
                    'caption' => $interviewCaption,
                    'icon' => 'event',
                    'tone' => 'warning',
                ],
                [
                    'title' => 'Báo cáo đã nộp',
                    'value' => (string) $reportCount,
                    'caption' => $approvedJournalCount . ' nhật ký đã được duyệt',
                    'icon' => 'task_alt',
                    'tone' => 'success',
                ],
            ],
            'stages' => $stages,
            'applications' => $applications,
            'notifications' => $notifications,
            'quick_actions' => [
                ['label' => 'Đăng ký thực tập', 'icon' => 'person_add_alt_1', 'href' => 'dang-ky-thuc-tap', 'primary' => true],
                ['label' => 'Tìm cơ hội thực tập', 'icon' => 'work_outline', 'href' => 'co-hoi-thuc-tap'],
                ['label' => 'Cập nhật hồ sơ', 'icon' => 'person', 'href' => 'ho-so-ca-nhan'],
                ['label' => 'Nộp báo cáo', 'icon' => 'note_add', 'href' => 'bao-cao-thuc-tap'],
            ],
            'milestones' => $milestones,
        ],
    ];
};
