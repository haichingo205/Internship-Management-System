<?php
declare(strict_types=1);

final class EnterpriseInterviewsRepository
{
    private const STATUSES = ['CHO_PHONG_VAN','DA_PHONG_VAN','DAT','KHONG_DAT','HUY'];
    private const MODES = ['TRUC_TIEP','TRUC_TUYEN'];

    public function __construct(private PDO $pdo) {}

    public function statuses(): array { return self::STATUSES; }
    public function modes(): array { return self::MODES; }

    public function stats(string $companyId): array
    {
        $s=$this->pdo->prepare("SELECT COUNT(*) total,
            SUM(CASE WHEN THOI_GIAN>=NOW() AND TRANG_THAI='CHO_PHONG_VAN' THEN 1 ELSE 0 END) upcoming,
            SUM(CASE WHEN THOI_GIAN<NOW() OR TRANG_THAI IN ('DA_PHONG_VAN','DAT','KHONG_DAT') THEN 1 ELSE 0 END) past,
            SUM(CASE WHEN TRANG_THAI='DAT' THEN 1 ELSE 0 END) passed
            FROM LICH_PHONG_VAN WHERE MA_DN=:dn");
        $s->execute(['dn'=>$companyId]); $r=$s->fetch(PDO::FETCH_ASSOC) ?: [];
        return array_map('intval',$r ?: ['total'=>0,'upcoming'=>0,'past'=>0,'passed'=>0]);
    }

    public function list(string $companyId,array $filters,int $page=1,int $perPage=10): array
    {
        $where=['LPV.MA_DN=:dn']; $params=['dn'=>$companyId];
        if(($filters['q']??'')!==''){$where[]='(SV.HO_TEN LIKE :q1 OR SV.MA_SV LIKE :q2)';$v='%'.$filters['q'].'%';$params['q1']=$v;$params['q2']=$v;}
        if(($filters['from']??'')!==''){$where[]='LPV.THOI_GIAN>=:from_date';$params['from_date']=$filters['from'].' 00:00:00';}
        if(($filters['to']??'')!==''){$where[]='LPV.THOI_GIAN<=:to_date';$params['to_date']=$filters['to'].' 23:59:59';}
        if(($filters['status']??'')!==''){$where[]='LPV.TRANG_THAI=:status';$params['status']=$filters['status'];}
        if(($filters['mode']??'')!==''){$where[]='LPV.HINH_THUC=:mode';$params['mode']=$filters['mode'];}
        $clause=implode(' AND ',$where);
        $s=$this->pdo->prepare("SELECT COUNT(*) FROM LICH_PHONG_VAN LPV JOIN SINH_VIEN SV ON SV.MA_SV=LPV.MA_SV WHERE $clause");$s->execute($params);$total=(int)$s->fetchColumn();
        $perPage=in_array($perPage,[10,20,50],true)?$perPage:10;$pages=max(1,(int)ceil($total/$perPage));$page=max(1,min($page,$pages));$offset=($page-1)*$perPage;
        $sql="SELECT LPV.MA_LICH,LPV.MA_SV,SV.HO_TEN,SV.EMAIL,SV.SDT,LPV.THOI_GIAN,LPV.DIA_DIEM,LPV.HINH_THUC,LPV.TRANG_THAI
              FROM LICH_PHONG_VAN LPV JOIN SINH_VIEN SV ON SV.MA_SV=LPV.MA_SV
              WHERE $clause ORDER BY LPV.THOI_GIAN DESC,LPV.MA_LICH DESC LIMIT :lim OFFSET :off";
        $s=$this->pdo->prepare($sql);foreach($params as $k=>$v)$s->bindValue(':'.$k,$v);$s->bindValue(':lim',$perPage,PDO::PARAM_INT);$s->bindValue(':off',$offset,PDO::PARAM_INT);$s->execute();
        return ['rows'=>$s->fetchAll(PDO::FETCH_ASSOC),'total'=>$total,'page'=>$page,'per_page'=>$perPage,'pages'=>$pages];
    }

    public function month(string $companyId,int $year,int $month): array
    {
        if($year<2000||$year>2100||$month<1||$month>12)throw new InvalidArgumentException('Tháng không hợp lệ.');
        $start=sprintf('%04d-%02d-01 00:00:00',$year,$month);$end=(new DateTimeImmutable($start))->modify('+1 month')->format('Y-m-d H:i:s');
        $s=$this->pdo->prepare("SELECT LPV.MA_LICH,LPV.MA_SV,SV.HO_TEN,LPV.THOI_GIAN,LPV.DIA_DIEM,LPV.HINH_THUC,LPV.TRANG_THAI FROM LICH_PHONG_VAN LPV JOIN SINH_VIEN SV ON SV.MA_SV=LPV.MA_SV WHERE LPV.MA_DN=:dn AND LPV.THOI_GIAN>=:start AND LPV.THOI_GIAN<:end ORDER BY LPV.THOI_GIAN");
        $s->execute(['dn'=>$companyId,'start'=>$start,'end'=>$end]);return $s->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(string $companyId,string $id): ?array
    {
        $s=$this->pdo->prepare("SELECT LPV.*,SV.HO_TEN,SV.EMAIL,SV.SDT,SV.LOP,SV.KHOA_HOC,SV.MA_NGANH,NG.TEN_NGANH FROM LICH_PHONG_VAN LPV JOIN SINH_VIEN SV ON SV.MA_SV=LPV.MA_SV LEFT JOIN NGANH NG ON NG.MA_NGANH=SV.MA_NGANH WHERE LPV.MA_DN=:dn AND LPV.MA_LICH=:id LIMIT 1");
        $s->execute(['dn'=>$companyId,'id'=>$id]);$r=$s->fetch(PDO::FETCH_ASSOC);return is_array($r)?$r:null;
    }

    public function eligibleStudents(string $companyId): array
    {
        $s=$this->pdo->prepare("SELECT SV.MA_SV,SV.HO_TEN,SV.EMAIL,GROUP_CONCAT(DISTINCT CONCAT(VT.TEN_VI_TRI,' — ',TT.TIEU_DE) SEPARATOR '; ') AS TEN_VI_TRI FROM DANG_KY_THUC_TAP DK JOIN TIN_TUYEN_DUNG TT ON TT.MA_TIN=DK.MA_TIN JOIN SINH_VIEN SV ON SV.MA_SV=DK.MA_SV LEFT JOIN VI_TRI_THUC_TAP VT ON VT.MA_VI_TRI=TT.MA_VI_TRI WHERE TT.MA_DN=:dn GROUP BY SV.MA_SV,SV.HO_TEN,SV.EMAIL ORDER BY SV.HO_TEN");
        $s->execute(['dn'=>$companyId]);return $s->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create(string $companyId,string $studentId,string $time,string $place,string $mode): string
    {
        if(!in_array($mode,self::MODES,true))throw new DomainException('Hình thức phỏng vấn không hợp lệ.');
        if($place===''||mb_strlen($place,'UTF-8')>255)throw new DomainException('Địa điểm hoặc đường dẫn phỏng vấn là bắt buộc, tối đa 255 ký tự.');
        $dt=DateTimeImmutable::createFromFormat('!Y-m-d\\TH:i',$time);
        if(!$dt||$dt->format('Y-m-d\\TH:i')!==$time||$dt<=new DateTimeImmutable())throw new DomainException('Thời gian phỏng vấn phải hợp lệ và ở tương lai.');
        $this->pdo->beginTransaction();try{
            $s=$this->pdo->prepare('SELECT COUNT(*) FROM DANG_KY_THUC_TAP DK JOIN TIN_TUYEN_DUNG TT ON TT.MA_TIN=DK.MA_TIN WHERE TT.MA_DN=:dn AND DK.MA_SV=:sv');$s->execute(['dn'=>$companyId,'sv'=>$studentId]);if((int)$s->fetchColumn()<1)throw new DomainException('Sinh viên chưa ứng tuyển vào tin tuyển dụng của doanh nghiệp này.');
            $s=$this->pdo->prepare("SELECT COUNT(*) FROM LICH_PHONG_VAN WHERE THOI_GIAN=:time AND (MA_DN=:dn OR MA_SV=:sv) AND TRANG_THAI NOT IN ('HUY')");$s->execute(['time'=>$dt->format('Y-m-d H:i:s'),'dn'=>$companyId,'sv'=>$studentId]);if((int)$s->fetchColumn()>0)throw new DomainException('Doanh nghiệp hoặc sinh viên đã có lịch tại thời điểm này.');
            $id='LPV'.strtoupper(bin2hex(random_bytes(8)));
            $s=$this->pdo->prepare("INSERT INTO LICH_PHONG_VAN (MA_LICH,MA_DN,MA_SV,THOI_GIAN,DIA_DIEM,HINH_THUC,TRANG_THAI) VALUES (:id,:dn,:sv,:time,:place,:mode,'CHO_PHONG_VAN')");$s->execute(['id'=>$id,'dn'=>$companyId,'sv'=>$studentId,'time'=>$dt->format('Y-m-d H:i:s'),'place'=>$place,'mode'=>$mode]);
            // THONG_BAO has known recipient and content columns; send a student notice in the same transaction.
            $noticeId='TB'.strtoupper(bin2hex(random_bytes(8)));
            $n=$this->pdo->prepare("INSERT INTO THONG_BAO (MA_TB,MA_SV,MA_DN,TIEU_DE,NOI_DUNG,NGAY_GUI,LOAI_TB) VALUES (:id,:sv,:dn,:title,:body,:sent,'LICH_PHONG_VAN')");
            $n->execute(['id'=>$noticeId,'sv'=>$studentId,'dn'=>$companyId,'title'=>'Lịch phỏng vấn mới','body'=>'Doanh nghiệp đã tạo lịch phỏng vấn vào '.$dt->format('d/m/Y H:i').'. Địa điểm / liên kết: '.$place,'sent'=>date('Y-m-d')]);
            $this->pdo->commit();return $id;
        }catch(Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
    }

    public function update(string $companyId,string $id,string $time,string $place,string $mode,string $status): void
    {
        if(!in_array($mode,self::MODES,true)||!in_array($status,self::STATUSES,true))throw new DomainException('Hình thức hoặc trạng thái không hợp lệ.');
        if($place===''||mb_strlen($place,'UTF-8')>255)throw new DomainException('Địa điểm hoặc đường dẫn là bắt buộc, tối đa 255 ký tự.');
        $dt=DateTimeImmutable::createFromFormat('!Y-m-d\\TH:i',$time);if(!$dt||$dt->format('Y-m-d\\TH:i')!==$time)throw new DomainException('Thời gian không hợp lệ.');
        $collision=$this->pdo->prepare("SELECT COUNT(*) FROM LICH_PHONG_VAN WHERE THOI_GIAN=:time AND MA_LICH<>:id AND (MA_DN=:dn OR MA_SV=(SELECT MA_SV FROM LICH_PHONG_VAN WHERE MA_LICH=:id2 AND MA_DN=:dn2)) AND TRANG_THAI<>'HUY'");$collision->execute(['time'=>$dt->format('Y-m-d H:i:s'),'id'=>$id,'dn'=>$companyId,'id2'=>$id,'dn2'=>$companyId]);if((int)$collision->fetchColumn()>0)throw new DomainException('Doanh nghiệp hoặc sinh viên đã có lịch khác tại thời điểm này.');
        $s=$this->pdo->prepare('UPDATE LICH_PHONG_VAN SET THOI_GIAN=:time,DIA_DIEM=:place,HINH_THUC=:mode,TRANG_THAI=:status WHERE MA_LICH=:id AND MA_DN=:dn');
        $s->execute(['time'=>$dt->format('Y-m-d H:i:s'),'place'=>$place,'mode'=>$mode,'status'=>$status,'id'=>$id,'dn'=>$companyId]);if($s->rowCount()===0&&!$this->find($companyId,$id))throw new DomainException('Lịch không tồn tại hoặc không thuộc doanh nghiệp.');
    }
}
