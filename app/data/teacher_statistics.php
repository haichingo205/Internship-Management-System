<?php
declare(strict_types=1);

final class TeacherStatisticsRepository
{
    public function __construct(private PDO $pdo) {}

    private function options(string $teacherId, bool $major = false): array
    {
        $yearStmt = $this->pdo->prepare("SELECT DISTINCT NH.MA_NAM_HOC,NH.TEN_NAM_HOC,NH.NGAY_BAT_DAU FROM NAM_HOC NH INNER JOIN DOT_THUC_TAP DT ON DT.MA_NAM_HOC=NH.MA_NAM_HOC INNER JOIN DANG_KY_THUC_TAP DK ON DK.MA_DOT=DT.MA_DOT WHERE DK.MA_GV=:gv ORDER BY NH.NGAY_BAT_DAU DESC");
        $yearStmt->execute(['gv'=>$teacherId]);
        $years = $yearStmt->fetchAll();
        $periods = $this->pdo->prepare("SELECT DISTINCT DT.MA_DOT,DT.TEN_DOT,DT.MA_NAM_HOC FROM DOT_THUC_TAP DT INNER JOIN DANG_KY_THUC_TAP DK ON DK.MA_DOT=DT.MA_DOT WHERE DK.MA_GV=:gv ORDER BY DT.NGAY_BAT_DAU DESC");
        $periods->execute(['gv'=>$teacherId]);
        $majors = [];
        if ($major) {
            $stmt=$this->pdo->prepare("SELECT DISTINCT NG.MA_NGANH,NG.TEN_NGANH FROM NGANH NG INNER JOIN SINH_VIEN SV ON SV.MA_NGANH=NG.MA_NGANH INNER JOIN DANG_KY_THUC_TAP DK ON DK.MA_SV=SV.MA_SV WHERE DK.MA_GV=:gv ORDER BY NG.TEN_NGANH");
            $stmt->execute(['gv'=>$teacherId]); $majors=$stmt->fetchAll();
        }
        return ['years'=>$years,'periods'=>$periods->fetchAll(),'majors'=>$majors];
    }

    private function normalizedFilters(string $teacherId, array $filters, bool $major = false): array
    {
        $o=$this->options($teacherId,$major);
        $validYears=array_column($o['years'],'MA_NAM_HOC');
        $validPeriods=array_column($o['periods'],'MA_DOT');
        $validMajors=array_column($o['majors'],'MA_NGANH');
        $year=in_array($filters['year']??'', $validYears, true)?$filters['year']:'';
        $period=in_array($filters['period']??'', $validPeriods, true)?$filters['period']:'';
        if($year!=='' && $period!==''){
            $periodYear=''; foreach($o['periods'] as $p) if($p['MA_DOT']===$period){$periodYear=$p['MA_NAM_HOC'];break;}
            if($periodYear!==$year)$period='';
        }
        $major=$major && in_array($filters['major']??'', $validMajors, true)?$filters['major']:'';
        return [$o,['year'=>$year,'period'=>$period,'major'=>$major]];
    }

    private function where(string $teacherId,array $filters,string $alias='DK',bool $major=false):array
    {
        $sql="$alias.MA_GV=:gv"; $params=['gv'=>$teacherId];
        if(($filters['year']??'')!==''){$sql.=" AND DT.MA_NAM_HOC=:year";$params['year']=$filters['year'];}
        if(($filters['period']??'')!==''){$sql.=" AND $alias.MA_DOT=:period";$params['period']=$filters['period'];}
        if($major && ($filters['major']??'')!==''){$sql.=" AND SV.MA_NGANH=:major";$params['major']=$filters['major'];}
        return [$sql,$params];
    }

    private function fetch(string $sql,array $params=[]):array{$s=$this->pdo->prepare($sql);$s->execute($params);return $s->fetchAll();}
    private function one(string $sql,array $params=[]):array{$s=$this->pdo->prepare($sql);$s->execute($params);return $s->fetch()?:[];}

