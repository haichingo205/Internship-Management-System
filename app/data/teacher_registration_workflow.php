<?php
declare(strict_types=1);

final class TeacherRegistrationWorkflowRepository
{
    public function __construct(private PDO $pdo) {}

    public function diary(string $teacherId, array $f, int $page=1): array
    {
        $where=['EXISTS (SELECT 1 FROM DANG_KY_THUC_TAP DK WHERE DK.MA_SV=NK.MA_SV AND DK.MA_GV=:gv)'];
        $p=['gv'=>$teacherId];
        foreach (['status'=>'NK.TRANG_THAI_DUYET'] as $k=>$col) if (!empty($f[$k])) {$where[]="$col = :$k";$p[$k]=$f[$k];}
        if (!empty($f['student'])) {$where[]='NK.MA_SV = :student';$p['student']=$f['student'];}
        if (!empty($f['from'])) {$where[]='NK.NGAY >= :date_from';$p['date_from']=$f['from'];}
        if (!empty($f['to'])) {$where[]='NK.NGAY <= :date_to';$p['date_to']=$f['to'];}
        if (!empty($f['q'])) {$where[]='(NK.MA_NK LIKE :q1 OR SV.MA_SV LIKE :q2 OR SV.HO_TEN LIKE :q3)';$p += ['q1'=>'%'.$f['q'].'%','q2'=>'%'.$f['q'].'%','q3'=>'%'.$f['q'].'%'];}
        $base=' FROM NHAT_KY_THUC_TAP NK INNER JOIN SINH_VIEN SV ON SV.MA_SV=NK.MA_SV WHERE '.implode(' AND ',$where);
        $c=$this->pdo->prepare('SELECT COUNT(*)'.$base);$c->execute($p);$total=(int)$c->fetchColumn();
        $page=max(1,$page);$per=10;$s=$this->pdo->prepare('SELECT NK.*,SV.HO_TEN,SV.LOP'.$base.' ORDER BY NK.NGAY DESC,NK.CREATED_AT DESC LIMIT :lim OFFSET :off');
        foreach($p as $k=>$v)$s->bindValue(':'.$k,$v);$s->bindValue(':lim',$per,PDO::PARAM_INT);$s->bindValue(':off',($page-1)*$per,PDO::PARAM_INT);$s->execute();
        $students=$this->pdo->prepare("SELECT DISTINCT SV.MA_SV,SV.HO_TEN FROM SINH_VIEN SV INNER JOIN DANG_KY_THUC_TAP DK ON DK.MA_SV=SV.MA_SV WHERE DK.MA_GV=:gv ORDER BY SV.HO_TEN");$students->execute(['gv'=>$teacherId]);
        return ['rows'=>$s->fetchAll(),'students'=>$students->fetchAll(),'total'=>$total,'page'=>$page,'pages'=>max(1,(int)ceil($total/$per))];
    }

