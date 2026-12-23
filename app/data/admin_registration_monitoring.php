<?php
declare(strict_types=1);

final class AdminRegistrationMonitoringRepository
{
    public function __construct(private PDO $pdo) {}

    public function period(string $id): ?array
    {
        $s=$this->pdo->prepare("SELECT D.MA_DOT,D.TEN_DOT,D.HOC_KY,D.NGAY_BAT_DAU,D.NGAY_KET_THUC,D.TRANG_THAI,N.TEN_NAM_HOC
            FROM DOT_THUC_TAP D JOIN NAM_HOC N ON N.MA_NAM_HOC=D.MA_NAM_HOC WHERE D.MA_DOT=:id LIMIT 1");
        $s->execute(['id'=>$id]); $r=$s->fetch(PDO::FETCH_ASSOC); return $r ?: null;
    }

    public function periodApplicationsCount(string $id): int
    {
        $s=$this->pdo->prepare("SELECT COUNT(*) FROM DANG_KY_THUC_TAP WHERE MA_DOT=:id");
        $s->execute(['id'=>$id]); return (int)$s->fetchColumn();
    }

    public function periodJobs(string $id): array
    {
        $s=$this->pdo->prepare("SELECT T.MA_TIN,T.TIEU_DE,T.HAN_NOP,T.NGAY_DANG,T.TRANG_THAI,DN.TEN_DN
            FROM TIN_TUYEN_DUNG T JOIN DOANH_NGHIEP DN ON DN.MA_DN=T.MA_DN
            WHERE T.MA_DOT=:id ORDER BY T.HAN_NOP,T.TIEU_DE");
        $s->execute(['id'=>$id]); return $s->fetchAll(PDO::FETCH_ASSOC);
    }

    public function changePeriodRegistration(string $id, string $target): void
    {
        if (!in_array($target,['SAP_MO','DANG_MO'],true)) throw new DomainException('Trạng thái điều khiển không hợp lệ.');
        $this->pdo->beginTransaction();
        try {
            $s=$this->pdo->prepare("SELECT TRANG_THAI,NGAY_BAT_DAU,NGAY_KET_THUC FROM DOT_THUC_TAP WHERE MA_DOT=:id FOR UPDATE");
            $s->execute(['id'=>$id]); $p=$s->fetch(PDO::FETCH_ASSOC);
            if (!$p) throw new DomainException('Không tìm thấy đợt thực tập.');
            if (in_array($p['TRANG_THAI'],['DA_KET_THUC','DANG_DIEN_RA'],true)) throw new DomainException('Đợt đã diễn ra hoặc kết thúc; không thể mở/đóng đăng ký bằng thao tác này.');
            if ($target==='SAP_MO' && $p['TRANG_THAI']!=='DANG_MO') throw new DomainException('Đợt hiện không ở trạng thái mở đăng ký.');
            if ($target==='DANG_MO') {
                if ($p['TRANG_THAI']!=='SAP_MO') throw new DomainException('Chỉ có thể mở lại đợt đang ở trạng thái Sắp mở.');
                if ((string)$p['NGAY_KET_THUC'] < date('Y-m-d')) throw new DomainException('Ngày kết thúc đợt đã qua.');
            }
            $u=$this->pdo->prepare("UPDATE DOT_THUC_TAP SET TRANG_THAI=:status WHERE MA_DOT=:id AND TRANG_THAI=:current");
            $u->execute(['status'=>$target,'id'=>$id,'current'=>$p['TRANG_THAI']]);
            if ($u->rowCount()!==1) throw new DomainException('Trạng thái đợt vừa thay đổi. Vui lòng tải lại trang.');
            $this->pdo->commit();
        } catch(Throwable $e) { if($this->pdo->inTransaction())$this->pdo->rollBack(); throw $e; }
    }

    public function extendJobDeadlines(string $periodId, array $deadlines): int
    {
        $jobs=$this->periodJobs($periodId);
        $allowed=[]; foreach($jobs as $j)$allowed[(string)$j['MA_TIN']]=$j;
        if (!$jobs) throw new DomainException('Đợt này chưa có tin tuyển dụng liên kết.');
        $updates=[];
        foreach($deadlines as $jobId=>$date) {
            if (!is_string($jobId) || !isset($allowed[$jobId]) || !is_string($date) || $date==='') continue;
            $dt=DateTimeImmutable::createFromFormat('!Y-m-d',$date);
            if (!$dt || $dt->format('Y-m-d')!==$date) throw new DomainException('Ngày gia hạn không hợp lệ.');
            if ($date < date('Y-m-d')) throw new DomainException('Hạn mới không được nằm trong quá khứ.');
            if ($date < (string)$allowed[$jobId]['HAN_NOP']) throw new DomainException('Hạn mới phải bằng hoặc sau hạn hiện tại của tin '.$jobId.'.');
            $updates[$jobId]=$date;
        }
        if (!$updates) throw new DomainException('Không có hạn đăng tuyển hợp lệ để cập nhật.');
        $this->pdo->beginTransaction();
        try {
            $u=$this->pdo->prepare("UPDATE TIN_TUYEN_DUNG SET HAN_NOP=:deadline WHERE MA_TIN=:job AND MA_DOT=:period AND HAN_NOP<=:deadline");
            $count=0;
            foreach($updates as $job=>$date) { $u->execute(['deadline'=>$date,'job'=>$job,'period'=>$periodId]); $count += $u->rowCount(); }
            $this->pdo->commit(); return $count;
        } catch(Throwable $e) { if($this->pdo->inTransaction())$this->pdo->rollBack(); throw $e; }
    }

    private function filters(array $f): array
    {
        $w=['1=1']; $p=[];
        if (($f['q']??'')!=='') { $w[]='(DK.MA_DANG_KY LIKE :q1 OR SV.MA_SV LIKE :q2 OR SV.HO_TEN LIKE :q3)'; $v='%'.$f['q'].'%'; $p+=['q1'=>$v,'q2'=>$v,'q3'=>$v]; }
        if (($f['period']??'')!=='') { $w[]='DK.MA_DOT=:period'; $p['period']=$f['period']; }
        if (($f['status']??'')!=='') { $w[]='DK.TRANG_THAI=:status'; $p['status']=$f['status']; }
        if (($f['major']??'')!=='') { $w[]='SV.MA_NGANH=:major'; $p['major']=$f['major']; }
        if (($f['from']??'')!=='') { $w[]='DK.NGAY_DANG_KY>=:date_from'; $p['date_from']=$f['from'].' 00:00:00'; }
        if (($f['to']??'')!=='') { $w[]='DK.NGAY_DANG_KY<=:date_to'; $p['date_to']=$f['to'].' 23:59:59'; }
        return [' WHERE '.implode(' AND ',$w),$p];
    }

    private const BASE = " FROM DANG_KY_THUC_TAP DK
        JOIN SINH_VIEN SV ON SV.MA_SV=DK.MA_SV
        JOIN DOT_THUC_TAP D ON D.MA_DOT=DK.MA_DOT
        JOIN NAM_HOC NH ON NH.MA_NAM_HOC=D.MA_NAM_HOC
        JOIN NGANH NG ON NG.MA_NGANH=SV.MA_NGANH ";

    public function countApplications(array $f): int
    {
        [$where,$p]=$this->filters($f); $s=$this->pdo->prepare("SELECT COUNT(*)".self::BASE.$where); $s->execute($p); return (int)$s->fetchColumn();
    }

    public function applications(array $f,int $page,int $perPage): array
    {
        [$where,$p]=$this->filters($f); $offset=($page-1)*$perPage;
        $s=$this->pdo->prepare("SELECT DK.MA_DANG_KY,DK.MA_SV,SV.HO_TEN,SV.LOP,SV.MA_NGANH,NG.TEN_NGANH,
            DK.MA_DOT,D.TEN_DOT,D.HOC_KY,NH.TEN_NAM_HOC,DK.NGAY_DANG_KY,DK.TRANG_THAI,DK.NGAY_DUYET,
            DK.MA_TIN,TT.TIEU_DE,DN.TEN_DN".self::BASE."
            JOIN TIN_TUYEN_DUNG TT ON TT.MA_TIN=DK.MA_TIN
            JOIN DOANH_NGHIEP DN ON DN.MA_DN=TT.MA_DN".$where."
            ORDER BY DK.NGAY_DANG_KY DESC,DK.MA_DANG_KY DESC LIMIT :lim OFFSET :off");
        foreach($p as $k=>$v)$s->bindValue(':'.$k,$v);
        $s->bindValue(':lim',$perPage,PDO::PARAM_INT);$s->bindValue(':off',$offset,PDO::PARAM_INT);$s->execute();
        return $s->fetchAll(PDO::FETCH_ASSOC);
    }

    public function periods(): array
    {
        return $this->pdo->query("SELECT D.MA_DOT,D.TEN_DOT,D.HOC_KY,N.TEN_NAM_HOC FROM DOT_THUC_TAP D JOIN NAM_HOC N ON N.MA_NAM_HOC=D.MA_NAM_HOC ORDER BY D.NGAY_BAT_DAU DESC")->fetchAll(PDO::FETCH_ASSOC);
    }
    public function majors(): array { return $this->pdo->query("SELECT MA_NGANH,TEN_NGANH FROM NGANH ORDER BY TEN_NGANH")->fetchAll(PDO::FETCH_ASSOC); }
    public function statuses(): array
    {
        return $this->pdo->query("SELECT DISTINCT TRANG_THAI FROM DANG_KY_THUC_TAP ORDER BY TRANG_THAI")->fetchAll(PDO::FETCH_COLUMN);
    }
    public function findApplication(string $id): ?array
    {
        $s=$this->pdo->prepare("SELECT DK.MA_DANG_KY,DK.MA_SV,SV.HO_TEN,SV.LOP,SV.EMAIL,SV.SDT,NG.TEN_NGANH,
            DK.MA_DOT,D.TEN_DOT,D.HOC_KY,NH.TEN_NAM_HOC,DK.NGAY_DANG_KY,DK.TRANG_THAI,DK.NGAY_DUYET,
            DK.MA_TIN,TT.TIEU_DE,DN.TEN_DN,DK.GHI_CHU
            ".self::BASE." JOIN TIN_TUYEN_DUNG TT ON TT.MA_TIN=DK.MA_TIN JOIN DOANH_NGHIEP DN ON DN.MA_DN=TT.MA_DN
            WHERE DK.MA_DANG_KY=:id LIMIT 1");
        $s->execute(['id'=>$id]);$r=$s->fetch(PDO::FETCH_ASSOC);return $r?:null;
    }
    public function decide(string $id,string $target): void
    {
        if(!in_array($target,['DA_DUYET','TU_CHOI'],true))throw new DomainException('Trạng thái xử lý không hợp lệ.');
        $s=$this->pdo->prepare("UPDATE DANG_KY_THUC_TAP SET TRANG_THAI=:target,NGAY_DUYET=CURRENT_TIMESTAMP
            WHERE MA_DANG_KY=:id AND TRANG_THAI='CHO_DUYET'");
        $s->execute(['target'=>$target,'id'=>$id]);
        if($s->rowCount()!==1)throw new DomainException('Đơn không còn ở trạng thái Chờ duyệt hoặc đã được Admin khác xử lý.');
    }


    /** Dashboard tiếp nhận: schema hiện tại chỉ có TRANG_THAI tiến trình trong DANG_KY_THUC_TAP. */
    public function acceptanceSummary(): array
    {
        // Mỗi sinh viên chỉ được phân loại theo đơn gần nhất để tránh đếm trùng giữa các KPI.
        $sql = "SELECT
          COUNT(*) AS total_tracked,
          SUM(CASE WHEN X.TRANG_THAI IN ('DA_TIEP_NHAN','DANG_THUC_TAP','HOAN_THANH') THEN 1 ELSE 0 END) AS accepted,
          SUM(CASE WHEN X.TRANG_THAI='DA_DUYET' THEN 1 ELSE 0 END) AS waiting,
          SUM(CASE WHEN X.TRANG_THAI='TU_CHOI' THEN 1 ELSE 0 END) AS no_place
          FROM (
            SELECT DK.MA_SV,DK.TRANG_THAI
            FROM DANG_KY_THUC_TAP DK
            WHERE NOT EXISTS (
              SELECT 1 FROM DANG_KY_THUC_TAP DK2
              WHERE DK2.MA_SV=DK.MA_SV
                AND (DK2.NGAY_DANG_KY>DK.NGAY_DANG_KY
                  OR (DK2.NGAY_DANG_KY=DK.NGAY_DANG_KY AND DK2.MA_DANG_KY>DK.MA_DANG_KY))
            )
          ) X";
        return $this->pdo->query($sql)->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    public function acceptanceByPeriod(): array
    {
        $sql = "SELECT D.MA_DOT,D.TEN_DOT,D.HOC_KY,NH.TEN_NAM_HOC,
          COUNT(DISTINCT CASE WHEN DK.TRANG_THAI IN ('DA_DUYET','DA_TIEP_NHAN','DANG_THUC_TAP','HOAN_THANH') THEN DK.MA_SV END) AS total
          FROM DOT_THUC_TAP D JOIN NAM_HOC NH ON NH.MA_NAM_HOC=D.MA_NAM_HOC
          LEFT JOIN DANG_KY_THUC_TAP DK ON DK.MA_DOT=D.MA_DOT
          GROUP BY D.MA_DOT,D.TEN_DOT,D.HOC_KY,NH.TEN_NAM_HOC,D.NGAY_BAT_DAU
          ORDER BY D.NGAY_BAT_DAU DESC";
        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function acceptanceRows(int $limit=4): array
    {
        $limit=max(1,min(20,$limit));
        $sql="SELECT DK.MA_DANG_KY,DK.MA_SV,SV.HO_TEN,SV.LOP,D.TEN_DOT,DK.TRANG_THAI,
          DN.TEN_DN,TT.TIEU_DE,DK.NGAY_DUYET
          FROM DANG_KY_THUC_TAP DK
          JOIN SINH_VIEN SV ON SV.MA_SV=DK.MA_SV
          JOIN DOT_THUC_TAP D ON D.MA_DOT=DK.MA_DOT
          LEFT JOIN TIN_TUYEN_DUNG TT ON TT.MA_TIN=DK.MA_TIN
          LEFT JOIN DOANH_NGHIEP DN ON DN.MA_DN=TT.MA_DN
          WHERE DK.TRANG_THAI IN ('DA_DUYET','TU_CHOI','DA_TIEP_NHAN','DANG_THUC_TAP','HOAN_THANH')
          ORDER BY DK.NGAY_DUYET DESC,DK.NGAY_DANG_KY DESC LIMIT {$limit}";
        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function notifyStudent(string $studentCode,string $title,string $content): void
    {
        $check=$this->pdo->prepare("SELECT MA_SV FROM SINH_VIEN WHERE MA_SV=:id LIMIT 1");
        $check->execute(['id'=>$studentCode]);
        if (!$check->fetchColumn()) throw new DomainException('Không tìm thấy sinh viên nhận thông báo.');
        $title=trim($title); $content=trim($content);
        if ($title==='' || (function_exists('mb_strlen') ? mb_strlen($title) : strlen($title))>255 || $content==='' || (function_exists('mb_strlen') ? mb_strlen($content) : strlen($content))>5000)
            throw new DomainException('Tiêu đề hoặc nội dung thông báo không hợp lệ.');
        $id='TB'.strtoupper(bin2hex(random_bytes(8)));
        $stmt=$this->pdo->prepare("INSERT INTO THONG_BAO (MA_TB,MA_SV,TIEU_DE,NOI_DUNG,NGAY_GUI,LOAI_TB)
            VALUES (:id,:student,:title,:content,CURRENT_DATE,'HE_THONG')");
        $stmt->execute(['id'=>$id,'student'=>$studentCode,'title'=>$title,'content'=>$content]);
    }
}
