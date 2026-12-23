<?php
declare(strict_types=1);

final class TeacherReportEvaluationRepository
{
    public function __construct(private PDO $pdo) {}

    private function latestJoin(string $alias='DG'): string
    {
        return " LEFT JOIN DANH_GIA_THUC_TAP {$alias} ON {$alias}.MA_DG = (
            SELECT D2.MA_DG FROM DANH_GIA_THUC_TAP D2
            WHERE D2.MA_BC=BC.MA_BC AND D2.MA_GV=:latest_gv
            ORDER BY D2.NGAY_DANH_GIA DESC,D2.CREATED_AT DESC,D2.MA_DG DESC LIMIT 1
        ) ";
    }

    public function report(string $gv, string $id): array
    {
        $sql="SELECT BC.*,DK.MA_SV,DK.MA_DANG_KY,DK.MA_DOT,SV.HO_TEN,SV.LOP,SV.EMAIL,SV.SDT,
            NG.TEN_NGANH,DT.TEN_DOT,DT.HOC_KY,NH.TEN_NAM_HOC,DN.TEN_DN,VT.TEN_VI_TRI
            FROM BAO_CAO_THUC_TAP BC
            JOIN DANG_KY_THUC_TAP DK ON DK.MA_DANG_KY=BC.MA_DANG_KY
            JOIN SINH_VIEN SV ON SV.MA_SV=DK.MA_SV
            JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT
            LEFT JOIN NAM_HOC NH ON NH.MA_NAM_HOC=DT.MA_NAM_HOC
            LEFT JOIN NGANH NG ON NG.MA_NGANH=SV.MA_NGANH
            LEFT JOIN TIN_TUYEN_DUNG TT ON TT.MA_TIN=DK.MA_TIN
            LEFT JOIN DOANH_NGHIEP DN ON DN.MA_DN=TT.MA_DN
            LEFT JOIN VI_TRI_THUC_TAP VT ON VT.MA_VI_TRI=TT.MA_VI_TRI
            WHERE BC.MA_BC=:id AND DK.MA_GV=:gv LIMIT 1";
        $q=$this->pdo->prepare($sql);$q->execute(['id'=>$id,'gv'=>$gv]);$row=$q->fetch();
        if(!$row) throw new DomainException('Không tìm thấy báo cáo trong phạm vi được phân công.');
        $ev=$this->pdo->prepare("SELECT * FROM DANH_GIA_THUC_TAP WHERE MA_BC=:bc AND MA_GV=:gv ORDER BY NGAY_DANH_GIA DESC,CREATED_AT DESC,MA_DG DESC");
        $ev->execute(['bc'=>$id,'gv'=>$gv]);$evaluations=$ev->fetchAll();
        return ['report'=>$row,'evaluations'=>$evaluations,'evaluation'=>$evaluations[0]??null];
    }

    public function choices(string $gv): array
    {
        $q=$this->pdo->prepare("SELECT BC.MA_BC,BC.TIEU_DE,BC.NGAY_NOP,BC.TRANG_THAI AS TRANG_THAI_BC,
            DK.MA_SV,SV.HO_TEN,DT.TEN_DOT,DG.MA_DG,DG.DIEM,DG.TRANG_THAI AS TRANG_THAI_DG
            FROM BAO_CAO_THUC_TAP BC JOIN DANG_KY_THUC_TAP DK ON DK.MA_DANG_KY=BC.MA_DANG_KY
            JOIN SINH_VIEN SV ON SV.MA_SV=DK.MA_SV JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT
            LEFT JOIN DANH_GIA_THUC_TAP DG ON DG.MA_DG=(SELECT D2.MA_DG FROM DANH_GIA_THUC_TAP D2 WHERE D2.MA_BC=BC.MA_BC AND D2.MA_GV=:gv2 ORDER BY D2.NGAY_DANH_GIA DESC,D2.CREATED_AT DESC,D2.MA_DG DESC LIMIT 1)
            WHERE DK.MA_GV=:gv ORDER BY BC.NGAY_NOP DESC");
        $q->execute(['gv2'=>$gv,'gv'=>$gv]);return $q->fetchAll();
    }

    public function save(string $gv,string $reportId,float $score,string $comment,string $status): string
    {
        if($score<0 || $score>10) throw new InvalidArgumentException('Điểm phải nằm trong khoảng từ 0 đến 10.');
        if(!in_array($status,['NHAP','DA_CONG_BO'],true)) throw new InvalidArgumentException('Trạng thái đánh giá không hợp lệ.');
        if(trim($comment)==='') throw new InvalidArgumentException('Vui lòng nhập nhận xét.');
        $commentLength=function_exists('mb_strlen')?mb_strlen($comment,'UTF-8'):strlen($comment);
        if($commentLength>10000) throw new InvalidArgumentException('Nhận xét quá dài.');
        $this->pdo->beginTransaction();
        try {
            $lock=$this->pdo->prepare("SELECT BC.MA_BC FROM BAO_CAO_THUC_TAP BC JOIN DANG_KY_THUC_TAP DK ON DK.MA_DANG_KY=BC.MA_DANG_KY WHERE BC.MA_BC=:bc AND DK.MA_GV=:gv FOR UPDATE");
            $lock->execute(['bc'=>$reportId,'gv'=>$gv]);
            if(!$lock->fetchColumn()) throw new DomainException('Báo cáo không thuộc phạm vi giảng viên.');
            $find=$this->pdo->prepare("SELECT MA_DG,TRANG_THAI FROM DANH_GIA_THUC_TAP WHERE MA_BC=:bc AND MA_GV=:gv ORDER BY NGAY_DANH_GIA DESC,CREATED_AT DESC,MA_DG DESC LIMIT 1 FOR UPDATE");
            $find->execute(['bc'=>$reportId,'gv'=>$gv]);$old=$find->fetch();
            if($old){
                if (($old['TRANG_THAI'] ?? '') === 'DA_CONG_BO') throw new DomainException('Đánh giá đã công bố không thể chỉnh sửa theo quy trình hiện được xác định.');
                $up=$this->pdo->prepare("UPDATE DANH_GIA_THUC_TAP SET DIEM=:score,NHAN_XET=:comment,NGAY_DANH_GIA=CURDATE(),TRANG_THAI=:status WHERE MA_DG=:id AND MA_GV=:gv");
                $up->execute(['score'=>$score,'comment'=>$comment,'status'=>$status,'id'=>$old['MA_DG'],'gv'=>$gv]);$id=(string)$old['MA_DG'];
            } else {
                $id='DG'.strtoupper(bin2hex(random_bytes(8)));
                $ins=$this->pdo->prepare("INSERT INTO DANH_GIA_THUC_TAP (MA_DG,MA_BC,MA_GV,DIEM,NHAN_XET,NGAY_DANH_GIA,TRANG_THAI) VALUES (:id,:bc,:gv,:score,:comment,CURDATE(),:status)");
                $ins->execute(['id'=>$id,'bc'=>$reportId,'gv'=>$gv,'score'=>$score,'comment'=>$comment,'status'=>$status]);
            }
            $this->pdo->commit();return $id;
        } catch(Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
    }

    public function results(string $gv,array $f,int $page=1): array
    {
        $w=['DK.MA_GV=:gv'];$p=['gv'=>$gv];
        if(($f['period']??'')!==''){$w[]='DK.MA_DOT=:period';$p['period']=$f['period'];}
        if(($f['status']??'')!==''){$w[]='DG.TRANG_THAI=:status';$p['status']=$f['status'];}
        if(($f['q']??'')!==''){$w[]='(SV.MA_SV LIKE :q1 OR SV.HO_TEN LIKE :q2 OR BC.TIEU_DE LIKE :q3)';$v='%'.$f['q'].'%';$p+=['q1'=>$v,'q2'=>$v,'q3'=>$v];}
        $base=" FROM DANH_GIA_THUC_TAP DG JOIN BAO_CAO_THUC_TAP BC ON BC.MA_BC=DG.MA_BC
            JOIN DANG_KY_THUC_TAP DK ON DK.MA_DANG_KY=BC.MA_DANG_KY
            JOIN SINH_VIEN SV ON SV.MA_SV=DK.MA_SV JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT
            WHERE DG.MA_GV=:gv_dg AND ".implode(' AND ',$w)." AND DG.MA_DG=(SELECT D2.MA_DG FROM DANH_GIA_THUC_TAP D2 WHERE D2.MA_BC=DG.MA_BC AND D2.MA_GV=DG.MA_GV ORDER BY D2.NGAY_DANH_GIA DESC,D2.CREATED_AT DESC,D2.MA_DG DESC LIMIT 1)";
        $p['gv_dg']=$gv;
        $c=$this->pdo->prepare('SELECT COUNT(*)'.$base);$c->execute($p);$total=(int)$c->fetchColumn();
        $page=max(1,$page);$per=10;$s=$this->pdo->prepare("SELECT DG.*,BC.TIEU_DE,BC.NGAY_NOP,DK.MA_SV,DK.MA_DANG_KY,SV.HO_TEN,DT.TEN_DOT".$base." ORDER BY DG.NGAY_DANH_GIA DESC,DG.CREATED_AT DESC LIMIT :lim OFFSET :off");
        foreach($p as $k=>$v)$s->bindValue(':'.$k,$v);$s->bindValue(':lim',$per,PDO::PARAM_INT);$s->bindValue(':off',($page-1)*$per,PDO::PARAM_INT);$s->execute();
        $periods=$this->pdo->prepare("SELECT DISTINCT DT.MA_DOT,DT.TEN_DOT FROM DOT_THUC_TAP DT JOIN DANG_KY_THUC_TAP DK ON DK.MA_DOT=DT.MA_DOT WHERE DK.MA_GV=:gv ORDER BY DT.NGAY_BAT_DAU DESC");$periods->execute(['gv'=>$gv]);
        $stats=$this->pdo->prepare("SELECT COUNT(*) total,SUM(DG.TRANG_THAI='DA_CONG_BO') published,SUM(DG.TRANG_THAI='NHAP') drafts FROM DANH_GIA_THUC_TAP DG JOIN BAO_CAO_THUC_TAP BC ON BC.MA_BC=DG.MA_BC JOIN DANG_KY_THUC_TAP DK ON DK.MA_DANG_KY=BC.MA_DANG_KY WHERE DG.MA_GV=:gv AND DG.MA_DG=(SELECT D2.MA_DG FROM DANH_GIA_THUC_TAP D2 WHERE D2.MA_BC=DG.MA_BC AND D2.MA_GV=DG.MA_GV ORDER BY D2.NGAY_DANH_GIA DESC,D2.CREATED_AT DESC,D2.MA_DG DESC LIMIT 1)");
        $stats->execute(['gv'=>$gv]);$counts=$stats->fetch()?:[];
        return ['rows'=>$s->fetchAll(),'periods'=>$periods->fetchAll(),'counts'=>$counts,'total'=>$total,'page'=>$page,'pages'=>max(1,(int)ceil($total/$per))];
    }
}
