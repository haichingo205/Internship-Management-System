<?php
declare(strict_types=1);

final class EnterpriseApplicationsRepository
{
    public function __construct(private PDO $pdo) {}

    private function hasTable(string $table): bool
    {
        $s=$this->pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=:t');
        $s->execute(['t'=>$table]); return (int)$s->fetchColumn()>0;
    }

    public function filterOptions(string $companyId): array
    {
        $s=$this->pdo->prepare('SELECT MA_TIN,TIEU_DE FROM TIN_TUYEN_DUNG WHERE MA_DN=:dn ORDER BY NGAY_DANG DESC,TIEU_DE');
        $s->execute(['dn'=>$companyId]); $posts=$s->fetchAll();
        $s=$this->pdo->prepare('SELECT DISTINCT VT.MA_VI_TRI,VT.TEN_VI_TRI FROM VI_TRI_THUC_TAP VT JOIN TIN_TUYEN_DUNG TT ON TT.MA_VI_TRI=VT.MA_VI_TRI WHERE TT.MA_DN=:dn ORDER BY VT.TEN_VI_TRI');
        $s->execute(['dn'=>$companyId]);
        return ['posts'=>$posts,'positions'=>$s->fetchAll(),'statuses'=>['CHO_DUYET','DA_DUYET','DA_PHONG_VAN','DA_TIEP_NHAN','TU_CHOI','DANG_THUC_TAP','HOAN_THANH']];
    }

    private function where(string $companyId,array $f,array &$params): string
    {
        $w=['TT.MA_DN=:dn']; $params=['dn'=>$companyId];
        if(($f['q']??'')!==''){$w[]='(SV.MA_SV LIKE :q1 OR SV.HO_TEN LIKE :q2 OR SV.EMAIL LIKE :q3)';$v='%'.$f['q'].'%';$params+=['q1'=>$v,'q2'=>$v,'q3'=>$v];}
        if(($f['post']??'')!==''){$w[]='DK.MA_TIN=:post';$params['post']=$f['post'];}
        if(($f['position']??'')!==''){$w[]='TT.MA_VI_TRI=:position';$params['position']=$f['position'];}
        if(($f['status']??'')!==''){$w[]='DK.TRANG_THAI=:status';$params['status']=$f['status'];}
        if(($f['from']??'')!==''){$w[]='DK.NGAY_DANG_KY>=:date_from';$params['date_from']=$f['from'].' 00:00:00';}
        if(($f['to']??'')!==''){$w[]='DK.NGAY_DANG_KY<=:date_to';$params['date_to']=$f['to'].' 23:59:59';}
        return implode(' AND ',$w);
    }

    public function listing(string $companyId,array $filters,int $page,int $perPage): array
    {
        $params=[];$where=$this->where($companyId,$filters,$params);
        $count=$this->pdo->prepare("SELECT COUNT(*) FROM DANG_KY_THUC_TAP DK JOIN TIN_TUYEN_DUNG TT ON TT.MA_TIN=DK.MA_TIN JOIN SINH_VIEN SV ON SV.MA_SV=DK.MA_SV WHERE $where");$count->execute($params);$total=(int)$count->fetchColumn();
        $pages=max(1,(int)ceil($total/$perPage));$page=min(max(1,$page),$pages);$offset=($page-1)*$perPage;
        $sql="SELECT DK.MA_DANG_KY,DK.MA_SV,SV.HO_TEN,SV.EMAIL,DK.MA_TIN,TT.TIEU_DE,VT.TEN_VI_TRI,TT.MA_VI_TRI,DK.NGAY_DANG_KY,DK.TRANG_THAI
              FROM DANG_KY_THUC_TAP DK JOIN TIN_TUYEN_DUNG TT ON TT.MA_TIN=DK.MA_TIN JOIN SINH_VIEN SV ON SV.MA_SV=DK.MA_SV
              JOIN VI_TRI_THUC_TAP VT ON VT.MA_VI_TRI=TT.MA_VI_TRI WHERE $where ORDER BY DK.NGAY_DANG_KY DESC,DK.MA_DANG_KY DESC LIMIT :lim OFFSET :off";
        $s=$this->pdo->prepare($sql);foreach($params as $k=>$v)$s->bindValue(':'.$k,$v);$s->bindValue(':lim',$perPage,PDO::PARAM_INT);$s->bindValue(':off',$offset,PDO::PARAM_INT);$s->execute();
        return ['rows'=>$s->fetchAll(),'total'=>$total,'page'=>$page,'pages'=>$pages,'per_page'=>$perPage];
    }

