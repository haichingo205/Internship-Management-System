<?php
declare(strict_types=1);

/** Truy vấn phân hệ giảng viên, mọi phương thức đều giới hạn bởi MA_GV từ session. */
final class TeacherAssignedStudentsRepository
{
    public function __construct(private PDO $pdo) {}

    private function baseWhere(string $teacherId, array $filters, array &$params): string
    {
        $where = ' DK.MA_GV = :teacher_id ';
        $params['teacher_id'] = $teacherId;
        foreach (['period'=>'DK.MA_DOT', 'year'=>'DT.MA_NAM_HOC', 'major'=>'SV.MA_NGANH', 'status'=>'DK.TRANG_THAI'] as $key=>$column) {
            $value = isset($filters[$key]) && is_string($filters[$key]) ? trim($filters[$key]) : '';
            if ($value !== '') { $where .= " AND {$column} = :{$key} "; $params[$key] = $value; }
        }
        $q = isset($filters['q']) && is_string($filters['q']) ? trim($filters['q']) : '';
        if ($q !== '') {
            $where .= " AND (SV.MA_SV LIKE :q1 OR SV.HO_TEN LIKE :q2 OR SV.LOP LIKE :q3 OR SV.EMAIL LIKE :q4 OR DN.TEN_DN LIKE :q5) ";
            for ($i=1;$i<=5;$i++) $params['q'.$i] = '%'.$q.'%';
        }
        return $where;
    }

    private function joins(): string
    {
        return " FROM DANG_KY_THUC_TAP DK
            INNER JOIN SINH_VIEN SV ON SV.MA_SV=DK.MA_SV
            LEFT JOIN NGANH NG ON NG.MA_NGANH=SV.MA_NGANH
            INNER JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT
            LEFT JOIN NAM_HOC NH ON NH.MA_NAM_HOC=DT.MA_NAM_HOC
            LEFT JOIN TIN_TUYEN_DUNG TT ON TT.MA_TIN=DK.MA_TIN
            LEFT JOIN DOANH_NGHIEP DN ON DN.MA_DN=TT.MA_DN
            LEFT JOIN VI_TRI_THUC_TAP VT ON VT.MA_VI_TRI=TT.MA_VI_TRI ";
    }

    public function filters(string $teacherId): array
    {
        $period = $this->pdo->prepare("SELECT DISTINCT DT.MA_DOT, DT.TEN_DOT FROM DOT_THUC_TAP DT INNER JOIN DANG_KY_THUC_TAP DK ON DK.MA_DOT=DT.MA_DOT WHERE DK.MA_GV=:gv ORDER BY DT.NGAY_BAT_DAU DESC");
        $period->execute(['gv'=>$teacherId]);
        $year = $this->pdo->prepare("SELECT DISTINCT NH.MA_NAM_HOC, NH.TEN_NAM_HOC FROM NAM_HOC NH INNER JOIN DOT_THUC_TAP DT ON DT.MA_NAM_HOC=NH.MA_NAM_HOC INNER JOIN DANG_KY_THUC_TAP DK ON DK.MA_DOT=DT.MA_DOT WHERE DK.MA_GV=:gv ORDER BY NH.NGAY_BAT_DAU DESC");
        $year->execute(['gv'=>$teacherId]);
        $major = $this->pdo->prepare("SELECT DISTINCT NG.MA_NGANH, NG.TEN_NGANH FROM NGANH NG INNER JOIN SINH_VIEN SV ON SV.MA_NGANH=NG.MA_NGANH INNER JOIN DANG_KY_THUC_TAP DK ON DK.MA_SV=SV.MA_SV WHERE DK.MA_GV=:gv ORDER BY NG.TEN_NGANH");
        $major->execute(['gv'=>$teacherId]);
        return ['periods'=>$period->fetchAll(),'years'=>$year->fetchAll(),'majors'=>$major->fetchAll()];
    }

