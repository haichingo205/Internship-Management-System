<?php
declare(strict_types=1);

final class AdminStudentsReportsRepository
{
    public function __construct(private PDO $pdo) {}

    public function periods(): array
    {
        return $this->pdo->query("SELECT DT.MA_DOT,DT.TEN_DOT,DT.HOC_KY,DT.MA_NAM_HOC,NH.TEN_NAM_HOC,DT.NGAY_BAT_DAU FROM DOT_THUC_TAP DT JOIN NAM_HOC NH ON NH.MA_NAM_HOC=DT.MA_NAM_HOC ORDER BY DT.NGAY_BAT_DAU DESC,DT.TEN_DOT")->fetchAll();
    }

    public function years(): array
    {
        return $this->pdo->query("SELECT MA_NAM_HOC,TEN_NAM_HOC FROM NAM_HOC ORDER BY NGAY_BAT_DAU DESC")->fetchAll();
    }

    public function majors(): array
    {
        return $this->pdo->query("SELECT MA_NGANH,TEN_NGANH FROM NGANH ORDER BY TEN_NGANH")->fetchAll();
    }

    private function selectedRegistrationSql(): string
    {
        // Một dòng cho mỗi sinh viên/đợt; ưu tiên trạng thái tiến trình cao nhất,
        // sau đó lấy bản ghi cập nhật gần nhất để không nhân bản sinh viên do nhiều đơn.
        return "SELECT DK.* FROM DANG_KY_THUC_TAP DK WHERE DK.MA_DANG_KY=(
            SELECT D2.MA_DANG_KY FROM DANG_KY_THUC_TAP D2
            WHERE D2.MA_SV=DK.MA_SV AND D2.MA_DOT=DK.MA_DOT
            ORDER BY FIELD(D2.TRANG_THAI,'HOAN_THANH','DANG_THUC_TAP','DA_TIEP_NHAN','DA_PHONG_VAN','DA_DUYET','CHO_DUYET','TU_CHOI'), D2.UPDATED_AT DESC, D2.CREATED_AT DESC, D2.MA_DANG_KY DESC LIMIT 1
        )";
    }

    public function students(array $f, int $page, int $perPage): array
    {
        $base = " FROM (".$this->selectedRegistrationSql().") DK
            JOIN SINH_VIEN SV ON SV.MA_SV=DK.MA_SV
            JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT
            JOIN NAM_HOC NH ON NH.MA_NAM_HOC=DT.MA_NAM_HOC
            LEFT JOIN NGANH NG ON NG.MA_NGANH=SV.MA_NGANH
            LEFT JOIN GIANG_VIEN GV ON GV.MA_GV=DK.MA_GV
            LEFT JOIN TIN_TUYEN_DUNG TT ON TT.MA_TIN=DK.MA_TIN
            LEFT JOIN DOANH_NGHIEP DN ON DN.MA_DN=TT.MA_DN ";
        $w=['1=1']; $p=[];
        if (($f['period']??'')!=='') {$w[]='DK.MA_DOT=:period';$p['period']=$f['period'];}
        if (($f['year']??'')!=='') {$w[]='DT.MA_NAM_HOC=:year';$p['year']=$f['year'];}
        if (($f['major']??'')!=='') {$w[]='SV.MA_NGANH=:major';$p['major']=$f['major'];}
        if (($f['status']??'')!=='') {$w[]='DK.TRANG_THAI=:status';$p['status']=$f['status'];}
        $where=implode(' AND ',$w);
        $c=$this->pdo->prepare('SELECT COUNT(*)'.$base.' WHERE '.$where);$c->execute($p);$total=(int)$c->fetchColumn();
        $sql="SELECT DK.MA_DANG_KY,DK.TRANG_THAI,DK.NGAY_DANG_KY,SV.MA_SV,SV.HO_TEN,SV.LOP,SV.KHOA_HOC,
            NG.TEN_NGANH,DT.MA_DOT,DT.TEN_DOT,DT.HOC_KY,NH.TEN_NAM_HOC,GV.MA_GV,GV.HO_TEN AS TEN_GV,GV.HOC_VI,
            CASE WHEN DK.TRANG_THAI IN ('DA_TIEP_NHAN','DANG_THUC_TAP','HOAN_THANH') THEN DN.TEN_DN ELSE NULL END AS TEN_DN
            ".$base." WHERE ".$where." ORDER BY DT.NGAY_BAT_DAU DESC,SV.HO_TEN,SV.MA_SV LIMIT :lim OFFSET :off";
        $s=$this->pdo->prepare($sql);foreach($p as $k=>$v)$s->bindValue(':'.$k,$v);$s->bindValue(':lim',$perPage,PDO::PARAM_INT);$s->bindValue(':off',($page-1)*$perPage,PDO::PARAM_INT);$s->execute();
        return ['rows'=>$s->fetchAll(),'total'=>$total];
    }

    public function reportStats(): array
    {
        $eligible="DK.TRANG_THAI IN ('DA_TIEP_NHAN','DANG_THUC_TAP','HOAN_THANH')";
        $s=$this->pdo->query("SELECT
            (SELECT COUNT(DISTINCT BC.MA_BC) FROM BAO_CAO_THUC_TAP BC JOIN DANG_KY_THUC_TAP DK ON DK.MA_DANG_KY=BC.MA_DANG_KY WHERE $eligible) AS total_reports,
            (SELECT COUNT(DISTINCT BC.MA_DANG_KY) FROM BAO_CAO_THUC_TAP BC JOIN DANG_KY_THUC_TAP DK ON DK.MA_DANG_KY=BC.MA_DANG_KY WHERE $eligible) AS submitted,
            (SELECT COUNT(*) FROM DANG_KY_THUC_TAP DK WHERE $eligible AND NOT EXISTS(SELECT 1 FROM BAO_CAO_THUC_TAP BC WHERE BC.MA_DANG_KY=DK.MA_DANG_KY)) AS missing,
            (SELECT COUNT(DISTINCT BC.MA_BC) FROM BAO_CAO_THUC_TAP BC JOIN DANG_KY_THUC_TAP DK ON DK.MA_DANG_KY=BC.MA_DANG_KY WHERE $eligible AND EXISTS(SELECT 1 FROM DANH_GIA_THUC_TAP DG WHERE DG.MA_BC=BC.MA_BC AND DG.TRANG_THAI='DA_CONG_BO')) AS evaluated");
        return $s->fetch() ?: ['total_reports'=>0,'submitted'=>0,'missing'=>0,'evaluated'=>0];
    }

    public function reports(array $f, int $page, int $perPage): array
    {
        $where=['1=1'];$p=[];
        if (($f['q']??'')!=='') {$where[]='(BC.MA_BC LIKE :q1 OR SV.MA_SV LIKE :q2 OR SV.HO_TEN LIKE :q3 OR BC.TIEU_DE LIKE :q4)';$v='%'.$f['q'].'%';$p+=['q1'=>$v,'q2'=>$v,'q3'=>$v,'q4'=>$v];}
        if (($f['period']??'')!=='') {$where[]='DK.MA_DOT=:period';$p['period']=$f['period'];}
        if (($f['major']??'')!=='') {$where[]='SV.MA_NGANH=:major';$p['major']=$f['major'];}
        if (($f['from']??'')!=='') {$where[]='DATE(BC.NGAY_NOP)>=:date_from';$p['date_from']=$f['from'];}
        if (($f['to']??'')!=='') {$where[]='DATE(BC.NGAY_NOP)<=:date_to';$p['date_to']=$f['to'];}
        $status=$f['status']??'';
        if ($status==='submitted') $where[]="BC.MA_BC IS NOT NULL";
        if ($status==='evaluated') $where[]="EXISTS(SELECT 1 FROM DANH_GIA_THUC_TAP DGX WHERE DGX.MA_BC=BC.MA_BC AND DGX.TRANG_THAI='DA_CONG_BO')";
        if ($status==='missing') $where[]='BC.MA_BC IS NULL';
        $base=" FROM DANG_KY_THUC_TAP DK JOIN SINH_VIEN SV ON SV.MA_SV=DK.MA_SV JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT
            LEFT JOIN NGANH NG ON NG.MA_NGANH=SV.MA_NGANH LEFT JOIN BAO_CAO_THUC_TAP BC ON BC.MA_DANG_KY=DK.MA_DANG_KY
            WHERE DK.TRANG_THAI IN ('DA_TIEP_NHAN','DANG_THUC_TAP','HOAN_THANH') ";
        $cond=implode(' AND ',$where);
        $c=$this->pdo->prepare('SELECT COUNT(*)'.$base.' AND '.$cond);$c->execute($p);$total=(int)$c->fetchColumn();
        $sql="SELECT BC.MA_BC,BC.TIEU_DE,BC.NGAY_NOP,BC.TRANG_THAI AS TRANG_THAI_BC,DK.MA_DANG_KY,DK.MA_SV,SV.HO_TEN,SV.LOP,NG.TEN_NGANH,DT.MA_DOT,DT.TEN_DOT,
            CASE WHEN BC.MA_BC IS NULL THEN 'CHUA_NOP' WHEN EXISTS(SELECT 1 FROM DANH_GIA_THUC_TAP DG WHERE DG.MA_BC=BC.MA_BC AND DG.TRANG_THAI='DA_CONG_BO') THEN 'DA_DANH_GIA' ELSE BC.TRANG_THAI END AS TRANG_THAI_HIEN_THI
            ".$base." AND ".$cond." ORDER BY COALESCE(BC.NGAY_NOP,'9999-12-31') DESC,SV.HO_TEN LIMIT :lim OFFSET :off";
        $s=$this->pdo->prepare($sql);foreach($p as $k=>$v)$s->bindValue(':'.$k,$v);$s->bindValue(':lim',$perPage,PDO::PARAM_INT);$s->bindValue(':off',($page-1)*$perPage,PDO::PARAM_INT);$s->execute();
        return ['rows'=>$s->fetchAll(),'total'=>$total];
    }

    public function resolveReportFile(array $report): string
    {
        $student = (string)($report['MA_SV'] ?? '');
        $relative = (string)($report['FILE_DINH_KEM'] ?? '');
        if (!preg_match('/^[A-Za-z0-9_-]{1,20}$/', $student) || str_contains($relative, "\0")) return '';
        $prefix = 'storage/reports/'.$student.'/';
        if (!str_starts_with($relative, $prefix)) return '';
        $root = realpath(ROOT_PATH.'/storage/reports');
        $studentRoot = realpath(ROOT_PATH.'/storage/reports/'.$student);
        $file = realpath(ROOT_PATH.'/'.$relative);
        if ($root === false || $studentRoot === false || $file === false) return '';
        if (!str_starts_with($studentRoot, $root.DIRECTORY_SEPARATOR) || !str_starts_with($file, $studentRoot.DIRECTORY_SEPARATOR)) return '';
        if (!is_file($file) || !is_readable($file)) return '';
        return in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), ['pdf','docx'], true) ? $file : '';
    }

    public function reportDetail(string $id): ?array
    {
        $s=$this->pdo->prepare("SELECT BC.*,DK.MA_DANG_KY,DK.MA_SV,DK.MA_DOT,DK.MA_GV,SV.HO_TEN,SV.LOP,SV.EMAIL,NG.TEN_NGANH,DT.TEN_DOT,DT.HOC_KY,NH.TEN_NAM_HOC,GV.HO_TEN AS TEN_GV,
            TT.TIEU_DE AS TIN_TUYEN_DUNG,DN.TEN_DN
            FROM BAO_CAO_THUC_TAP BC JOIN DANG_KY_THUC_TAP DK ON DK.MA_DANG_KY=BC.MA_DANG_KY
            JOIN SINH_VIEN SV ON SV.MA_SV=DK.MA_SV JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT JOIN NAM_HOC NH ON NH.MA_NAM_HOC=DT.MA_NAM_HOC
            LEFT JOIN NGANH NG ON NG.MA_NGANH=SV.MA_NGANH LEFT JOIN GIANG_VIEN GV ON GV.MA_GV=DK.MA_GV
            LEFT JOIN TIN_TUYEN_DUNG TT ON TT.MA_TIN=DK.MA_TIN LEFT JOIN DOANH_NGHIEP DN ON DN.MA_DN=TT.MA_DN WHERE BC.MA_BC=:id LIMIT 1");
        $s->execute(['id'=>$id]);$r=$s->fetch();if(!$r)return null;
        $d=$this->pdo->prepare("SELECT DG.*,GV.HO_TEN AS TEN_GV,GV.HOC_VI FROM DANH_GIA_THUC_TAP DG JOIN GIANG_VIEN GV ON GV.MA_GV=DG.MA_GV WHERE DG.MA_BC=:id ORDER BY DG.NGAY_DANH_GIA DESC,DG.CREATED_AT DESC");$d->execute(['id'=>$id]);$r['evaluations']=$d->fetchAll();
        // NHAT_KY_THUC_TAP only references MA_SV; it has no period or registration foreign key.
        $logs=$this->pdo->prepare("SELECT MA_NK,NGAY,NOI_DUNG,TIEN_DO,TRANG_THAI_DUYET FROM NHAT_KY_THUC_TAP WHERE MA_SV=:student ORDER BY NGAY DESC,CREATED_AT DESC,MA_NK DESC LIMIT 2");
        $logs->execute(['student'=>$r['MA_SV']]);$r['recent_logs']=$logs->fetchAll();
        return $r;
    }
}