    public function stats(string $companyId): array
    {
        $s=$this->pdo->prepare("SELECT COUNT(*) total,SUM(DK.TRANG_THAI='CHO_DUYET') pending,SUM(DK.TRANG_THAI='DA_PHONG_VAN') interviewed,SUM(DK.TRANG_THAI='DA_TIEP_NHAN') accepted FROM DANG_KY_THUC_TAP DK JOIN TIN_TUYEN_DUNG TT ON TT.MA_TIN=DK.MA_TIN WHERE TT.MA_DN=:dn");$s->execute(['dn'=>$companyId]);$r=$s->fetch()?:[];
        return ['total'=>(int)($r['total']??0),'pending'=>(int)($r['pending']??0),'interviewed'=>(int)($r['interviewed']??0),'accepted'=>(int)($r['accepted']??0)];
    }

    public function detail(string $companyId,string $applicationId): ?array
    {
        $s=$this->pdo->prepare("SELECT DK.*,SV.HO_TEN,SV.MA_SV,SV.EMAIL,SV.SDT,SV.NGAY_SINH,SV.GIOI_TINH,SV.LOP,SV.KHOA_HOC,SV.DIA_CHI,SV.MA_NGANH,NG.TEN_NGANH,TT.MA_TIN,TT.TIEU_DE,TT.MO_TA,TT.NGAY_DANG,TT.HAN_NOP,VT.TEN_VI_TRI,DT.TEN_DOT
          FROM DANG_KY_THUC_TAP DK JOIN TIN_TUYEN_DUNG TT ON TT.MA_TIN=DK.MA_TIN JOIN SINH_VIEN SV ON SV.MA_SV=DK.MA_SV
          LEFT JOIN NGANH NG ON NG.MA_NGANH=SV.MA_NGANH LEFT JOIN VI_TRI_THUC_TAP VT ON VT.MA_VI_TRI=TT.MA_VI_TRI LEFT JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT
          WHERE DK.MA_DANG_KY=:id AND TT.MA_DN=:dn LIMIT 1");$s->execute(['id'=>$applicationId,'dn'=>$companyId]);$r=$s->fetch();if(!$r)return null;
        $s=$this->pdo->prepare('SELECT MUC_TIEU,HOC_VAN,KY_NANG,KINH_NGHIEM,SO_THICH,FILE_CV FROM SO_YEU_LY_LICH WHERE MA_SV=:sv LIMIT 1');$s->execute(['sv'=>$r['MA_SV']]);$r['syll']=$s->fetch()?:null;
        $r['cv']=null;
        if($this->hasTable('CV_SINH_VIEN')){
            $s=$this->pdo->prepare('SELECT MA_CV,TEN_FILE_GOC,DUONG_DAN,DUNG_LUONG,LOAI_CV,LA_MAC_DINH FROM CV_SINH_VIEN WHERE MA_SV=:sv ORDER BY LA_MAC_DINH DESC,CREATED_AT DESC LIMIT 1');$s->execute(['sv'=>$r['MA_SV']]);$r['cv']=$s->fetch()?:null;
            if($r['cv'])$r['cv']['source']='CV_SINH_VIEN';
        }
        if(!$r['cv'] && !empty($r['syll']['FILE_CV']))$r['cv']=['TEN_FILE_GOC'=>basename((string)$r['syll']['FILE_CV']),'DUONG_DAN'=>$r['syll']['FILE_CV'],'DUNG_LUONG'=>null,'source'=>'SO_YEU_LY_LICH'];
        $s=$this->pdo->prepare('SELECT MA_LICH,THOI_GIAN,DIA_DIEM,HINH_THUC,TRANG_THAI FROM LICH_PHONG_VAN WHERE MA_DN=:dn AND MA_SV=:sv ORDER BY THOI_GIAN DESC');$s->execute(['dn'=>$companyId,'sv'=>$r['MA_SV']]);$r['interviews']=$s->fetchAll();
        return $r;
    }

    public function updateStatus(string $companyId,string $applicationId,string $newStatus,string $note): bool
    {
        $allowed=['CHO_DUYET'=>[],'DA_DUYET'=>['DA_PHONG_VAN','TU_CHOI'],'DA_PHONG_VAN'=>['DA_TIEP_NHAN','TU_CHOI'],'DA_TIEP_NHAN'=>['DANG_THUC_TAP'],'DANG_THUC_TAP'=>['HOAN_THANH'],'TU_CHOI'=>[],'HOAN_THANH'=>[]];
        $this->pdo->beginTransaction();try{
            $s=$this->pdo->prepare("SELECT DK.TRANG_THAI FROM DANG_KY_THUC_TAP DK JOIN TIN_TUYEN_DUNG TT ON TT.MA_TIN=DK.MA_TIN WHERE DK.MA_DANG_KY=:id AND TT.MA_DN=:dn FOR UPDATE");$s->execute(['id'=>$applicationId,'dn'=>$companyId]);$current=$s->fetchColumn();
            if(!is_string($current)||!in_array($newStatus,$allowed[$current]??[],true)){$this->pdo->rollBack();return false;}
            $s=$this->pdo->prepare('UPDATE DANG_KY_THUC_TAP SET TRANG_THAI=:status,NGAY_DUYET=COALESCE(NGAY_DUYET,NOW()),GHI_CHU=:note WHERE MA_DANG_KY=:id');$s->execute(['status'=>$newStatus,'note'=>$note!==''?$note:null,'id'=>$applicationId]);$this->pdo->commit();return true;
        }catch(Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
    }

    public function nextStatuses(string $current): array
    {
        return ['CHO_DUYET'=>[],'DA_DUYET'=>['DA_PHONG_VAN','TU_CHOI'],'DA_PHONG_VAN'=>['DA_TIEP_NHAN','TU_CHOI'],'DA_TIEP_NHAN'=>['DANG_THUC_TAP'],'DANG_THUC_TAP'=>['HOAN_THANH'],'TU_CHOI'=>[],'HOAN_THANH'=>[]][$current]??[];
    }

    public function createInterview(string $companyId,string $studentId,string $time,string $place,string $mode): void
    {
        if(!in_array($mode,['TRUC_TIEP','TRUC_TUYEN'],true))throw new DomainException('Hình thức phỏng vấn không hợp lệ.');
        $this->pdo->beginTransaction();try{
            $s=$this->pdo->prepare('SELECT COUNT(*) FROM DANG_KY_THUC_TAP DK JOIN TIN_TUYEN_DUNG TT ON TT.MA_TIN=DK.MA_TIN WHERE TT.MA_DN=:dn AND DK.MA_SV=:sv');$s->execute(['dn'=>$companyId,'sv'=>$studentId]);if((int)$s->fetchColumn()<1)throw new DomainException('Sinh viên không có hồ sơ ứng tuyển thuộc doanh nghiệp.');
            $dt=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$time);if(!$dt||$dt->format('Y-m-d\TH:i')!==$time||$dt<=new DateTimeImmutable())throw new DomainException('Thời gian phỏng vấn phải hợp lệ và ở tương lai.');
            $s=$this->pdo->prepare("SELECT COUNT(*) FROM LICH_PHONG_VAN WHERE TRANG_THAI NOT IN ('DA_HUY','HUY') AND THOI_GIAN=:time AND (MA_DN=:dn OR MA_SV=:sv)");$s->execute(['time'=>$dt->format('Y-m-d H:i:s'),'dn'=>$companyId,'sv'=>$studentId]);if((int)$s->fetchColumn()>0)throw new DomainException('Sinh viên hoặc doanh nghiệp đã có lịch phỏng vấn vào thời điểm này.');
            $id='LPV'.strtoupper(bin2hex(random_bytes(8)));$s=$this->pdo->prepare('INSERT INTO LICH_PHONG_VAN (MA_LICH,MA_DN,MA_SV,THOI_GIAN,DIA_DIEM,HINH_THUC,TRANG_THAI) VALUES (:id,:dn,:sv,:time,:place,:mode,:status)');$s->execute(['id'=>$id,'dn'=>$companyId,'sv'=>$studentId,'time'=>$dt->format('Y-m-d H:i:s'),'place'=>$place,'mode'=>$mode,'status'=>'CHO_PHONG_VAN']);
            $noticeId='TB'.strtoupper(bin2hex(random_bytes(8)));
            $n=$this->pdo->prepare("INSERT INTO THONG_BAO (MA_TB,MA_SV,MA_DN,TIEU_DE,NOI_DUNG,NGAY_GUI,LOAI_TB) VALUES (:id,:sv,:dn,:title,:body,:sent,'LICH_PHONG_VAN')");
            $n->execute(['id'=>$noticeId,'sv'=>$studentId,'dn'=>$companyId,'title'=>'Lịch phỏng vấn mới','body'=>'Doanh nghiệp đã tạo lịch phỏng vấn vào '.$dt->format('d/m/Y H:i').'. Địa điểm / liên kết: '.$place,'sent'=>date('Y-m-d')]);
            $this->pdo->commit();
        }catch(Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
    }
}
