<?php
declare(strict_types=1);

/** Thống kê Cổng doanh nghiệp: mọi truy vấn đều khóa theo MA_DN của session. */
final class EnterpriseStatisticsRepository
{
    public function __construct(private PDO $pdo) {}

    private function rows(string $sql, array $params=[]): array {
        $s=$this->pdo->prepare($sql); $s->execute($params); return $s->fetchAll(PDO::FETCH_ASSOC);
    }
    private function scalar(string $sql,array $params=[]): int {
        $s=$this->pdo->prepare($sql);$s->execute($params);return (int)$s->fetchColumn();
    }
    public function options(string $company): array {
        return [
            'years'=>$this->rows("SELECT DISTINCT NH.MA_NAM_HOC,NH.TEN_NAM_HOC FROM NAM_HOC NH JOIN DOT_THUC_TAP DT ON DT.MA_NAM_HOC=NH.MA_NAM_HOC JOIN TIN_TUYEN_DUNG T ON T.MA_DOT=DT.MA_DOT WHERE T.MA_DN=:dn ORDER BY NH.NGAY_BAT_DAU DESC",['dn'=>$company]),
            'periods'=>$this->rows("SELECT DISTINCT DT.MA_DOT,DT.TEN_DOT,DT.HOC_KY FROM DOT_THUC_TAP DT JOIN TIN_TUYEN_DUNG T ON T.MA_DOT=DT.MA_DOT WHERE T.MA_DN=:dn ORDER BY DT.NGAY_BAT_DAU DESC",['dn'=>$company]),
            'posts'=>$this->rows("SELECT MA_TIN,TIEU_DE FROM TIN_TUYEN_DUNG WHERE MA_DN=:dn ORDER BY NGAY_DANG DESC",['dn'=>$company]),
            'positions'=>$this->rows("SELECT DISTINCT V.MA_VI_TRI,V.TEN_VI_TRI FROM VI_TRI_THUC_TAP V JOIN TIN_TUYEN_DUNG T ON T.MA_VI_TRI=V.MA_VI_TRI WHERE T.MA_DN=:dn ORDER BY V.TEN_VI_TRI",['dn'=>$company])
        ];
    }
    private function recruitmentWhere(string $company,array $f,string $alias='T'): array {
        $w=["$alias.MA_DN=:dn"]; $p=['dn'=>$company];
        if($f['post']!==''){$w[]="$alias.MA_TIN=:post";$p['post']=$f['post'];}
        if($f['position']!==''){$w[]="$alias.MA_VI_TRI=:position";$p['position']=$f['position'];}
        if($f['period']!==''){$w[]="$alias.MA_DOT=:period";$p['period']=$f['period'];}
        if($f['year']!==''){$w[]="EXISTS (SELECT 1 FROM DOT_THUC_TAP DX JOIN NAM_HOC NX ON NX.MA_NAM_HOC=DX.MA_NAM_HOC WHERE DX.MA_DOT=$alias.MA_DOT AND NX.MA_NAM_HOC=:year)";$p['year']=$f['year'];}
        if($f['from']!==''){$w[]="$alias.NGAY_DANG>=:from_date";$p['from_date']=$f['from'];}
        if($f['to']!==''){$w[]="$alias.NGAY_DANG<DATE_ADD(:to_date,INTERVAL 1 DAY)";$p['to_date']=$f['to'];}
        return [implode(' AND ',$w),$p];
    }
    public function recruitment(string $company,array $f): array {
        [$where,$p]=$this->recruitmentWhere($company,$f);
        $k=$this->rows("SELECT COUNT(*) total,SUM(T.TRANG_THAI='DANG_TUYEN') active,SUM(T.TRANG_THAI='DA_DONG') closed FROM TIN_TUYEN_DUNG T WHERE $where",$p)[0]??[];
        $appWhere=str_replace('T.','T.',$where);
        $applications=$this->scalar("SELECT COUNT(*) FROM DANG_KY_THUC_TAP DK JOIN TIN_TUYEN_DUNG T ON T.MA_TIN=DK.MA_TIN WHERE $appWhere",$p);
        $accepted=$this->scalar("SELECT COUNT(*) FROM DANG_KY_THUC_TAP DK JOIN TIN_TUYEN_DUNG T ON T.MA_TIN=DK.MA_TIN WHERE $appWhere AND DK.TRANG_THAI IN ('DA_TIEP_NHAN','DANG_THUC_TAP','HOAN_THANH')",$p);
        // LICH_PHONG_VAN không có MA_TIN; chỉ lọc theo công ty và thời gian, không giả gắn vào từng tin.
        $iw=['MA_DN=:dn'];$ip=['dn'=>$company];
        if($f['from']!==''){$iw[]='THOI_GIAN>=:ifrom';$ip['ifrom']=$f['from'].' 00:00:00';}
        if($f['to']!==''){$iw[]='THOI_GIAN<DATE_ADD(:ito,INTERVAL 1 DAY)';$ip['ito']=$f['to'];}
        $interviews=$this->scalar("SELECT COUNT(*) FROM LICH_PHONG_VAN WHERE ".implode(' AND ',$iw),$ip);
        $interviewed=$this->scalar("SELECT COUNT(DISTINCT MA_SV) FROM LICH_PHONG_VAN WHERE ".implode(' AND ',$iw),$ip);
        $posts=$this->rows("SELECT T.MA_TIN,T.TIEU_DE,T.TRANG_THAI,T.NGAY_DANG,T.HAN_NOP,V.TEN_VI_TRI,
              (SELECT COUNT(*) FROM DANG_KY_THUC_TAP D WHERE D.MA_TIN=T.MA_TIN) AS SO_HO_SO,
              (SELECT COUNT(*) FROM DANG_KY_THUC_TAP D WHERE D.MA_TIN=T.MA_TIN AND D.TRANG_THAI IN ('DA_TIEP_NHAN','DANG_THUC_TAP','HOAN_THANH')) AS SO_TIEP_NHAN
            FROM TIN_TUYEN_DUNG T LEFT JOIN VI_TRI_THUC_TAP V ON V.MA_VI_TRI=T.MA_VI_TRI WHERE $where ORDER BY T.NGAY_DANG DESC,T.MA_TIN DESC",$p);
        $capacity=$this->scalar("SELECT COALESCE(SUM(T.SO_LUONG),0) FROM TIN_TUYEN_DUNG T WHERE $where",$p);
        return ['kpi'=>['total'=>(int)($k['total']??0),'active'=>(int)($k['active']??0),'closed'=>(int)($k['closed']??0),'applications'=>$applications,'interviews'=>$interviews,'interviewed_students'=>$interviewed,'accepted'=>$accepted,'capacity'=>$capacity],
            'posts'=>$posts,'status'=>[['label'=>'Đang tuyển','value'=>(int)($k['active']??0)],['label'=>'Đã đóng','value'=>(int)($k['closed']??0)]],
            'funnel'=>[['label'=>'Hồ sơ ứng tuyển','value'=>$applications,'unit'=>'hồ sơ'],['label'=>'Sinh viên có lịch phỏng vấn','value'=>$interviewed,'unit'=>'sinh viên'],['label'=>'Được tiếp nhận / đang thực tập / hoàn thành','value'=>$accepted,'unit'=>'hồ sơ']]];
    }
    public function internOptions(string $company): array {
        return $this->rows("SELECT DISTINCT DT.MA_DOT,DT.TEN_DOT,DT.HOC_KY FROM DOT_THUC_TAP DT JOIN DANG_KY_THUC_TAP DK ON DK.MA_DOT=DT.MA_DOT JOIN TIN_TUYEN_DUNG T ON T.MA_TIN=DK.MA_TIN WHERE T.MA_DN=:dn AND DK.TRANG_THAI IN ('DA_TIEP_NHAN','DANG_THUC_TAP','HOAN_THANH') ORDER BY DT.NGAY_BAT_DAU DESC",['dn'=>$company]);
    }
    public function interns(string $company,array $f): array {
        $w=["T.MA_DN=:dn","DK.TRANG_THAI IN ('DA_TIEP_NHAN','DANG_THUC_TAP','HOAN_THANH')"];$p=['dn'=>$company];
        if($f['period']!==''){$w[]='DK.MA_DOT=:period';$p['period']=$f['period'];}
        if($f['status']!==''){$w[]='DK.TRANG_THAI=:status';$p['status']=$f['status'];}
        if($f['q']!==''){$w[]='(SV.MA_SV LIKE :q_code OR SV.HO_TEN LIKE :q_name)';$p['q_code']='%'.$f['q'].'%';$p['q_name']='%'.$f['q'].'%';}
        $where=implode(' AND ',$w);
        $k=$this->rows("SELECT COUNT(*) assignments,COUNT(DISTINCT DK.MA_SV) students,
             SUM(DK.TRANG_THAI='DANG_THUC_TAP') active,SUM(DK.TRANG_THAI='HOAN_THANH') completed,
             SUM(DK.TRANG_THAI='DA_TIEP_NHAN') accepted
             FROM DANG_KY_THUC_TAP DK JOIN TIN_TUYEN_DUNG T ON T.MA_TIN=DK.MA_TIN JOIN SINH_VIEN SV ON SV.MA_SV=DK.MA_SV WHERE $where",$p)[0]??[];
        $reportCount=$this->scalar("SELECT COUNT(*) FROM BAO_CAO_THUC_TAP BC JOIN DANG_KY_THUC_TAP DK ON DK.MA_DANG_KY=BC.MA_DANG_KY JOIN TIN_TUYEN_DUNG T ON T.MA_TIN=DK.MA_TIN JOIN SINH_VIEN SV ON SV.MA_SV=DK.MA_SV WHERE $where",$p);
        $status=$this->rows("SELECT DK.TRANG_THAI label,COUNT(*) value FROM DANG_KY_THUC_TAP DK JOIN TIN_TUYEN_DUNG T ON T.MA_TIN=DK.MA_TIN JOIN SINH_VIEN SV ON SV.MA_SV=DK.MA_SV WHERE $where GROUP BY DK.TRANG_THAI ORDER BY DK.TRANG_THAI",$p);
        $periods=$this->rows("SELECT DT.TEN_DOT label,COUNT(*) value FROM DANG_KY_THUC_TAP DK JOIN TIN_TUYEN_DUNG T ON T.MA_TIN=DK.MA_TIN JOIN SINH_VIEN SV ON SV.MA_SV=DK.MA_SV JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT WHERE $where GROUP BY DT.MA_DOT,DT.TEN_DOT ORDER BY MIN(DT.NGAY_BAT_DAU)",$p);
        $rows=$this->rows("SELECT DK.MA_DANG_KY,DK.TRANG_THAI,SV.MA_SV,SV.HO_TEN,DT.TEN_DOT,
             (SELECT COUNT(*) FROM BAO_CAO_THUC_TAP BC WHERE BC.MA_DANG_KY=DK.MA_DANG_KY) SO_BAO_CAO
             FROM DANG_KY_THUC_TAP DK JOIN TIN_TUYEN_DUNG T ON T.MA_TIN=DK.MA_TIN JOIN SINH_VIEN SV ON SV.MA_SV=DK.MA_SV JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT
             WHERE $where ORDER BY DK.CREATED_AT DESC,DK.MA_DANG_KY DESC",$p);
        return ['kpi'=>['assignments'=>(int)($k['assignments']??0),'students'=>(int)($k['students']??0),'active'=>(int)($k['active']??0),'completed'=>(int)($k['completed']??0),'accepted'=>(int)($k['accepted']??0),'reports'=>$reportCount],
            'status'=>$status,'periods'=>$periods,'rows'=>$rows];
    }

    /**
     * Dữ liệu tổng quan doanh nghiệp. Tất cả truy vấn đều giới hạn bằng MA_DN
     * lấy từ phiên đăng nhập; không nhận mã doanh nghiệp từ request.
     */
    public function dashboard(string $company): array
    {
        $kpi = $this->rows(
            "SELECT
                (SELECT COUNT(*) FROM TIN_TUYEN_DUNG T WHERE T.MA_DN=:dn_posts) AS total_posts,
                (SELECT COUNT(*) FROM TIN_TUYEN_DUNG T WHERE T.MA_DN=:dn_active AND T.TRANG_THAI='DANG_TUYEN') AS active_posts,
                (SELECT COUNT(*) FROM DANG_KY_THUC_TAP DK
                    JOIN TIN_TUYEN_DUNG T ON T.MA_TIN=DK.MA_TIN
                    WHERE T.MA_DN=:dn_apps) AS total_applications,
                (SELECT COUNT(*) FROM LICH_PHONG_VAN LPV
                    WHERE LPV.MA_DN=:dn_interviews AND LPV.THOI_GIAN>=NOW() AND LPV.TRANG_THAI='CHO_PHONG_VAN') AS upcoming_interviews,
                (SELECT COUNT(*) FROM DANG_KY_THUC_TAP DK
                    JOIN TIN_TUYEN_DUNG T ON T.MA_TIN=DK.MA_TIN
                    WHERE T.MA_DN=:dn_interns AND DK.TRANG_THAI='DANG_THUC_TAP') AS active_interns,
                (SELECT COUNT(*) FROM DANG_KY_THUC_TAP DK
                    JOIN TIN_TUYEN_DUNG T ON T.MA_TIN=DK.MA_TIN
                    WHERE T.MA_DN=:dn_completed AND DK.TRANG_THAI='HOAN_THANH') AS completed_interns",
            [
                'dn_posts'=>$company, 'dn_active'=>$company, 'dn_apps'=>$company,
                'dn_interviews'=>$company, 'dn_interns'=>$company, 'dn_completed'=>$company
            ]
        )[0] ?? [];

        $statusRows = $this->rows(
            "SELECT DK.TRANG_THAI, COUNT(DK.MA_DANG_KY) AS total
             FROM DANG_KY_THUC_TAP DK
             INNER JOIN TIN_TUYEN_DUNG T ON T.MA_TIN=DK.MA_TIN
             WHERE T.MA_DN=:dn
             GROUP BY DK.TRANG_THAI
             ORDER BY DK.TRANG_THAI",
            ['dn'=>$company]
        );

        $posts = $this->rows(
            "SELECT T.MA_TIN,T.TIEU_DE,T.TRANG_THAI,T.HAN_NOP,
                    V.TEN_VI_TRI,T.SO_LUONG,
                    COUNT(DK.MA_DANG_KY) AS SO_HO_SO,
                    COALESCE(SUM(CASE WHEN DK.TRANG_THAI IN ('DA_TIEP_NHAN','DANG_THUC_TAP','HOAN_THANH') THEN 1 ELSE 0 END),0) AS SO_TIEP_NHAN
             FROM TIN_TUYEN_DUNG T
             LEFT JOIN VI_TRI_THUC_TAP V ON V.MA_VI_TRI=T.MA_VI_TRI
             LEFT JOIN DANG_KY_THUC_TAP DK ON DK.MA_TIN=T.MA_TIN
             WHERE T.MA_DN=:dn AND T.TRANG_THAI='DANG_TUYEN'
             GROUP BY T.MA_TIN,T.TIEU_DE,T.TRANG_THAI,T.HAN_NOP,V.TEN_VI_TRI,T.SO_LUONG
             ORDER BY T.HAN_NOP ASC,T.NGAY_DANG DESC
             LIMIT 5",
            ['dn'=>$company]
        );

        $applications = $this->rows(
            "SELECT DK.MA_DANG_KY,DK.NGAY_DANG_KY,DK.TRANG_THAI,
                    SV.HO_TEN,T.TIEU_DE,V.TEN_VI_TRI
             FROM DANG_KY_THUC_TAP DK
             INNER JOIN TIN_TUYEN_DUNG T ON T.MA_TIN=DK.MA_TIN
             INNER JOIN SINH_VIEN SV ON SV.MA_SV=DK.MA_SV
             LEFT JOIN VI_TRI_THUC_TAP V ON V.MA_VI_TRI=T.MA_VI_TRI
             WHERE T.MA_DN=:dn
             ORDER BY DK.NGAY_DANG_KY DESC,DK.MA_DANG_KY DESC
             LIMIT 5",
            ['dn'=>$company]
        );

        $interviews = $this->rows(
            "SELECT LPV.MA_LICH,LPV.THOI_GIAN,LPV.DIA_DIEM,LPV.HINH_THUC,LPV.TRANG_THAI,
                    SV.HO_TEN
             FROM LICH_PHONG_VAN LPV
             INNER JOIN SINH_VIEN SV ON SV.MA_SV=LPV.MA_SV
             WHERE LPV.MA_DN=:dn AND LPV.THOI_GIAN>=NOW() AND LPV.TRANG_THAI='CHO_PHONG_VAN'
             ORDER BY LPV.THOI_GIAN ASC,LPV.MA_LICH ASC
             LIMIT 5",
            ['dn'=>$company]
        );

        $interns = $this->rows(
            "SELECT DK.MA_DANG_KY,DK.TRANG_THAI,SV.MA_SV,SV.HO_TEN,
                    V.TEN_VI_TRI,DT.TEN_DOT
             FROM DANG_KY_THUC_TAP DK
             INNER JOIN TIN_TUYEN_DUNG T ON T.MA_TIN=DK.MA_TIN
             INNER JOIN SINH_VIEN SV ON SV.MA_SV=DK.MA_SV
             LEFT JOIN VI_TRI_THUC_TAP V ON V.MA_VI_TRI=T.MA_VI_TRI
             INNER JOIN DOT_THUC_TAP DT ON DT.MA_DOT=DK.MA_DOT
             WHERE T.MA_DN=:dn AND DK.TRANG_THAI='DANG_THUC_TAP'
             ORDER BY DK.UPDATED_AT DESC,DK.MA_DANG_KY DESC
             LIMIT 5",
            ['dn'=>$company]
        );

        return [
            'kpi'=>[
                'total_posts'=>(int)($kpi['total_posts']??0),
                'active_posts'=>(int)($kpi['active_posts']??0),
                'total_applications'=>(int)($kpi['total_applications']??0),
                'upcoming_interviews'=>(int)($kpi['upcoming_interviews']??0),
                'active_interns'=>(int)($kpi['active_interns']??0),
                'completed_interns'=>(int)($kpi['completed_interns']??0),
            ],
            'statuses'=>$statusRows,
            'posts'=>$posts,
            'applications'=>$applications,
            'interviews'=>$interviews,
            'interns'=>$interns,
        ];
    }
}
