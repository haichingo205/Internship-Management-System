<?php
declare(strict_types=1);

final class TeacherInternshipModulesRepository
{
    public function __construct(private PDO $pdo) {}

    public function confirmations(string $gv, array $f, int $page=1): array
    {
        $w=['DK.MA_GV=:gv']; $p=['gv'=>$gv];
        if(($f['q']??'')!==''){ $w[]='(DK.MA_DANG_KY LIKE :q1 OR SV.MA_SV LIKE :q2 OR SV.HO_TEN LIKE :q3)'; $v='%'.$f['q'].'%'; $p+=['q1'=>$v,'q2'=>$v,'q3'=>$v];}
        if(($f['period']??'')!==''){$w[]='DK.MA_DOT=:period';$p['period']=$f['period'];}
        if(($f['status']??'')!==''){$w[]='DK.TRANG_THAI=:status';$p['status']=$f['status'];}
        $base=' FROM DANG_KY_THUC_TAP DK JOIN SINH_VIEN SV ON SV.MA_SV=DK.MA_SV JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT LEFT JOIN TIN_TUYEN_DUNG TT ON TT.MA_TIN=DK.MA_TIN LEFT JOIN DOANH_NGHIEP DN ON DN.MA_DN=TT.MA_DN LEFT JOIN VI_TRI_THUC_TAP VT ON VT.MA_VI_TRI=TT.MA_VI_TRI LEFT JOIN NGANH NG ON NG.MA_NGANH=SV.MA_NGANH WHERE '.implode(' AND ',$w);
        $c=$this->pdo->prepare('SELECT COUNT(*)'.$base);$c->execute($p);$total=(int)$c->fetchColumn();
        $page=max(1,$page);$per=10;$s=$this->pdo->prepare('SELECT DK.MA_DANG_KY,DK.MA_SV,DK.MA_TIN,DK.MA_DOT,DK.TRANG_THAI,DK.NGAY_DANG_KY,DK.NGAY_DUYET,DK.GHI_CHU,SV.HO_TEN,SV.LOP,SV.EMAIL,SV.SDT,NG.TEN_NGANH,DT.TEN_DOT,DT.HOC_KY,DT.NGAY_BAT_DAU,DT.NGAY_KET_THUC,DN.MA_DN,DN.TEN_DN,VT.TEN_VI_TRI'.$base.' ORDER BY DK.NGAY_DANG_KY DESC LIMIT :lim OFFSET :off');
        foreach($p as $k=>$v)$s->bindValue(':'.$k,$v);$s->bindValue(':lim',$per,PDO::PARAM_INT);$s->bindValue(':off',($page-1)*$per,PDO::PARAM_INT);$s->execute();
        $opts=$this->pdo->prepare('SELECT DISTINCT DT.MA_DOT,DT.TEN_DOT FROM DOT_THUC_TAP DT JOIN DANG_KY_THUC_TAP DK ON DK.MA_DOT=DT.MA_DOT WHERE DK.MA_GV=:gv ORDER BY DT.NGAY_BAT_DAU DESC');$opts->execute(['gv'=>$gv]);
        $k=$this->pdo->prepare("SELECT COUNT(*) total, SUM(DK.TRANG_THAI='DA_TIEP_NHAN') accepted FROM DANG_KY_THUC_TAP DK WHERE DK.MA_GV=:gv");$k->execute(['gv'=>$gv]);$counts=$k->fetch()?:['total'=>0,'accepted'=>0];
        return ['rows'=>$s->fetchAll(),'periods'=>$opts->fetchAll(),'counts'=>$counts,'total'=>$total,'page'=>$page,'pages'=>max(1,(int)ceil($total/$per))];
    }

    public function company(string $gv,string $companyId): array
    {
        $q=$this->pdo->prepare('SELECT DN.* FROM DOANH_NGHIEP DN WHERE DN.MA_DN=:dn AND EXISTS (SELECT 1 FROM DANG_KY_THUC_TAP DK JOIN TIN_TUYEN_DUNG TT ON TT.MA_TIN=DK.MA_TIN WHERE TT.MA_DN=DN.MA_DN AND DK.MA_GV=:gv) LIMIT 1');
        $q->execute(['dn'=>$companyId,'gv'=>$gv]);$company=$q->fetch();
        if(!$company)throw new DomainException('Không tìm thấy doanh nghiệp trong phạm vi hồ sơ được phân công.');
        $s=$this->pdo->prepare('SELECT DK.MA_DANG_KY,DK.MA_SV,DK.TRANG_THAI,DK.NGAY_DANG_KY,SV.HO_TEN,SV.LOP,VT.TEN_VI_TRI,DT.TEN_DOT,DT.MA_DOT FROM DANG_KY_THUC_TAP DK JOIN SINH_VIEN SV ON SV.MA_SV=DK.MA_SV JOIN TIN_TUYEN_DUNG TT ON TT.MA_TIN=DK.MA_TIN LEFT JOIN VI_TRI_THUC_TAP VT ON VT.MA_VI_TRI=TT.MA_VI_TRI JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT WHERE DK.MA_GV=:gv AND TT.MA_DN=:dn ORDER BY DK.NGAY_DANG_KY DESC');
        $s->execute(['gv'=>$gv,'dn'=>$companyId]);return ['company'=>$company,'students'=>$s->fetchAll()];
    }

