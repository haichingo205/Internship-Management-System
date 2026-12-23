<?php
declare(strict_types=1);

/** Dữ liệu Dashboard chỉ trong phạm vi MA_GV của phiên đăng nhập. */
return static function (PDO $pdo, string $accountId, string $teacherId, string $yearId = '', string $periodId = ''): array {
    $profile = $pdo->prepare(
        "SELECT GV.MA_GV, GV.HO_TEN, GV.HOC_VI, GV.EMAIL, GV.SDT, NG.TEN_NGANH
         FROM TAI_KHOAN TK
         INNER JOIN GIANG_VIEN GV ON GV.MA_TK = TK.MA_TK
         INNER JOIN NGANH NG ON NG.MA_NGANH = GV.MA_NGANH
         WHERE TK.MA_TK = :tk AND GV.MA_GV = :gv
           AND TK.VAI_TRO = 'GIANG_VIEN' AND TK.TRANG_THAI = 'HOAT_DONG' LIMIT 1"
    );
    $profile->execute(['tk' => $accountId, 'gv' => $teacherId]);
    $teacher = $profile->fetch();
    if (!$teacher) throw new DomainException('Không tìm thấy hồ sơ giảng viên hợp lệ.');

    $years = $pdo->query("SELECT MA_NAM_HOC, TEN_NAM_HOC FROM NAM_HOC ORDER BY NGAY_BAT_DAU DESC")->fetchAll();
    $validYears = array_column($years, 'MA_NAM_HOC');
    if ($yearId !== '' && !in_array($yearId, $validYears, true)) $yearId = '';
    $periodSql = "SELECT MA_DOT, TEN_DOT, MA_NAM_HOC FROM DOT_THUC_TAP";
    $periodParams = [];
    if ($yearId !== '') { $periodSql .= " WHERE MA_NAM_HOC = :year"; $periodParams['year'] = $yearId; }
    $periodSql .= " ORDER BY NGAY_BAT_DAU DESC";
    $periodStmt = $pdo->prepare($periodSql); $periodStmt->execute($periodParams);
    $periods = $periodStmt->fetchAll();
    $validPeriods = array_column($periods, 'MA_DOT');
    if ($periodId !== '' && !in_array($periodId, $validPeriods, true)) $periodId = '';

    $where = " DK.MA_GV = :gv ";
    $params = ['gv' => $teacherId];
    if ($yearId !== '') { $where .= " AND DT.MA_NAM_HOC = :year "; $params['year'] = $yearId; }
    if ($periodId !== '') { $where .= " AND DK.MA_DOT = :period "; $params['period'] = $periodId; }

    $summaryStmt = $pdo->prepare(
        "SELECT COUNT(DISTINCT DK.MA_SV) AS TOTAL_STUDENTS,
          COUNT(DK.MA_DANG_KY) AS TOTAL_APPLICATIONS,
          SUM(DK.TRANG_THAI = 'DANG_THUC_TAP') AS ACTIVE_STUDENTS,
          SUM(DK.TRANG_THAI = 'HOAN_THANH') AS COMPLETED_STUDENTS,
          SUM(DK.TRANG_THAI = 'CHO_DUYET') AS PENDING_APPLICATIONS
         FROM DANG_KY_THUC_TAP DK INNER JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT
         WHERE $where"
    );
    $summaryStmt->execute($params); $summary = $summaryStmt->fetch() ?: [];

    $reportStmt = $pdo->prepare(
        "SELECT COUNT(DISTINCT BC.MA_BC) AS TOTAL_REPORTS,
          COUNT(DISTINCT CASE WHEN DG.MA_DG IS NULL THEN BC.MA_BC END) AS WAITING_REPORTS,
          COUNT(DISTINCT CASE WHEN DG.MA_DG IS NOT NULL THEN BC.MA_BC END) AS REVIEWED_REPORTS
         FROM BAO_CAO_THUC_TAP BC
         INNER JOIN DANG_KY_THUC_TAP DK ON DK.MA_DANG_KY=BC.MA_DANG_KY
         INNER JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT
         LEFT JOIN DANH_GIA_THUC_TAP DG ON DG.MA_BC=BC.MA_BC AND DG.MA_GV=DK.MA_GV
         WHERE $where"
    );
    $reportStmt->execute($params); $reports = $reportStmt->fetch() ?: [];

    $listStmt = $pdo->prepare(
        "SELECT DK.MA_DANG_KY, SV.MA_SV, SV.HO_TEN, DK.TRANG_THAI, DK.NGAY_DANG_KY,
          DN.TEN_DN, VT.TEN_VI_TRI, DT.TEN_DOT
         FROM DANG_KY_THUC_TAP DK
         INNER JOIN SINH_VIEN SV ON SV.MA_SV=DK.MA_SV
         INNER JOIN TIN_TUYEN_DUNG TIN ON TIN.MA_TIN=DK.MA_TIN
         INNER JOIN DOANH_NGHIEP DN ON DN.MA_DN=TIN.MA_DN
         INNER JOIN VI_TRI_THUC_TAP VT ON VT.MA_VI_TRI=TIN.MA_VI_TRI
         INNER JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT
         WHERE $where ORDER BY DK.NGAY_DANG_KY DESC LIMIT 10"
    );
    $listStmt->execute($params);

    $deadlineStmt = $pdo->prepare(
        "SELECT DT.MA_DOT, DT.TEN_DOT, DT.NGAY_KET_THUC
         FROM DOT_THUC_TAP DT
         INNER JOIN DANG_KY_THUC_TAP DK ON DK.MA_DOT=DT.MA_DOT
         WHERE DK.MA_GV=:gv AND DT.NGAY_KET_THUC >= CURRENT_DATE()
         GROUP BY DT.MA_DOT, DT.TEN_DOT, DT.NGAY_KET_THUC
         ORDER BY DT.NGAY_KET_THUC ASC LIMIT 5"
    );
    $deadlineStmt->execute(['gv' => $teacherId]);

    $noticeStmt = $pdo->prepare("SELECT TIEU_DE, NGAY_GUI FROM THONG_BAO WHERE MA_GV=:gv ORDER BY NGAY_GUI DESC, CREATED_AT DESC LIMIT 5");
    $noticeStmt->execute(['gv' => $teacherId]);
    $notifications = $noticeStmt->fetchAll();

    $initials = '';
    foreach (preg_split('/\s+/u', trim($teacher['HO_TEN'])) ?: [] as $word) {
        if (preg_match('/^\p{L}/u', $word, $match)) $initials .= $match[0];
    }

    return [
        'student' => ['name'=>$teacher['HO_TEN'], 'initials'=>$initials, 'code'=>$teacher['MA_GV'], 'faculty'=>$teacher['TEN_NGANH']],
        'role_label' => 'Cổng Giảng viên',
        'teacher' => [
            'degree'=>$teacher['HOC_VI'], 'department'=>$teacher['TEN_NGANH'],
            'total_students'=>(int)($summary['TOTAL_STUDENTS'] ?? 0),
            'total_applications'=>(int)($summary['TOTAL_APPLICATIONS'] ?? 0),
            'active_students'=>(int)($summary['ACTIVE_STUDENTS'] ?? 0),
            'completed_students'=>(int)($summary['COMPLETED_STUDENTS'] ?? 0),
            'pending_applications'=>(int)($summary['PENDING_APPLICATIONS'] ?? 0),
            'total_reports'=>(int)($reports['TOTAL_REPORTS'] ?? 0),
            'waiting_reports'=>(int)($reports['WAITING_REPORTS'] ?? 0),
            'reviewed_reports'=>(int)($reports['REVIEWED_REPORTS'] ?? 0),
            'applications'=>$listStmt->fetchAll(),
            'deadlines'=>$deadlineStmt->fetchAll(),
        ],
        'years'=>$years, 'periods'=>$periods, 'selected_year'=>$yearId, 'selected_period'=>$periodId,
        'notifications'=>$notifications, 'badges'=>['notifications'=>count($notifications)],
    ];
};