    public function listing(string $teacherId, array $filters, int $page=1, int $perPage=10): array
    {
        $page=max(1,$page); $perPage=in_array($perPage,[10,20,50],true)?$perPage:10;
        $params=[]; $where=$this->baseWhere($teacherId,$filters,$params);
        $count=$this->pdo->prepare("SELECT COUNT(DISTINCT SV.MA_SV) ".$this->joins()." WHERE ".$where);
        $count->execute($params); $total=(int)$count->fetchColumn();
        $offset=($page-1)*$perPage;
        $pickWhere = " DK2.MA_GV=:teacher_pick AND DK2.MA_SV=SV.MA_SV ";
        $params['teacher_pick']=$teacherId;
        if (!empty($filters['period'])) { $pickWhere .= " AND DK2.MA_DOT=:period_pick "; $params['period_pick']=$filters['period']; }
        if (!empty($filters['year'])) { $pickWhere .= " AND DT2.MA_NAM_HOC=:year_pick "; $params['year_pick']=$filters['year']; }
        if (!empty($filters['major'])) { $pickWhere .= " AND SV.MA_NGANH=:major_pick "; $params['major_pick']=$filters['major']; }
        if (!empty($filters['status'])) { $pickWhere .= " AND DK2.TRANG_THAI=:status_pick "; $params['status_pick']=$filters['status']; }
        if (isset($filters['q']) && is_string($filters['q']) && trim($filters['q']) !== '') {
            $pickWhere .= " AND (SV.MA_SV LIKE :pq1 OR SV.HO_TEN LIKE :pq2 OR SV.LOP LIKE :pq3 OR SV.EMAIL LIKE :pq4 OR DN2.TEN_DN LIKE :pq5) ";
            for($i=1;$i<=5;$i++) $params['pq'.$i]='%'.trim($filters['q']).'%';
        }
        $sql="SELECT DK.MA_DANG_KY, SV.MA_SV, SV.HO_TEN, SV.LOP, SV.EMAIL, SV.SDT,
                    SV.MA_NGANH, NG.TEN_NGANH, DK.MA_DOT, DK.TRANG_THAI, DK.NGAY_DANG_KY,
                    DT.TEN_DOT, DT.MA_NAM_HOC, NH.TEN_NAM_HOC, DN.TEN_DN, VT.TEN_VI_TRI
              ".$this->joins()." WHERE ".$where."
              AND DK.MA_DANG_KY = (
                SELECT DK2.MA_DANG_KY FROM DANG_KY_THUC_TAP DK2
                INNER JOIN DOT_THUC_TAP DT2 ON DT2.MA_DOT=DK2.MA_DOT
                LEFT JOIN TIN_TUYEN_DUNG TT2 ON TT2.MA_TIN=DK2.MA_TIN
                LEFT JOIN DOANH_NGHIEP DN2 ON DN2.MA_DN=TT2.MA_DN
                WHERE ".$pickWhere."
                ORDER BY CASE DK2.TRANG_THAI WHEN 'DANG_THUC_TAP' THEN 1 WHEN 'DA_TIEP_NHAN' THEN 2 WHEN 'DA_DUYET' THEN 3 WHEN 'HOAN_THANH' THEN 4 ELSE 5 END,
                         DK2.NGAY_DANG_KY DESC, DK2.MA_DANG_KY DESC LIMIT 1
              )
              ORDER BY DK.NGAY_DANG_KY DESC, SV.HO_TEN ASC LIMIT :limit OFFSET :offset";
        $stmt=$this->pdo->prepare($sql);
        foreach($params as $key=>$value) $stmt->bindValue(':'.$key,$value,PDO::PARAM_STR);
        $stmt->bindValue(':limit',$perPage,PDO::PARAM_INT); $stmt->bindValue(':offset',$offset,PDO::PARAM_INT);
        $stmt->execute();
        return ['rows'=>$stmt->fetchAll(),'total'=>$total,'page'=>$page,'per_page'=>$perPage,'pages'=>max(1,(int)ceil($total/$perPage))];
    }