    public function reports(string $gv,array $f,int $page=1): array
    {
        $w=['DK.MA_GV=:gv'];$p=['gv'=>$gv];
        foreach(['period'=>'DK.MA_DOT','report_status'=>'BC.TRANG_THAI'] as $k=>$col)if(($f[$k]??'')!==''){$w[]="$col=:$k";$p[$k]=$f[$k];}
        if(($f['evaluation']??'')==='pending')$w[]='DG.MA_DG IS NULL';
        if(($f['evaluation']??'')==='done')$w[]='DG.MA_DG IS NOT NULL';
        if(($f['q']??'')!==''){$w[]='(DK.MA_SV LIKE :q1 OR SV.HO_TEN LIKE :q2 OR BC.TIEU_DE LIKE :q3)';$v='%'.$f['q'].'%';$p+=['q1'=>$v,'q2'=>$v,'q3'=>$v];}
        $eval=' LEFT JOIN DANH_GIA_THUC_TAP DG ON DG.MA_DG=(SELECT D2.MA_DG FROM DANH_GIA_THUC_TAP D2 WHERE D2.MA_BC=BC.MA_BC AND D2.MA_GV=:eval_gv ORDER BY D2.NGAY_DANH_GIA DESC,D2.CREATED_AT DESC,D2.MA_DG DESC LIMIT 1)';
        $base=' FROM BAO_CAO_THUC_TAP BC JOIN DANG_KY_THUC_TAP DK ON DK.MA_DANG_KY=BC.MA_DANG_KY JOIN SINH_VIEN SV ON SV.MA_SV=DK.MA_SV JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT '.$eval.' WHERE '.implode(' AND ',$w);
        $p['eval_gv']=$gv;
        $c=$this->pdo->prepare('SELECT COUNT(*)'.$base);$c->execute($p);$total=(int)$c->fetchColumn();
        $page=max(1,$page);$per=10;$s=$this->pdo->prepare('SELECT BC.*,DK.MA_SV,DK.MA_DANG_KY,SV.HO_TEN,SV.LOP,DT.TEN_DOT,DG.MA_DG,DG.DIEM,DG.NHAN_XET,DG.NGAY_DANH_GIA,DG.TRANG_THAI AS TRANG_THAI_DANH_GIA'.$base.' ORDER BY BC.NGAY_NOP DESC LIMIT :lim OFFSET :off');
        foreach($p as $k=>$v)$s->bindValue(':'.$k,$v);$s->bindValue(':lim',$per,PDO::PARAM_INT);$s->bindValue(':off',($page-1)*$per,PDO::PARAM_INT);$s->execute();$rows=$s->fetchAll();
        $periods=$this->pdo->prepare('SELECT DISTINCT DT.MA_DOT,DT.TEN_DOT FROM DOT_THUC_TAP DT JOIN DANG_KY_THUC_TAP DK ON DK.MA_DOT=DT.MA_DOT WHERE DK.MA_GV=:gv ORDER BY DT.NGAY_BAT_DAU DESC');$periods->execute(['gv'=>$gv]);
        $stats=$this->pdo->prepare('SELECT COUNT(DISTINCT BC.MA_BC) total,COUNT(DISTINCT CASE WHEN DG.MA_BC IS NULL THEN BC.MA_BC END) pending,COUNT(DISTINCT CASE WHEN DG.MA_BC IS NOT NULL THEN BC.MA_BC END) evaluated FROM BAO_CAO_THUC_TAP BC JOIN DANG_KY_THUC_TAP DK ON DK.MA_DANG_KY=BC.MA_DANG_KY LEFT JOIN (SELECT DISTINCT MA_BC FROM DANH_GIA_THUC_TAP WHERE MA_GV=:gv2) DG ON DG.MA_BC=BC.MA_BC WHERE DK.MA_GV=:gv');$stats->execute(['gv2'=>$gv,'gv'=>$gv]);$counts=$stats->fetch()?:[];
        $missing=$this->pdo->prepare('SELECT COUNT(DISTINCT DK.MA_DANG_KY) FROM DANG_KY_THUC_TAP DK WHERE DK.MA_GV=:gv AND DK.TRANG_THAI IN ("DA_TIEP_NHAN","DANG_THUC_TAP","HOAN_THANH") AND NOT EXISTS (SELECT 1 FROM BAO_CAO_THUC_TAP BC WHERE BC.MA_DANG_KY=DK.MA_DANG_KY)');$missing->execute(['gv'=>$gv]);$counts['missing']=(int)$missing->fetchColumn();
        $statuses=$this->pdo->prepare('SELECT DISTINCT BC.TRANG_THAI FROM BAO_CAO_THUC_TAP BC JOIN DANG_KY_THUC_TAP DK ON DK.MA_DANG_KY=BC.MA_DANG_KY WHERE DK.MA_GV=:gv ORDER BY BC.TRANG_THAI');$statuses->execute(['gv'=>$gv]);
        return ['rows'=>$rows,'periods'=>$periods->fetchAll(),'statuses'=>$statuses->fetchAll(PDO::FETCH_COLUMN),'counts'=>$counts,'total'=>$total,'page'=>$page,'pages'=>max(1,(int)ceil($total/$per))];
    }
}