    private function registrationWhere(string $teacherId,array $f,array &$p): string
    {
        $w=["(DK.MA_GV=:gv OR (DK.MA_GV IS NULL AND DK.TRANG_THAI='CHO_DUYET'))"];$p=['gv'=>$teacherId];
        foreach(['period'=>'DK.MA_DOT','status'=>'DK.TRANG_THAI','year'=>'DT.MA_NAM_HOC'] as $k=>$col)if(!empty($f[$k])){$w[]="$col=:$k";$p[$k]=$f[$k];}
        if(!empty($f['q'])){$w[]='(DK.MA_DANG_KY LIKE :q1 OR SV.MA_SV LIKE :q2 OR SV.HO_TEN LIKE :q3)';$p+=['q1'=>'%'.$f['q'].'%','q2'=>'%'.$f['q'].'%','q3'=>'%'.$f['q'].'%'];}
        return implode(' AND ',$w);
    }
    private function registrationJoins(): string {return ' FROM DANG_KY_THUC_TAP DK INNER JOIN SINH_VIEN SV ON SV.MA_SV=DK.MA_SV INNER JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT LEFT JOIN NAM_HOC NH ON NH.MA_NAM_HOC=DT.MA_NAM_HOC LEFT JOIN NGANH NG ON NG.MA_NGANH=SV.MA_NGANH LEFT JOIN TIN_TUYEN_DUNG TT ON TT.MA_TIN=DK.MA_TIN LEFT JOIN VI_TRI_THUC_TAP VT ON VT.MA_VI_TRI=TT.MA_VI_TRI LEFT JOIN DOANH_NGHIEP DN ON DN.MA_DN=TT.MA_DN';}
    public function registrations(string $gv,array $f,int $page=1): array
    {
        $p=[];$w=$this->registrationWhere($gv,$f,$p);$base=$this->registrationJoins().' WHERE '.$w;
        $c=$this->pdo->prepare('SELECT COUNT(*)'.$base);$c->execute($p);$total=(int)$c->fetchColumn();
        $k=$this->pdo->prepare("SELECT DK.TRANG_THAI,COUNT(*) AS SO_LUONG FROM DANG_KY_THUC_TAP DK WHERE (DK.MA_GV=:gv OR (DK.MA_GV IS NULL AND DK.TRANG_THAI='CHO_DUYET')) GROUP BY DK.TRANG_THAI");$k->execute(['gv'=>$gv]);$counts=['CHO_DUYET'=>0,'DA_DUYET'=>0,'TU_CHOI'=>0,'total'=>0];foreach($k->fetchAll() as $r){$counts[$r['TRANG_THAI']]=(int)$r['SO_LUONG'];$counts['total']+=(int)$r['SO_LUONG'];}
        $page=max(1,$page);$per=10;$s=$this->pdo->prepare('SELECT DK.*,SV.HO_TEN,SV.LOP,SV.EMAIL,NG.TEN_NGANH,DT.TEN_DOT,NH.TEN_NAM_HOC,TT.TIEU_DE,VT.TEN_VI_TRI,DN.TEN_DN'.$base.' ORDER BY DK.NGAY_DANG_KY DESC LIMIT :lim OFFSET :off');foreach($p as $a=>$v)$s->bindValue(':'.$a,$v);$s->bindValue(':lim',$per,PDO::PARAM_INT);$s->bindValue(':off',($page-1)*$per,PDO::PARAM_INT);$s->execute();
        $opts=$this->pdo->prepare("SELECT DISTINCT DT.MA_DOT,DT.TEN_DOT FROM DOT_THUC_TAP DT INNER JOIN DANG_KY_THUC_TAP DK ON DK.MA_DOT=DT.MA_DOT WHERE (DK.MA_GV=:gv OR (DK.MA_GV IS NULL AND DK.TRANG_THAI='CHO_DUYET')) ORDER BY DT.NGAY_BAT_DAU DESC");$opts->execute(['gv'=>$gv]);
        return ['rows'=>$s->fetchAll(),'counts'=>$counts,'periods'=>$opts->fetchAll(),'total'=>$total,'page'=>$page,'pages'=>max(1,(int)ceil($total/$per))];
    }
    public function registrationDetail(string $gv,string $id): array
    {
        $s=$this->pdo->prepare("SELECT DK.*,SV.HO_TEN,SV.LOP,SV.EMAIL,SV.SDT,SV.MA_NGANH,NG.TEN_NGANH,DT.TEN_DOT,DT.MA_NAM_HOC,NH.TEN_NAM_HOC,TT.TIEU_DE,TT.MO_TA,TT.MA_DN AS TIN_MA_DN,DN.TEN_DN AS TIN_TEN_DN,VT.TEN_VI_TRI,VT.MO_TA_CONG_VIEC FROM DANG_KY_THUC_TAP DK INNER JOIN SINH_VIEN SV ON SV.MA_SV=DK.MA_SV LEFT JOIN NGANH NG ON NG.MA_NGANH=SV.MA_NGANH INNER JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT LEFT JOIN NAM_HOC NH ON NH.MA_NAM_HOC=DT.MA_NAM_HOC LEFT JOIN TIN_TUYEN_DUNG TT ON TT.MA_TIN=DK.MA_TIN LEFT JOIN DOANH_NGHIEP DN ON DN.MA_DN=TT.MA_DN LEFT JOIN VI_TRI_THUC_TAP VT ON VT.MA_VI_TRI=TT.MA_VI_TRI WHERE DK.MA_DANG_KY=:id AND (DK.MA_GV=:gv OR (DK.MA_GV IS NULL AND DK.TRANG_THAI='CHO_DUYET')) LIMIT 1");$s->execute(['id'=>$id,'gv'=>$gv]);$r=$s->fetch();if(!$r)throw new DomainException('Không tìm thấy đăng ký trong phạm vi giảng viên được phân công.');return $r;
    }
    public function decide(string $gv,string $id,string $decision,string $note): void
    {
        if(!in_array($decision,['DA_DUYET','TU_CHOI'],true))throw new InvalidArgumentException('Thao tác xét duyệt không hợp lệ.');
        $s=$this->pdo->prepare("UPDATE DANG_KY_THUC_TAP SET TRANG_THAI=:status,NGAY_DUYET=NOW(),GHI_CHU=:note,MA_GV=COALESCE(MA_GV,:gv_set) WHERE MA_DANG_KY=:id AND (MA_GV=:gv OR (MA_GV IS NULL AND TRANG_THAI='CHO_DUYET')) AND TRANG_THAI='CHO_DUYET'");
        $s->execute(['status'=>$decision,'note'=>trim($note)===''?null:trim($note),'gv_set'=>$gv,'id'=>$id,'gv'=>$gv]);if($s->rowCount()!==1)throw new DomainException('Hồ sơ không còn ở trạng thái Chờ duyệt hoặc không thuộc phạm vi của bạn.');
    }
}