    public function internship(string $teacherId,array $raw):array
    {
        [$options,$f]=$this->normalizedFilters($teacherId,$raw,true);
        [$w,$p]=$this->where($teacherId,$f,'DK',true);
        $k=$this->one("SELECT COUNT(DISTINCT DK.MA_SV) students, COUNT(DK.MA_DANG_KY) registrations,
          COUNT(DISTINCT CASE WHEN DK.TRANG_THAI='DANG_THUC_TAP' THEN DK.MA_SV END) active_students,
          COUNT(DISTINCT CASE WHEN DK.TRANG_THAI='HOAN_THANH' THEN DK.MA_SV END) completed_students,
          COUNT(DISTINCT CASE WHEN DK.TRANG_THAI IN ('DA_DUYET','DA_PHONG_VAN','DA_TIEP_NHAN','DANG_THUC_TAP') THEN DK.MA_SV END) ongoing_students
          FROM DANG_KY_THUC_TAP DK JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT JOIN SINH_VIEN SV ON SV.MA_SV=DK.MA_SV WHERE $w",$p);
        $statuses=$this->fetch("SELECT DK.TRANG_THAI status,COUNT(DK.MA_DANG_KY) total FROM DANG_KY_THUC_TAP DK JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT JOIN SINH_VIEN SV ON SV.MA_SV=DK.MA_SV WHERE $w GROUP BY DK.TRANG_THAI ORDER BY total DESC",$p);
        $diary=$this->one("SELECT COUNT(DISTINCT NK.MA_NK) diaries,COUNT(DISTINCT NK.MA_SV) students_with_diary FROM NHAT_KY_THUC_TAP NK JOIN DANG_KY_THUC_TAP DK ON DK.MA_SV=NK.MA_SV JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT JOIN SINH_VIEN SV ON SV.MA_SV=DK.MA_SV WHERE $w AND NK.NGAY BETWEEN DT.NGAY_BAT_DAU AND DT.NGAY_KET_THUC",$p);
        $report=$this->one("SELECT COUNT(DISTINCT BC.MA_BC) reports,COUNT(DISTINCT CASE WHEN DG.TRANG_THAI='DA_CONG_BO' THEN BC.MA_BC END) reviewed,COUNT(DISTINCT CASE WHEN NOT EXISTS(SELECT 1 FROM DANH_GIA_THUC_TAP DGX WHERE DGX.MA_BC=BC.MA_BC AND DGX.MA_GV=DK.MA_GV AND DGX.TRANG_THAI='DA_CONG_BO') THEN BC.MA_BC END) waiting FROM BAO_CAO_THUC_TAP BC JOIN DANG_KY_THUC_TAP DK ON DK.MA_DANG_KY=BC.MA_DANG_KY JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT JOIN SINH_VIEN SV ON SV.MA_SV=DK.MA_SV LEFT JOIN DANH_GIA_THUC_TAP DG ON DG.MA_BC=BC.MA_BC AND DG.MA_GV=DK.MA_GV WHERE $w",$p);
        $noReport=$this->one("SELECT COUNT(DISTINCT DK.MA_DANG_KY) total FROM DANG_KY_THUC_TAP DK JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT JOIN SINH_VIEN SV ON SV.MA_SV=DK.MA_SV WHERE $w AND NOT EXISTS(SELECT 1 FROM BAO_CAO_THUC_TAP BC WHERE BC.MA_DANG_KY=DK.MA_DANG_KY)",$p);
        $published=$this->one("SELECT COUNT(DG.MA_DG) total,AVG(CASE WHEN DG.TRANG_THAI='DA_CONG_BO' THEN DG.DIEM END) avg_score FROM DANH_GIA_THUC_TAP DG JOIN BAO_CAO_THUC_TAP BC ON BC.MA_BC=DG.MA_BC JOIN DANG_KY_THUC_TAP DK ON DK.MA_DANG_KY=BC.MA_DANG_KY JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT JOIN SINH_VIEN SV ON SV.MA_SV=DK.MA_SV WHERE $w AND DG.MA_GV=:gv_eval",array_merge($p,['gv_eval'=>$teacherId]));
        return ['filters'=>$f,'options'=>$options,'kpi'=>array_map('intval',array_intersect_key($k,array_flip(['students','registrations','active_students','completed_students','ongoing_students']))),'statuses'=>$statuses,'diary'=>array_map('intval',$diary),'reports'=>array_map('intval',$report),'no_report'=>(int)($noReport['total']??0),'evaluations'=>$published];
    }

    public function reports(string $teacherId,array $raw):array
    {
        [$options,$f]=$this->normalizedFilters($teacherId,$raw,false); [$w,$p]=$this->where($teacherId,$f);
        $k=$this->one("SELECT COUNT(DISTINCT BC.MA_BC) total_reports,COUNT(DISTINCT CASE WHEN NOT EXISTS(SELECT 1 FROM DANH_GIA_THUC_TAP DGX WHERE DGX.MA_BC=BC.MA_BC AND DGX.MA_GV=DK.MA_GV AND DGX.TRANG_THAI='DA_CONG_BO') THEN BC.MA_BC END) waiting,COUNT(DISTINCT CASE WHEN DG.TRANG_THAI='DA_CONG_BO' THEN BC.MA_BC END) reviewed FROM BAO_CAO_THUC_TAP BC JOIN DANG_KY_THUC_TAP DK ON DK.MA_DANG_KY=BC.MA_DANG_KY JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT LEFT JOIN DANH_GIA_THUC_TAP DG ON DG.MA_BC=BC.MA_BC AND DG.MA_GV=DK.MA_GV WHERE $w",$p);
        $missing=$this->one("SELECT COUNT(DISTINCT DK.MA_DANG_KY) total FROM DANG_KY_THUC_TAP DK JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT WHERE $w AND NOT EXISTS(SELECT 1 FROM BAO_CAO_THUC_TAP BC WHERE BC.MA_DANG_KY=DK.MA_DANG_KY)",$p);
        $status=$this->fetch("SELECT BC.TRANG_THAI status,COUNT(DISTINCT BC.MA_BC) total FROM BAO_CAO_THUC_TAP BC JOIN DANG_KY_THUC_TAP DK ON DK.MA_DANG_KY=BC.MA_DANG_KY JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT WHERE $w GROUP BY BC.TRANG_THAI ORDER BY total DESC",$p);
        $trend=$this->fetch("SELECT FLOOR(DATEDIFF(DATE(BC.NGAY_NOP),DT.NGAY_BAT_DAU)/7)+1 week_no,COUNT(DISTINCT BC.MA_BC) total FROM BAO_CAO_THUC_TAP BC JOIN DANG_KY_THUC_TAP DK ON DK.MA_DANG_KY=BC.MA_DANG_KY JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT WHERE $w AND BC.NGAY_NOP IS NOT NULL AND DATE(BC.NGAY_NOP)>=DT.NGAY_BAT_DAU GROUP BY week_no ORDER BY week_no",$p);
        $byPeriod=$this->fetch("SELECT DT.MA_DOT,DT.TEN_DOT,COUNT(DISTINCT BC.MA_BC) reports,COUNT(DISTINCT CASE WHEN NOT EXISTS(SELECT 1 FROM DANH_GIA_THUC_TAP DGX WHERE DGX.MA_BC=BC.MA_BC AND DGX.MA_GV=DK.MA_GV AND DGX.TRANG_THAI='DA_CONG_BO') THEN BC.MA_BC END) waiting,COUNT(DISTINCT CASE WHEN DG.TRANG_THAI='DA_CONG_BO' THEN BC.MA_BC END) reviewed FROM DANG_KY_THUC_TAP DK JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT LEFT JOIN BAO_CAO_THUC_TAP BC ON BC.MA_DANG_KY=DK.MA_DANG_KY LEFT JOIN DANH_GIA_THUC_TAP DG ON DG.MA_BC=BC.MA_BC AND DG.MA_GV=DK.MA_GV WHERE $w GROUP BY DT.MA_DOT,DT.TEN_DOT ORDER BY DT.TEN_DOT",$p);
        return ['filters'=>$f,'options'=>$options,'kpi'=>array_map('intval',$k),'missing_registrations'=>(int)$missing['total'],'statuses'=>$status,'trend'=>$trend,'by_period'=>$byPeriod];
    }

    public function evaluations(string $teacherId,array $raw,int $page=1):array
    {
        [$options,$f]=$this->normalizedFilters($teacherId,$raw,false);
        $w="DG.MA_GV=:gv_dg AND DK.MA_GV=:gv_dk AND DT.MA_DOT IS NOT NULL";$p=['gv_dg'=>$teacherId,'gv_dk'=>$teacherId];
        if($f['year']!==''){$w.=" AND DT.MA_NAM_HOC=:year";$p['year']=$f['year'];}
        if($f['period']!==''){$w.=" AND DT.MA_DOT=:period";$p['period']=$f['period'];}
        $k=$this->one("SELECT COUNT(DG.MA_DG) total, SUM(DG.TRANG_THAI='DA_CONG_BO') published,SUM(DG.TRANG_THAI='NHAP') drafts,AVG(CASE WHEN DG.TRANG_THAI='DA_CONG_BO' THEN DG.DIEM END) avg_score FROM DANH_GIA_THUC_TAP DG JOIN BAO_CAO_THUC_TAP BC ON BC.MA_BC=DG.MA_BC JOIN DANG_KY_THUC_TAP DK ON DK.MA_DANG_KY=BC.MA_DANG_KY JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT WHERE $w",$p);
        $distribution=$this->fetch("SELECT CASE WHEN DG.DIEM>=9 THEN '9.0–10.0' WHEN DG.DIEM>=8 THEN '8.0–8.9' WHEN DG.DIEM>=7 THEN '7.0–7.9' ELSE 'Dưới 7.0' END label,COUNT(*) total FROM DANH_GIA_THUC_TAP DG JOIN BAO_CAO_THUC_TAP BC ON BC.MA_BC=DG.MA_BC JOIN DANG_KY_THUC_TAP DK ON DK.MA_DANG_KY=BC.MA_DANG_KY JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT WHERE $w AND DG.TRANG_THAI='DA_CONG_BO' GROUP BY label ORDER BY MIN(DG.DIEM) DESC",$p);
        $limit=12;$page=max(1,$page);$count=(int)$k['total'];$pages=max(1,(int)ceil($count/$limit));$page=min($page,$pages);$offset=($page-1)*$limit;
        $rows=$this->fetch("SELECT DG.MA_DG,DG.MA_BC,DG.DIEM,DG.NGAY_DANH_GIA,DG.TRANG_THAI,SV.MA_SV,SV.HO_TEN,DT.TEN_DOT,BC.TIEU_DE FROM DANH_GIA_THUC_TAP DG JOIN BAO_CAO_THUC_TAP BC ON BC.MA_BC=DG.MA_BC JOIN DANG_KY_THUC_TAP DK ON DK.MA_DANG_KY=BC.MA_DANG_KY JOIN SINH_VIEN SV ON SV.MA_SV=DK.MA_SV JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT WHERE $w ORDER BY DG.NGAY_DANH_GIA DESC,DG.CREATED_AT DESC,DG.MA_DG DESC LIMIT $limit OFFSET $offset",$p);
        return ['filters'=>$f,'options'=>$options,'kpi'=>['total'=>(int)$k['total'],'published'=>(int)$k['published'],'drafts'=>(int)$k['drafts'],'avg_score'=>$k['avg_score']===null?null:(float)$k['avg_score'],'other_statuses'=>max(0,(int)$k['total']-(int)$k['published']-(int)$k['drafts'])],'distribution'=>$distribution,'rows'=>$rows,'page'=>$page,'pages'=>$pages,'total'=>$count];
    }
}