    public function detail(string $teacherId, string $studentId, int $logPage=1, int $reportPage=1): array
    {
        $access=$this->pdo->prepare("SELECT 1 FROM DANG_KY_THUC_TAP WHERE MA_GV=:gv AND MA_SV=:sv LIMIT 1");
        $access->execute(['gv'=>$teacherId,'sv'=>$studentId]);
        if(!$access->fetchColumn()) throw new DomainException('Không tìm thấy sinh viên trong phạm vi được phân công.');

        $student=$this->pdo->prepare("SELECT SV.*, NG.TEN_NGANH FROM SINH_VIEN SV LEFT JOIN NGANH NG ON NG.MA_NGANH=SV.MA_NGANH WHERE SV.MA_SV=:sv LIMIT 1");
        $student->execute(['sv'=>$studentId]); $profile=$student->fetch();
        if(!$profile) throw new DomainException('Không tìm thấy sinh viên.');

        $assign=$this->pdo->prepare("SELECT DK.*, DT.TEN_DOT, DT.HOC_KY, DT.NGAY_BAT_DAU, DT.NGAY_KET_THUC, NH.TEN_NAM_HOC,
                 TT.TIEU_DE, TT.MA_TIN, DN.TEN_DN, DN.DIA_CHI AS DIA_CHI_DN, VT.TEN_VI_TRI,
                 GV.HO_TEN AS TEN_GIANG_VIEN
            FROM DANG_KY_THUC_TAP DK
            INNER JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT
            LEFT JOIN NAM_HOC NH ON NH.MA_NAM_HOC=DT.MA_NAM_HOC
            LEFT JOIN TIN_TUYEN_DUNG TT ON TT.MA_TIN=DK.MA_TIN
            LEFT JOIN DOANH_NGHIEP DN ON DN.MA_DN=TT.MA_DN
            LEFT JOIN VI_TRI_THUC_TAP VT ON VT.MA_VI_TRI=TT.MA_VI_TRI
            LEFT JOIN GIANG_VIEN GV ON GV.MA_GV=DK.MA_GV
            WHERE DK.MA_GV=:gv AND DK.MA_SV=:sv
            ORDER BY DT.NGAY_BAT_DAU DESC, DK.NGAY_DANG_KY DESC");
        $assign->execute(['gv'=>$teacherId,'sv'=>$studentId]); $assignments=$assign->fetchAll();

        $syll=$this->pdo->prepare("SELECT MA_SYLL,MUC_TIEU,HOC_VAN,KY_NANG,KINH_NGHIEM,SO_THICH,FILE_CV,CREATED_AT,UPDATED_AT FROM SO_YEU_LY_LICH WHERE MA_SV=:sv LIMIT 1");
        $syll->execute(['sv'=>$studentId]); $resume=$syll->fetch() ?: [];

        $modernCv=[];
        try {
            $exists=$this->pdo->query("SHOW TABLES LIKE 'CV_SINH_VIEN'")->fetchColumn();
            if($exists) {
                $cv=$this->pdo->prepare("SELECT MA_CV,TEN_FILE_GOC,DUONG_DAN,DUNG_LUONG,LOAI_CV,LA_MAC_DINH,CREATED_AT FROM CV_SINH_VIEN WHERE MA_SV=:sv ORDER BY LA_MAC_DINH DESC, CREATED_AT DESC");
                $cv->execute(['sv'=>$studentId]); $modernCv=$cv->fetchAll();
            }
        } catch(Throwable $e) { error_log('Lecturer CV table lookup: '.$e->getMessage()); }

        $logPage=max(1,$logPage); $logPerPage=10;
        $logCount=$this->pdo->prepare("SELECT COUNT(*) FROM NHAT_KY_THUC_TAP WHERE MA_SV=:sv");
        $logCount->execute(['sv'=>$studentId]); $totalLogs=(int)$logCount->fetchColumn();
        $logs=$this->pdo->prepare("SELECT MA_NK,MA_SV,NGAY,NOI_DUNG,TIEN_DO,TRANG_THAI_DUYET,CREATED_AT,UPDATED_AT FROM NHAT_KY_THUC_TAP WHERE MA_SV=:sv ORDER BY NGAY DESC, CREATED_AT DESC LIMIT :lim OFFSET :off");
        $logs->bindValue(':sv',$studentId,PDO::PARAM_STR);
        $logs->bindValue(':lim',$logPerPage,PDO::PARAM_INT);
        $logs->bindValue(':off',($logPage-1)*$logPerPage,PDO::PARAM_INT);
        $logs->execute(); $logRows=$logs->fetchAll();

        $reportPage=max(1,$reportPage); $reportPerPage=10;
        $reportCount=$this->pdo->prepare("SELECT COUNT(*) FROM BAO_CAO_THUC_TAP BC INNER JOIN DANG_KY_THUC_TAP DK ON DK.MA_DANG_KY=BC.MA_DANG_KY WHERE DK.MA_GV=:gv AND DK.MA_SV=:sv");
        $reportCount->execute(['gv'=>$teacherId,'sv'=>$studentId]); $totalReports=(int)$reportCount->fetchColumn();
        $reports=$this->pdo->prepare("SELECT BC.MA_BC,BC.MA_DANG_KY,BC.TIEU_DE,BC.NOI_DUNG,BC.FILE_DINH_KEM,BC.NGAY_NOP,BC.TRANG_THAI,BC.CREATED_AT,BC.UPDATED_AT,
                 DK.MA_DOT,DT.TEN_DOT,DT.HOC_KY,NH.TEN_NAM_HOC
             FROM BAO_CAO_THUC_TAP BC
             INNER JOIN DANG_KY_THUC_TAP DK ON DK.MA_DANG_KY=BC.MA_DANG_KY
             INNER JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT
             LEFT JOIN NAM_HOC NH ON NH.MA_NAM_HOC=DT.MA_NAM_HOC
             WHERE DK.MA_GV=:gv AND DK.MA_SV=:sv
             ORDER BY BC.NGAY_NOP DESC,BC.CREATED_AT DESC LIMIT :lim OFFSET :off");
        $reports->bindValue(':gv',$teacherId,PDO::PARAM_STR); $reports->bindValue(':sv',$studentId,PDO::PARAM_STR);
        $reports->bindValue(':lim',$reportPerPage,PDO::PARAM_INT); $reports->bindValue(':off',($reportPage-1)*$reportPerPage,PDO::PARAM_INT);
        $reports->execute(); $reportRows=$reports->fetchAll();

        $evaluations=$this->pdo->prepare("SELECT DG.MA_DG,DG.MA_BC,DG.MA_GV,DG.DIEM,DG.NHAN_XET,DG.NGAY_DANH_GIA,DG.TRANG_THAI,DG.CREATED_AT,DG.UPDATED_AT,BC.TIEU_DE,BC.MA_DANG_KY
             FROM DANH_GIA_THUC_TAP DG
             INNER JOIN BAO_CAO_THUC_TAP BC ON BC.MA_BC=DG.MA_BC
             INNER JOIN DANG_KY_THUC_TAP DK ON DK.MA_DANG_KY=BC.MA_DANG_KY
             WHERE DK.MA_GV=:gv AND DK.MA_SV=:sv AND DG.MA_GV=:gv2
             ORDER BY DG.NGAY_DANH_GIA DESC,DG.CREATED_AT DESC");
        $evaluations->execute(['gv'=>$teacherId,'sv'=>$studentId,'gv2'=>$teacherId]); $evaluationRows=$evaluations->fetchAll();

        $counts=[
            'logs'=>$totalLogs,
            'reports'=>$totalReports,
            'evaluations'=>count($evaluationRows),
        ];
        return [
            'student'=>$profile,'assignments'=>$assignments,'resume'=>$resume,'legacy_cv'=>$resume,
            'cvs'=>$modernCv,'logs'=>$logRows,'log_pagination'=>['page'=>$logPage,'per_page'=>$logPerPage,'total'=>$totalLogs,'pages'=>max(1,(int)ceil($totalLogs/$logPerPage))],
            'reports'=>$reportRows,'report_pagination'=>['page'=>$reportPage,'per_page'=>$reportPerPage,'total'=>$totalReports,'pages'=>max(1,(int)ceil($totalReports/$reportPerPage))],
            'evaluations'=>$evaluationRows,'counts'=>$counts,
        ];
    }

    public function studentsForTeacher(string $teacherId): array
    {
        $stmt=$this->pdo->prepare("SELECT DISTINCT SV.MA_SV, SV.HO_TEN FROM SINH_VIEN SV INNER JOIN DANG_KY_THUC_TAP DK ON DK.MA_SV=SV.MA_SV WHERE DK.MA_GV=:gv ORDER BY SV.HO_TEN");
        $stmt->execute(['gv'=>$teacherId]);
        return $stmt->fetchAll();
    }

    public function progress(string $teacherId, string $studentId, string $assignmentId=''): array
    {
        $params=['gv'=>$teacherId,'sv'=>$studentId];
        $sql="SELECT DK.MA_DANG_KY, DK.MA_DOT, DK.TRANG_THAI, DK.NGAY_DANG_KY, DK.NGAY_DUYET, DK.GHI_CHU,
                    DT.TEN_DOT, DT.NGAY_BAT_DAU, DT.NGAY_KET_THUC, DT.HOC_KY,
                    SV.HO_TEN, SV.MA_SV, SV.LOP, SV.MA_NGANH, NG.TEN_NGANH,
                    TT.TIEU_DE, DN.TEN_DN, VT.TEN_VI_TRI
              FROM DANG_KY_THUC_TAP DK
              INNER JOIN SINH_VIEN SV ON SV.MA_SV=DK.MA_SV
              INNER JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT
              LEFT JOIN NGANH NG ON NG.MA_NGANH=SV.MA_NGANH
              LEFT JOIN TIN_TUYEN_DUNG TT ON TT.MA_TIN=DK.MA_TIN
              LEFT JOIN DOANH_NGHIEP DN ON DN.MA_DN=TT.MA_DN
              LEFT JOIN VI_TRI_THUC_TAP VT ON VT.MA_VI_TRI=TT.MA_VI_TRI
              WHERE DK.MA_GV=:gv AND DK.MA_SV=:sv";
        if($assignmentId!=='') { $sql.=" AND DK.MA_DANG_KY=:assignment"; $params['assignment']=$assignmentId; }
        $sql.=" ORDER BY DT.NGAY_BAT_DAU DESC, DK.NGAY_DANG_KY DESC";
        $stmt=$this->pdo->prepare($sql); $stmt->execute($params); $assignments=$stmt->fetchAll();
        if(!$assignments) throw new DomainException('Không tìm thấy hồ sơ thực tập thuộc phạm vi giảng viên.');
        $selected=$assignments[0];
        $logs=$this->pdo->prepare("SELECT MA_NK,NGAY,NOI_DUNG,TIEN_DO,TRANG_THAI_DUYET,CREATED_AT,UPDATED_AT FROM NHAT_KY_THUC_TAP WHERE MA_SV=:sv ORDER BY NGAY ASC,CREATED_AT ASC");
        $logs->execute(['sv'=>$studentId]); $logRows=$logs->fetchAll();
        $reports=$this->pdo->prepare("SELECT BC.MA_BC,BC.TIEU_DE,BC.NGAY_NOP,BC.TRANG_THAI,BC.FILE_DINH_KEM,BC.MA_DANG_KY FROM BAO_CAO_THUC_TAP BC INNER JOIN DANG_KY_THUC_TAP DK ON DK.MA_DANG_KY=BC.MA_DANG_KY WHERE DK.MA_GV=:gv AND DK.MA_SV=:sv AND DK.MA_DANG_KY=:assignment ORDER BY BC.NGAY_NOP ASC");
        $reports->execute(['gv'=>$teacherId,'sv'=>$studentId,'assignment'=>$selected['MA_DANG_KY']]); $reportRows=$reports->fetchAll();
        $evaluations=$this->pdo->prepare("SELECT DG.MA_DG,DG.MA_BC,DG.DIEM,DG.NHAN_XET,DG.NGAY_DANH_GIA,DG.TRANG_THAI,BC.TIEU_DE FROM DANH_GIA_THUC_TAP DG INNER JOIN BAO_CAO_THUC_TAP BC ON BC.MA_BC=DG.MA_BC INNER JOIN DANG_KY_THUC_TAP DK ON DK.MA_DANG_KY=BC.MA_DANG_KY WHERE DK.MA_GV=:gv AND DK.MA_SV=:sv AND DK.MA_DANG_KY=:assignment AND DG.MA_GV=:gv2 ORDER BY DG.NGAY_DANH_GIA ASC");
        $evaluations->execute(['gv'=>$teacherId,'sv'=>$studentId,'assignment'=>$selected['MA_DANG_KY'],'gv2'=>$teacherId]); $evaluationRows=$evaluations->fetchAll();
        $timeline=[];
        if(!empty($selected['NGAY_DANG_KY'])) $timeline[]=['date'=>$selected['NGAY_DANG_KY'],'title'=>'Đăng ký thực tập','description'=>'Sinh viên đã gửi hồ sơ đăng ký thực tập.','source'=>'DANG_KY_THUC_TAP'];
        if(!empty($selected['NGAY_DUYET'])) $timeline[]=['date'=>$selected['NGAY_DUYET'],'title'=>'Duyệt hồ sơ','description'=>'Hồ sơ được cập nhật trạng thái: '.$selected['TRANG_THAI'].'.','source'=>'DANG_KY_THUC_TAP'];
        foreach($logRows as $r) $timeline[]=['date'=>$r['NGAY'],'title'=>'Nhật ký thực tập','description'=>$r['NOI_DUNG'],'source'=>'NHAT_KY_THUC_TAP','status'=>$r['TRANG_THAI_DUYET']];
        foreach($reportRows as $r) $timeline[]=['date'=>$r['NGAY_NOP'],'title'=>'Nộp báo cáo: '.$r['TIEU_DE'],'description'=>'Trạng thái: '.$r['TRANG_THAI'],'source'=>'BAO_CAO_THUC_TAP'];
        foreach($evaluationRows as $r) $timeline[]=['date'=>$r['NGAY_DANH_GIA'],'title'=>'Đánh giá báo cáo: '.$r['TIEU_DE'],'description'=>'Điểm: '.$r['DIEM'].'/10. '.$r['NHAN_XET'],'source'=>'DANH_GIA_THUC_TAP','status'=>$r['TRANG_THAI']];
        usort($timeline,static fn($a,$b)=>strcmp((string)$a['date'],(string)$b['date']));
        $latest=[];
        foreach($logRows as $r) $latest[]=['date'=>($r['UPDATED_AT'] ?? null) ?: ($r['CREATED_AT'] ?? null),'title'=>'Nhật ký thực tập','content'=>$r['NOI_DUNG'],'status'=>$r['TRANG_THAI_DUYET']];
        foreach($reportRows as $r) $latest[]=['date'=>($r['UPDATED_AT'] ?? null) ?: ($r['NGAY_NOP'] ?? null),'title'=>'Báo cáo thực tập','content'=>$r['TIEU_DE'],'status'=>$r['TRANG_THAI']];
        usort($latest,static fn($a,$b)=>strcmp((string)$b['date'],(string)$a['date']));
        return ['selected'=>$selected,'assignments'=>$assignments,'logs'=>$logRows,'reports'=>$reportRows,'evaluations'=>$evaluationRows,'timeline'=>$timeline,'latest'=>array_slice($latest,0,8)];
    }
}
