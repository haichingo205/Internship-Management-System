<?php
declare(strict_types=1);

final class AdminAnalyticsRepository
{
    public function __construct(private PDO $pdo) {}

    public function filters(): array
    {
        return [
            'years'=>$this->pdo->query("SELECT MA_NAM_HOC,TEN_NAM_HOC FROM NAM_HOC ORDER BY NGAY_BAT_DAU DESC")->fetchAll(),
            'periods'=>$this->pdo->query("SELECT MA_DOT,TEN_DOT,HOC_KY,MA_NAM_HOC,NGAY_BAT_DAU FROM DOT_THUC_TAP ORDER BY NGAY_BAT_DAU DESC")->fetchAll(),
            'majors'=>$this->pdo->query("SELECT MA_NGANH,TEN_NGANH FROM NGANH ORDER BY TEN_NGANH")->fetchAll(),
            'semesters'=>$this->pdo->query("SELECT DISTINCT HOC_KY FROM DOT_THUC_TAP ORDER BY HOC_KY")->fetchAll(PDO::FETCH_COLUMN),
        ];
    }



    private function selectedRegistrationSql(): string
    {
        return "SELECT DK0.* FROM DANG_KY_THUC_TAP DK0 WHERE DK0.MA_DANG_KY=(
            SELECT D2.MA_DANG_KY FROM DANG_KY_THUC_TAP D2
            WHERE D2.MA_SV=DK0.MA_SV AND D2.MA_DOT=DK0.MA_DOT
            ORDER BY FIELD(D2.TRANG_THAI,'HOAN_THANH','DANG_THUC_TAP','DA_TIEP_NHAN','DA_PHONG_VAN','DA_DUYET','CHO_DUYET','TU_CHOI'),
            D2.UPDATED_AT DESC,D2.CREATED_AT DESC,D2.MA_DANG_KY DESC LIMIT 1
        )";
    }
    private function periodScope(array $f, string $alias='DT'): array
    {
        $w=['1=1'];$p=[];
        if (($f['year']??'')!=='') {$w[]="$alias.MA_NAM_HOC=:year";$p['year']=$f['year'];}
        if (($f['period']??'')!=='') {$w[]="$alias.MA_DOT=:period";$p['period']=$f['period'];}
        if (($f['semester']??'')!=='') {$w[]="$alias.HOC_KY=:semester";$p['semester']=$f['semester'];}
        return [$w,$p];
    }

    private function studentScope(array $f, string $sv='SV', string $dt='DT', string $dk='DK'): array
    {
        [$w,$p]=$this->periodScope($f,$dt);
        if (($f['major']??'')!=='') {$w[]="$sv.MA_NGANH=:major";$p['major']=$f['major'];}
        if (($f['from']??'')!=='') {$w[]="DATE($dk.NGAY_DANG_KY)>=:from_date";$p['from_date']=$f['from'];}
        if (($f['to']??'')!=='') {$w[]="DATE($dk.NGAY_DANG_KY)<=:to_date";$p['to_date']=$f['to'];}
        return [$w,$p];
    }

    public function dashboard(array $f): array
    {
        [$scope,$params]=$this->periodScope($f);
        [$sw,$sp]=$this->studentScope($f);
        $studentWhere=implode(' AND ',$sw);
        $p=$sp;
        $eligible="DK.TRANG_THAI IN ('DA_TIEP_NHAN','DANG_THUC_TAP','HOAN_THANH')";
        $studentSql=" FROM (".$this->selectedRegistrationSql().") DK JOIN SINH_VIEN SV ON SV.MA_SV=DK.MA_SV JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT WHERE $studentWhere";
        $student=$this->pdo->prepare("SELECT
            COUNT(DISTINCT DK.MA_SV) AS registered,
            COUNT(DISTINCT CASE WHEN $eligible THEN DK.MA_SV END) AS accepted,
            COUNT(DISTINCT CASE WHEN DK.TRANG_THAI IN ('DA_DUYET','DA_PHONG_VAN') THEN DK.MA_SV END) AS without_place,
            COUNT(DISTINCT CASE WHEN DK.TRANG_THAI='HOAN_THANH' THEN DK.MA_SV END) AS completed
            $studentSql");
        $student->execute($p);
        $studentStats=$student->fetch() ?: [];
        $totalStudents=$this->pdo->prepare("SELECT COUNT(DISTINCT SV.MA_SV) FROM SINH_VIEN SV".(($f['major']??'')!==''?" WHERE SV.MA_NGANH=:major":""));
        $totalStudents->execute(($f['major']??'')!==''?['major'=>$f['major']]:[]);
        $studentStats['total_students']=(int)$totalStudents->fetchColumn();

        // DOANH_NGHIEP has no approval-status column; count entities only, without fabricating approval buckets.
        $companyCount=(int)$this->pdo->query("SELECT COUNT(*) FROM DOANH_NGHIEP")->fetchColumn();

        // Recruitment posts can be scoped by period, major and posting date; application records are DANG_KY_THUC_TAP.
        $rw=['1=1'];$rp=[];
        if (($f['period']??'')!=='') {$rw[]='TT.MA_DOT=:rp_period';$rp['rp_period']=$f['period'];}
        if (($f['year']??'')!=='') {$rw[]='DT.MA_NAM_HOC=:rp_year';$rp['rp_year']=$f['year'];}
        if (($f['semester']??'')!=='') {$rw[]='DT.HOC_KY=:rp_semester';$rp['rp_semester']=$f['semester'];}
        if (($f['major']??'')!=='') {$rw[]='TT.MA_NGANH=:rp_major';$rp['rp_major']=$f['major'];}
        if (($f['from']??'')!=='') {$rw[]='TT.NGAY_DANG>=:rp_from';$rp['rp_from']=$f['from'];}
        if (($f['to']??'')!=='') {$rw[]='TT.NGAY_DANG<=:rp_to';$rp['rp_to']=$f['to'];}
        $rwhere=implode(' AND ',$rw);
        $recruit=$this->pdo->prepare("SELECT COUNT(DISTINCT TT.MA_TIN) posts,COUNT(DISTINCT DK.MA_DANG_KY) applications,
            COUNT(DISTINCT CASE WHEN DK.TRANG_THAI IN ('DA_TIEP_NHAN','DANG_THUC_TAP','HOAN_THANH') THEN DK.MA_SV END) accepted,
            COUNT(DISTINCT CASE WHEN DK.TRANG_THAI IN ('DA_TIEP_NHAN','DANG_THUC_TAP','HOAN_THANH') THEN DK.MA_DANG_KY END) accepted_applications
            FROM TIN_TUYEN_DUNG TT LEFT JOIN DOT_THUC_TAP DT ON DT.MA_DOT=TT.MA_DOT
            LEFT JOIN DANG_KY_THUC_TAP DK ON DK.MA_TIN=TT.MA_TIN WHERE $rwhere");
        $recruit->execute($rp);$recruitStats=$recruit->fetch() ?: [];

        // Report statistics use actual submission dates and published evaluations.
        $bw=['1=1'];$bp=[];
        if (($f['period']??'')!=='') {$bw[]='DK.MA_DOT=:bp_period';$bp['bp_period']=$f['period'];}
        if (($f['year']??'')!=='') {$bw[]='DT.MA_NAM_HOC=:bp_year';$bp['bp_year']=$f['year'];}
        if (($f['semester']??'')!=='') {$bw[]='DT.HOC_KY=:bp_semester';$bp['bp_semester']=$f['semester'];}
        if (($f['major']??'')!=='') {$bw[]='SV.MA_NGANH=:bp_major';$bp['bp_major']=$f['major'];}
        if (($f['from']??'')!=='') {$bw[]='DATE(BC.NGAY_NOP)>=:bp_from';$bp['bp_from']=$f['from'];}
        if (($f['to']??'')!=='') {$bw[]='DATE(BC.NGAY_NOP)<=:bp_to';$bp['bp_to']=$f['to'];}
        $bwhere=implode(' AND ',$bw);
        $report=$this->pdo->prepare("SELECT COUNT(DISTINCT BC.MA_BC) total_reports,
            COUNT(DISTINCT BC.MA_BC) submitted,
            COUNT(DISTINCT CASE WHEN BC.TRANG_THAI='DA_CHAM' OR DG.TRANG_THAI='DA_CONG_BO' THEN BC.MA_BC END) evaluated,
            AVG(CASE WHEN DG.TRANG_THAI='DA_CONG_BO' THEN DG.DIEM END) avg_score
            FROM BAO_CAO_THUC_TAP BC JOIN DANG_KY_THUC_TAP DK ON DK.MA_DANG_KY=BC.MA_DANG_KY
            JOIN SINH_VIEN SV ON SV.MA_SV=DK.MA_SV JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT
            LEFT JOIN DANH_GIA_THUC_TAP DG ON DG.MA_BC=BC.MA_BC AND DG.TRANG_THAI='DA_CONG_BO' WHERE $bwhere");
        $report->execute($bp);$reportStats=$report->fetch() ?: [];

        $major=$this->pdo->prepare("SELECT NG.TEN_NGANH,COUNT(DISTINCT DK.MA_SV) total
            FROM (".$this->selectedRegistrationSql().") DK JOIN SINH_VIEN SV ON SV.MA_SV=DK.MA_SV JOIN NGANH NG ON NG.MA_NGANH=SV.MA_NGANH
            JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT WHERE $studentWhere GROUP BY NG.MA_NGANH,NG.TEN_NGANH ORDER BY total DESC,NG.TEN_NGANH");
        $major->execute($p);$majorRows=$major->fetchAll();

        $weekly=$this->pdo->prepare("SELECT DATE_FORMAT(BC.NGAY_NOP,'%Y-%u') period_key,MIN(DATE(BC.NGAY_NOP)) week_start,COUNT(DISTINCT BC.MA_BC) total
            FROM BAO_CAO_THUC_TAP BC JOIN DANG_KY_THUC_TAP DK ON DK.MA_DANG_KY=BC.MA_DANG_KY
            JOIN SINH_VIEN SV ON SV.MA_SV=DK.MA_SV JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT
            WHERE ".implode(' AND ',array_filter($bw,fn($x)=>!str_contains($x,'BC.NGAY_NOP') || true))."
            GROUP BY DATE_FORMAT(BC.NGAY_NOP,'%Y-%u') ORDER BY period_key");
        $weekly->execute($bp);$weeklyRows=$weekly->fetchAll();

        $status=$this->pdo->prepare("SELECT
            COUNT(DISTINCT CASE WHEN DK.TRANG_THAI IN ('DA_TIEP_NHAN','DANG_THUC_TAP','HOAN_THANH') THEN DK.MA_SV END) accepted,
            COUNT(DISTINCT CASE WHEN DK.TRANG_THAI IN ('DA_DUYET','DA_PHONG_VAN') THEN DK.MA_SV END) waiting_place,
            COUNT(DISTINCT CASE WHEN DK.TRANG_THAI='CHO_DUYET' THEN DK.MA_SV END) pending
            FROM (".$this->selectedRegistrationSql().") DK JOIN SINH_VIEN SV ON SV.MA_SV=DK.MA_SV JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT WHERE $studentWhere");
        $status->execute($p);$acceptance=$status->fetch() ?: [];

        $lecturers=$this->pdo->prepare("SELECT GV.MA_GV,GV.HO_TEN,GV.HOC_VI,COUNT(DISTINCT DK.MA_SV) students
            FROM GIANG_VIEN GV LEFT JOIN (".$this->selectedRegistrationSql().") DK ON DK.MA_GV=GV.MA_GV
            LEFT JOIN SINH_VIEN SV ON SV.MA_SV=DK.MA_SV LEFT JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT
            WHERE (:period_empty='' OR DT.MA_DOT=:lperiod) AND (:year_empty='' OR DT.MA_NAM_HOC=:lyear)
            AND (:sem_empty='' OR DT.HOC_KY=:lsemester) AND (:major_empty='' OR SV.MA_NGANH=:lmajor)
            AND (:from_empty='' OR DATE(DK.NGAY_DANG_KY)>=:lfrom) AND (:to_empty='' OR DATE(DK.NGAY_DANG_KY)<=:lto)
            GROUP BY GV.MA_GV,GV.HO_TEN,GV.HOC_VI ORDER BY students DESC,GV.HO_TEN LIMIT 10");
        $lecturers->execute(['period_empty'=>$f['period']??'','lperiod'=>$f['period']??'','year_empty'=>$f['year']??'','lyear'=>$f['year']??'','sem_empty'=>$f['semester']??'','lsemester'=>$f['semester']??'','major_empty'=>$f['major']??'','lmajor'=>$f['major']??'','from_empty'=>$f['from']??'','lfrom'=>$f['from']??'','to_empty'=>$f['to']??'','lto'=>$f['to']??'']);
        $lecturerRows=$lecturers->fetchAll();

        $periods=$this->pdo->prepare("SELECT DT.MA_DOT,DT.TEN_DOT,COUNT(DISTINCT DK.MA_SV) registered,
            COUNT(DISTINCT CASE WHEN DK.TRANG_THAI IN ('DA_TIEP_NHAN','DANG_THUC_TAP','HOAN_THANH') THEN DK.MA_SV END) accepted,
            COUNT(DISTINCT BC.MA_BC) reports
            FROM DOT_THUC_TAP DT LEFT JOIN DANG_KY_THUC_TAP DK ON DK.MA_DOT=DT.MA_DOT
            LEFT JOIN BAO_CAO_THUC_TAP BC ON BC.MA_DANG_KY=DK.MA_DANG_KY
            WHERE (:year_empty='' OR DT.MA_NAM_HOC=:pyear) AND (:period_empty='' OR DT.MA_DOT=:period)
            AND (:sem_empty='' OR DT.HOC_KY=:semester) GROUP BY DT.MA_DOT,DT.TEN_DOT,DT.NGAY_BAT_DAU ORDER BY DT.NGAY_BAT_DAU DESC LIMIT 3");
        $periods->execute(['year_empty'=>$f['year']??'','pyear'=>$f['year']??'','period_empty'=>$f['period']??'','period'=>$f['period']??'','sem_empty'=>$f['semester']??'','semester'=>$f['semester']??'']);
        $periodRows=$periods->fetchAll();

        return compact('studentStats','companyCount','recruitStats','reportStats','majorRows','weeklyRows','acceptance','lecturerRows','periodRows');
    }
}
