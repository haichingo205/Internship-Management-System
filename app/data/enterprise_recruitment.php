<?php
declare(strict_types=1);

final class EnterpriseRecruitmentRepository
{
    public function __construct(private PDO $pdo) {}

    public function stats(string $companyId): array
    {
        $sql = "SELECT COUNT(*) AS total_posts,
                       COUNT(DISTINCT T.MA_VI_TRI) AS distinct_positions,
                       SUM(CASE WHEN T.TRANG_THAI='DANG_TUYEN' THEN 1 ELSE 0 END) AS recruiting,
                       SUM(CASE WHEN T.HAN_NOP < CURDATE() AND T.TRANG_THAI <> 'DA_DONG' THEN 1 ELSE 0 END) AS expired,
                       SUM(CASE WHEN T.TRANG_THAI='DA_DONG' THEN 1 ELSE 0 END) AS closed
                FROM TIN_TUYEN_DUNG T WHERE T.MA_DN=:company";
        $stmt=$this->pdo->prepare($sql); $stmt->execute(['company'=>$companyId]);
        $stats=$stmt->fetch() ?: [];
        $stmt=$this->pdo->prepare("SELECT COALESCE(SUM(T.SO_LUONG),0) FROM TIN_TUYEN_DUNG T
            WHERE T.MA_DN=:company");
        $stmt->execute(['company'=>$companyId]);
        $stats['total_quota']=(int)$stmt->fetchColumn();
        foreach (['total_posts','distinct_positions','recruiting','expired','closed'] as $key) $stats[$key]=(int)($stats[$key]??0);
        return $stats;
    }

    public function statuses(string $companyId): array
    {
        $stmt=$this->pdo->prepare("SELECT DISTINCT TRANG_THAI FROM TIN_TUYEN_DUNG WHERE MA_DN=:company ORDER BY TRANG_THAI");
        $stmt->execute(['company'=>$companyId]); return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function listing(string $companyId,array $filters,int $page,int $perPage): array
    {
        $where=["T.MA_DN=:company"]; $params=['company'=>$companyId];
        if ($filters['q']!=='') {
            $where[]="(T.MA_TIN LIKE :q1 OR T.TIEU_DE LIKE :q2 OR V.TEN_VI_TRI LIKE :q3)";
            $like='%'.$filters['q'].'%'; $params+=['q1'=>$like,'q2'=>$like,'q3'=>$like];
        }
        if ($filters['status']!=='') {$where[]="T.TRANG_THAI=:status";$params['status']=$filters['status'];}
        if ($filters['from']!=='') {$where[]="T.NGAY_DANG>=:date_from";$params['date_from']=$filters['from'];}
        if ($filters['to']!=='') {$where[]="T.HAN_NOP<=:date_to";$params['date_to']=$filters['to'];}
        $clause=implode(' AND ',$where);
        $count=$this->pdo->prepare("SELECT COUNT(*) FROM TIN_TUYEN_DUNG T INNER JOIN VI_TRI_THUC_TAP V ON V.MA_VI_TRI=T.MA_VI_TRI WHERE $clause");
        $count->execute($params); $total=(int)$count->fetchColumn();
        $pages=max(1,(int)ceil($total/$perPage)); $page=min($page,$pages); $offset=($page-1)*$perPage;
        $sql="SELECT T.MA_TIN,T.TIEU_DE,T.NGAY_DANG,T.HAN_NOP,T.TRANG_THAI,V.TEN_VI_TRI,T.SO_LUONG,
                     (SELECT COUNT(*) FROM DANG_KY_THUC_TAP DK WHERE DK.MA_TIN=T.MA_TIN) AS APPLICATIONS
              FROM TIN_TUYEN_DUNG T INNER JOIN VI_TRI_THUC_TAP V ON V.MA_VI_TRI=T.MA_VI_TRI
              WHERE $clause ORDER BY T.CREATED_AT DESC,T.MA_TIN DESC LIMIT $perPage OFFSET $offset";
        $stmt=$this->pdo->prepare($sql);$stmt->execute($params);
        return ['rows'=>$stmt->fetchAll(),'total'=>$total,'page'=>$page,'pages'=>$pages,'per_page'=>$perPage];
    }

    public function filterOptions(string $companyId): array
    {
        return $this->statuses($companyId);
    }

    public function close(string $companyId,string $postId): bool
    {
        $stmt=$this->pdo->prepare("UPDATE TIN_TUYEN_DUNG SET TRANG_THAI='DA_DONG',UPDATED_AT=CURRENT_TIMESTAMP
            WHERE MA_TIN=:post AND MA_DN=:company AND TRANG_THAI='DANG_TUYEN'");
        $stmt->execute(['post'=>$postId,'company'=>$companyId]); return $stmt->rowCount()===1;
    }

    public function formOptions(): array
    {
        $industries=$this->pdo->query("SELECT MA_NGANH,TEN_NGANH FROM NGANH ORDER BY TEN_NGANH")->fetchAll();
        $periods=$this->pdo->query("SELECT MA_DOT,TEN_DOT,NGAY_BAT_DAU,NGAY_KET_THUC,TRANG_THAI FROM DOT_THUC_TAP ORDER BY NGAY_BAT_DAU DESC")->fetchAll();
        $positions=$this->pdo->query("SELECT MA_VI_TRI,TEN_VI_TRI,MO_TA_CONG_VIEC,SO_LUONG FROM VI_TRI_THUC_TAP ORDER BY TEN_VI_TRI")->fetchAll();
        return compact('industries','periods','positions');
    }

    public function create(string $companyId,array $input): string
    {
        if (!is_int($input['quota'] ?? null) || $input['quota'] < 1 || $input['quota'] > 2147483647) {
            throw new DomainException('Số lượng cần tuyển phải là số nguyên dương hợp lệ.');
        }
        $position=$this->pdo->prepare("SELECT MA_VI_TRI FROM VI_TRI_THUC_TAP WHERE MA_VI_TRI=:id");
        $position->execute(['id'=>$input['position']]);
        if (!$position->fetchColumn()) throw new DomainException('Vị trí thực tập không còn tồn tại trong danh mục.');
        $industry=$this->pdo->prepare("SELECT 1 FROM NGANH WHERE MA_NGANH=:id");
        $industry->execute(['id'=>$input['industry']]); if(!$industry->fetchColumn()) throw new DomainException('Ngành được chọn không hợp lệ.');
        if($input['period']!=='') {
            $period=$this->pdo->prepare("SELECT 1 FROM DOT_THUC_TAP WHERE MA_DOT=:id");
            $period->execute(['id'=>$input['period']]); if(!$period->fetchColumn()) throw new DomainException('Đợt thực tập được chọn không hợp lệ.');
        }
        $postId=$this->uniqueId('TIN_TUYEN_DUNG','TIN');
        $this->pdo->beginTransaction();
        try {
            $stmt=$this->pdo->prepare("INSERT INTO TIN_TUYEN_DUNG
                (MA_TIN,MA_DN,MA_VI_TRI,SO_LUONG,MA_NGANH,MA_DOT,TIEU_DE,MO_TA,NGAY_DANG,HAN_NOP,TRANG_THAI)
                VALUES (:id,:company,:position,:quota,:industry,:period,:title,:description,:posted,:deadline,'DANG_TUYEN')");
            $stmt->execute(['id'=>$postId,'company'=>$companyId,'position'=>$input['position'],'industry'=>$input['industry'],
                'quota'=>$input['quota'],
                'period'=>$input['period']!==''?$input['period']:null,'title'=>$input['title'],'description'=>$input['description'],
                'posted'=>$input['posted'],'deadline'=>$input['deadline']]);
            $insert=$this->pdo->prepare("INSERT INTO YEU_CAU_THUC_TAP (MA_YC,MA_TIN,NOI_DUNG_YEU_CAU) VALUES (:id,:post,:content)");
            foreach($input['requirements'] as $requirement) {
                $insert->execute(['id'=>$this->uniqueId('YEU_CAU_THUC_TAP','YC'),'post'=>$postId,'content'=>$requirement]);
            }
            $this->pdo->commit(); return $postId;
        } catch(Throwable $e) {
            if($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }


    public function detail(string $companyId,string $postId): ?array
    {
        $sql="SELECT T.MA_TIN,T.MA_DN,T.MA_VI_TRI,T.MA_NGANH,T.MA_DOT,T.TIEU_DE,T.MO_TA,
                     T.SO_LUONG,T.NGAY_DANG,T.HAN_NOP,T.TRANG_THAI,T.CREATED_AT,T.UPDATED_AT,
                     V.TEN_VI_TRI,V.MO_TA_CONG_VIEC,
                     N.TEN_NGANH,D.TEN_DOT,D.NGAY_BAT_DAU,D.NGAY_KET_THUC,
                     DN.TEN_DN
              FROM TIN_TUYEN_DUNG T
              LEFT JOIN VI_TRI_THUC_TAP V ON V.MA_VI_TRI=T.MA_VI_TRI
              LEFT JOIN NGANH N ON N.MA_NGANH=T.MA_NGANH
              LEFT JOIN DOT_THUC_TAP D ON D.MA_DOT=T.MA_DOT
              INNER JOIN DOANH_NGHIEP DN ON DN.MA_DN=T.MA_DN
              WHERE T.MA_TIN=:post AND T.MA_DN=:company LIMIT 1";
        $stmt=$this->pdo->prepare($sql);$stmt->execute(['post'=>$postId,'company'=>$companyId]);
        $row=$stmt->fetch(); if(!$row)return null;
        $req=$this->pdo->prepare("SELECT MA_YC,NOI_DUNG_YEU_CAU FROM YEU_CAU_THUC_TAP WHERE MA_TIN=:post ORDER BY MA_YC");
        $req->execute(['post'=>$postId]);$row['requirements']=$req->fetchAll();
        $counts=$this->pdo->prepare("SELECT COUNT(*) AS total,
            SUM(CASE WHEN TRANG_THAI='CHO_DUYET' THEN 1 ELSE 0 END) AS pending,
            SUM(CASE WHEN TRANG_THAI='DA_PHONG_VAN' THEN 1 ELSE 0 END) AS interviewed,
            SUM(CASE WHEN TRANG_THAI='DA_TIEP_NHAN' THEN 1 ELSE 0 END) AS accepted,
            SUM(CASE WHEN TRANG_THAI='DA_DUYET' THEN 1 ELSE 0 END) AS approved,
            SUM(CASE WHEN TRANG_THAI='TU_CHOI' THEN 1 ELSE 0 END) AS rejected,
            SUM(CASE WHEN TRANG_THAI='DANG_THUC_TAP' THEN 1 ELSE 0 END) AS interning,
            SUM(CASE WHEN TRANG_THAI='HOAN_THANH' THEN 1 ELSE 0 END) AS completed
            FROM DANG_KY_THUC_TAP WHERE MA_TIN=:post");
        $counts->execute(['post'=>$postId]);$row['applications']=$counts->fetch()?:[];
        foreach($row['applications'] as $key=>$value)$row['applications'][$key]=(int)($value??0);
        $row['total_quota']=(int)($row['SO_LUONG']??0);
        return $row;
    }

    public function editOptions(): array
    {
        return [
            'industries'=>$this->pdo->query("SELECT MA_NGANH,TEN_NGANH FROM NGANH ORDER BY TEN_NGANH")->fetchAll(),
            'periods'=>$this->pdo->query("SELECT MA_DOT,TEN_DOT,NGAY_BAT_DAU,NGAY_KET_THUC,TRANG_THAI FROM DOT_THUC_TAP ORDER BY NGAY_BAT_DAU DESC")->fetchAll(),
        ];
    }

    public function update(string $companyId,string $postId,array $input): bool
    {
        if (!is_int($input['quota'] ?? null) || $input['quota'] < 1 || $input['quota'] > 2147483647) {
            throw new DomainException('Số lượng cần tuyển phải là số nguyên dương hợp lệ.');
        }
        $this->pdo->beginTransaction();
        try {
            $lock=$this->pdo->prepare("SELECT TRANG_THAI FROM TIN_TUYEN_DUNG WHERE MA_TIN=:post AND MA_DN=:company FOR UPDATE");
            $lock->execute(['post'=>$postId,'company'=>$companyId]);$current=$lock->fetchColumn();
            if(!$current)throw new DomainException('Không tìm thấy tin tuyển dụng hoặc bạn không có quyền chỉnh sửa.');
            if (($current==='DANG_TUYEN' && !in_array($input['status'],['DANG_TUYEN','DA_DONG'],true))
                || ($current!=='DANG_TUYEN' && $input['status']!==$current)) {
                throw new DomainException('Không thể chuyển ngược trạng thái của tin đã đóng hoặc hết hạn.');
            }
            $update=$this->pdo->prepare("UPDATE TIN_TUYEN_DUNG
                SET TIEU_DE=:title,MO_TA=:description,SO_LUONG=:quota,HAN_NOP=:deadline,MA_NGANH=:industry,MA_DOT=:period,
                    TRANG_THAI=:status,UPDATED_AT=CURRENT_TIMESTAMP
                WHERE MA_TIN=:post AND MA_DN=:company");
            $update->execute(['title'=>$input['title'],'description'=>$input['description'],'quota'=>$input['quota'],'deadline'=>$input['deadline'],
                'industry'=>$input['industry'],'period'=>$input['period']!==''?$input['period']:null,
                'status'=>$input['status'],'post'=>$postId,'company'=>$companyId]);
            // Preserve the shared VI_TRI_THUC_TAP catalog record; the one-to-one MA_VI_TRI link is read-only here.
            $existing=$this->pdo->prepare("SELECT MA_YC FROM YEU_CAU_THUC_TAP WHERE MA_TIN=:post");
            $existing->execute(['post'=>$postId]);$existingIds=$existing->fetchAll(PDO::FETCH_COLUMN);
            $keep=[];
            $updateReq=$this->pdo->prepare("UPDATE YEU_CAU_THUC_TAP SET NOI_DUNG_YEU_CAU=:content,UPDATED_AT=CURRENT_TIMESTAMP
                WHERE MA_YC=:id AND MA_TIN=:post");
            $insertReq=$this->pdo->prepare("INSERT INTO YEU_CAU_THUC_TAP (MA_YC,MA_TIN,NOI_DUNG_YEU_CAU) VALUES (:id,:post,:content)");
            foreach($input['requirements'] as $requirement) {
                if($requirement['id']!=='' && in_array($requirement['id'],$existingIds,true)) {
                    $updateReq->execute(['content'=>$requirement['content'],'id'=>$requirement['id'],'post'=>$postId]);
                    $keep[]=$requirement['id'];
                } else {
                    $newId=$this->uniqueId('YEU_CAU_THUC_TAP','YC');
                    $insertReq->execute(['id'=>$newId,'post'=>$postId,'content'=>$requirement['content']]);
                    $keep[]=$newId;
                }
            }
            $deleteIds=array_values(array_diff($existingIds,$keep));
            if($deleteIds) {
                $delete=$this->pdo->prepare("DELETE FROM YEU_CAU_THUC_TAP WHERE MA_YC=:id AND MA_TIN=:post");
                foreach($deleteIds as $id)$delete->execute(['id'=>$id,'post'=>$postId]);
            }
            $this->pdo->commit();return true;
        } catch(Throwable $e) {
            if($this->pdo->inTransaction())$this->pdo->rollBack();
            throw $e;
        }
    }

    private function uniqueId(string $table,string $prefix): string
    {
        // Random identifiers avoid unsafe MAX()+1 races; retry on the extremely unlikely collision.
        for($i=0;$i<5;$i++) {
            $id=$prefix.strtoupper(bin2hex(random_bytes(8)));
            $stmt=$this->pdo->prepare("SELECT 1 FROM `$table` WHERE ".($table==='TIN_TUYEN_DUNG'?'MA_TIN':'MA_YC')."=:id");
            $stmt->execute(['id'=>$id]); if(!$stmt->fetchColumn()) return $id;
        }
        throw new RuntimeException('Không thể tạo mã định danh duy nhất.');
    }
}
