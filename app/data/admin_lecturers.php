<?php
declare(strict_types=1);

final class AdminLecturersRepository
{
    public function __construct(private PDO $pdo) {}

    public function list(array $f, int $page, int $perPage): array
    {
        $where = ["1=1"];
        $params = [];
        if ($f['q'] !== '') {
            $where[] = "(GV.MA_GV LIKE :q1 OR GV.HO_TEN LIKE :q2 OR GV.EMAIL LIKE :q3 OR GV.SDT LIKE :q4)";
            foreach (['q1','q2','q3','q4'] as $k) $params[$k] = '%'.$f['q'].'%';
        }
        if ($f['degree'] !== '') { $where[] = "GV.HOC_VI=:degree"; $params['degree']=$f['degree']; }
        if ($f['assignment'] === 'assigned') $where[] = "COALESCE(ASG.student_count,0)>0";
        if ($f['assignment'] === 'unassigned') $where[] = "COALESCE(ASG.student_count,0)=0";
        $from = " FROM GIANG_VIEN GV LEFT JOIN (
            SELECT DK.MA_GV, COUNT(DISTINCT DK.MA_SV) AS student_count
            FROM DANG_KY_THUC_TAP DK WHERE DK.MA_GV IS NOT NULL
            GROUP BY DK.MA_GV
        ) ASG ON ASG.MA_GV=GV.MA_GV ";
        $cond=implode(' AND ',$where);
        $s=$this->pdo->prepare("SELECT COUNT(*) ".$from." WHERE ".$cond); $s->execute($params);
        $total=(int)$s->fetchColumn();
        $offset=($page-1)*$perPage;
        $s=$this->pdo->prepare("SELECT GV.MA_GV,GV.HO_TEN,GV.HOC_VI,GV.EMAIL,GV.SDT,COALESCE(ASG.student_count,0) student_count ".$from." WHERE ".$cond." ORDER BY GV.HO_TEN,GV.MA_GV LIMIT :lim OFFSET :off");
        foreach($params as $k=>$v)$s->bindValue(':'.$k,$v);
        $s->bindValue(':lim',$perPage,PDO::PARAM_INT); $s->bindValue(':off',$offset,PDO::PARAM_INT); $s->execute();
        return ['rows'=>$s->fetchAll(PDO::FETCH_ASSOC),'total'=>$total];
    }

    public function degrees(): array {
        return $this->pdo->query("SELECT DISTINCT HOC_VI FROM GIANG_VIEN WHERE HOC_VI<>'' ORDER BY HOC_VI")->fetchAll(PDO::FETCH_COLUMN);
    }
    public function lecturers(): array {
        return $this->pdo->query("SELECT GV.MA_GV,GV.HO_TEN,GV.HOC_VI,GV.EMAIL,
          COALESCE(ASG.student_count,0) AS student_count
          FROM GIANG_VIEN GV JOIN TAI_KHOAN TK ON TK.MA_TK=GV.MA_TK
          LEFT JOIN (SELECT MA_GV,COUNT(DISTINCT MA_SV) AS student_count FROM DANG_KY_THUC_TAP
            WHERE MA_GV IS NOT NULL AND TRANG_THAI IN ('DA_DUYET','DA_PHONG_VAN','DA_TIEP_NHAN','DANG_THUC_TAP') GROUP BY MA_GV) ASG ON ASG.MA_GV=GV.MA_GV
          WHERE TK.TRANG_THAI='HOAT_DONG' ORDER BY GV.HO_TEN")->fetchAll(PDO::FETCH_ASSOC);
    }
    public function periodExists(string $period): bool {
        $s=$this->pdo->prepare("SELECT 1 FROM DOT_THUC_TAP WHERE MA_DOT=:period");
        $s->execute(['period'=>$period]); return (bool)$s->fetchColumn();
    }
    public function periods(): array {
        return $this->pdo->query("SELECT MA_DOT,TEN_DOT,NGAY_BAT_DAU,NGAY_KET_THUC,TRANG_THAI FROM DOT_THUC_TAP ORDER BY NGAY_BAT_DAU DESC")->fetchAll(PDO::FETCH_ASSOC);
    }
    public function studentsForPeriod(string $period): array {
        $s=$this->pdo->prepare("SELECT DK.MA_DANG_KY,DK.MA_SV,SV.HO_TEN,DK.MA_DOT,DT.TEN_DOT,DK.MA_GV,GV.HO_TEN AS TEN_GV,DK.TRANG_THAI,SV.MA_NGANH
          FROM DANG_KY_THUC_TAP DK JOIN SINH_VIEN SV ON SV.MA_SV=DK.MA_SV
          JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT
          LEFT JOIN GIANG_VIEN GV ON GV.MA_GV=DK.MA_GV
          WHERE DK.MA_DOT=:period AND DK.TRANG_THAI IN ('DA_DUYET','DA_PHONG_VAN','DA_TIEP_NHAN','DANG_THUC_TAP')
          ORDER BY SV.HO_TEN,DK.MA_DANG_KY");
        $s->execute(['period'=>$period]); return $s->fetchAll(PDO::FETCH_ASSOC);
    }
    public function studentsByLecturer(string $id): array {
        $s=$this->pdo->prepare("SELECT DK.MA_DANG_KY,DK.MA_SV,SV.HO_TEN,SV.LOP,DT.TEN_DOT,DK.TRANG_THAI,DK.NGAY_DANG_KY
          FROM DANG_KY_THUC_TAP DK JOIN SINH_VIEN SV ON SV.MA_SV=DK.MA_SV
          JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT
          WHERE DK.MA_GV=:id AND DK.TRANG_THAI IN ('DA_DUYET','DA_PHONG_VAN','DA_TIEP_NHAN','DANG_THUC_TAP') ORDER BY DT.NGAY_BAT_DAU DESC,SV.HO_TEN");
        $s->execute(['id'=>$id]); return $s->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findLecturer(string $id): ?array {
        $s=$this->pdo->prepare("SELECT GV.MA_GV,GV.HO_TEN,GV.HOC_VI,GV.EMAIL,GV.SDT,GV.MA_NGANH,TK.TRANG_THAI AS TRANG_THAI_TK
          FROM GIANG_VIEN GV INNER JOIN TAI_KHOAN TK ON TK.MA_TK=GV.MA_TK WHERE GV.MA_GV=:id LIMIT 1");
        $s->execute(['id'=>$id]); $row=$s->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }
    public function lecturerStudentCount(string $id): int {
        $s=$this->pdo->prepare("SELECT COUNT(DISTINCT DK.MA_SV) FROM DANG_KY_THUC_TAP DK
          WHERE DK.MA_GV=:id AND DK.TRANG_THAI IN ('DA_DUYET','DA_PHONG_VAN','DA_TIEP_NHAN','DANG_THUC_TAP')");
        $s->execute(['id'=>$id]); return (int)$s->fetchColumn();
    }

    public function lecturerExists(string $id): bool {
        $s=$this->pdo->prepare("SELECT 1 FROM GIANG_VIEN WHERE MA_GV=:id");$s->execute(['id'=>$id]);return (bool)$s->fetchColumn();
    }
    public function assignManual(string $lecturer, string $period, array $registrationIds): int {
        $activeCheck=$this->pdo->prepare("SELECT 1 FROM GIANG_VIEN GV JOIN TAI_KHOAN TK ON TK.MA_TK=GV.MA_TK WHERE GV.MA_GV=:id AND TK.TRANG_THAI='HOAT_DONG' AND TK.VAI_TRO='GIANG_VIEN'");
        $activeCheck->execute(['id'=>$lecturer]);
        if(!$activeCheck->fetchColumn()) throw new DomainException('Giảng viên không tồn tại hoặc tài khoản không hoạt động.');
        if(!$this->periodExists($period)) throw new DomainException('Đợt thực tập không tồn tại.');
        if(!$registrationIds) throw new DomainException('Vui lòng chọn ít nhất một sinh viên.');
        $this->pdo->beginTransaction();
        try {
            $updated=0;
            $lock=$this->pdo->prepare("SELECT MA_DANG_KY,MA_GV,TRANG_THAI FROM DANG_KY_THUC_TAP WHERE MA_DANG_KY=:id AND MA_DOT=:period FOR UPDATE");
            $upd=$this->pdo->prepare("UPDATE DANG_KY_THUC_TAP SET MA_GV=:gv WHERE MA_DANG_KY=:id AND MA_DOT=:period AND MA_GV IS NULL AND TRANG_THAI IN ('DA_DUYET','DA_PHONG_VAN','DA_TIEP_NHAN','DANG_THUC_TAP')");
            foreach(array_unique($registrationIds) as $id){
                if(!is_string($id) || !preg_match('/^[A-Za-z0-9_-]{1,20}$/',$id)) throw new DomainException('Mã đăng ký không hợp lệ.');
                $lock->execute(['id'=>$id,'period'=>$period]);$row=$lock->fetch(PDO::FETCH_ASSOC);
                if(!$row) throw new DomainException('Một đăng ký không thuộc đợt thực tập đã chọn.');
                if($row['MA_GV']!==null && $row['MA_GV']!=='') throw new DomainException('Có sinh viên đã được phân công. Hệ thống không tự ghi đè giảng viên hiện tại.');
                $upd->execute(['gv'=>$lecturer,'id'=>$id,'period'=>$period]);
                if($upd->rowCount()!==1) throw new DomainException('Không thể phân công một hoặc nhiều sinh viên do trạng thái đã thay đổi.');
                $updated++;
            }
            $this->pdo->commit(); return $updated;
        } catch(Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
    }
    public function autoAssign(string $period, bool $commit): array {
        if(!$this->periodExists($period)) throw new DomainException('Đợt thực tập không tồn tại.');
        $this->pdo->beginTransaction();
        try {
            $rows=$this->studentsForPeriod($period);
            $unassigned=array_values(array_filter($rows,static fn($r)=>empty($r['MA_GV'])));
            $lecturers=$this->lecturers();
            if(!$lecturers && $unassigned) throw new DomainException('Không có giảng viên để phân công.');
            $loads=[];
            foreach($lecturers as $l){$loads[$l['MA_GV']]=count(array_filter($rows,static fn($r)=>($r['MA_GV']??'')===$l['MA_GV']));}
            $proposal=[];
            foreach($unassigned as $student){
                asort($loads,SORT_NUMERIC);
                $chosen=(string)array_key_first($loads);
                if($chosen==='') break;
                $proposal[]=['MA_DANG_KY'=>$student['MA_DANG_KY'],'MA_SV'=>$student['MA_SV'],'HO_TEN'=>$student['HO_TEN'],'TEN_DOT'=>$student['TEN_DOT'],'MA_GV'=>$chosen,'TEN_GV'=>array_values(array_filter($lecturers,static fn($l)=>$l['MA_GV']===$chosen))[0]['HO_TEN']];
                $loads[$chosen]++;
            }
            if($commit){
                $upd=$this->pdo->prepare("UPDATE DANG_KY_THUC_TAP SET MA_GV=:gv WHERE MA_DANG_KY=:id AND MA_DOT=:period AND MA_GV IS NULL AND TRANG_THAI IN ('DA_DUYET','DA_PHONG_VAN','DA_TIEP_NHAN','DANG_THUC_TAP')");
                foreach($proposal as $p){$upd->execute(['gv'=>$p['MA_GV'],'id'=>$p['MA_DANG_KY'],'period'=>$period]);if($upd->rowCount()!==1)throw new DomainException('Dữ liệu đã thay đổi trong lúc phân công. Toàn bộ thao tác đã được hoàn tác.');}
            }
            $result=['proposal'=>$proposal,'unassigned'=>count($unassigned),'lecturer_count'=>count($lecturers),'assigned_count'=>count($proposal)];
            $this->pdo->commit();return $result;
        } catch(Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
    }
}
