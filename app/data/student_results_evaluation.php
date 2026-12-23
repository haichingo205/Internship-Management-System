<?php
declare(strict_types=1);

final class StudentResultsEvaluation
{
    public function __construct(private PDO $pdo) {}

    public function listForStudent(string $studentCode): array
    {
        $sql = <<<'SQL'
SELECT
    DK.MA_DANG_KY, DK.TRANG_THAI AS TRANG_THAI_THUC_TAP,
    DOT.TEN_DOT, DOT.HOC_KY, DOT.NGAY_BAT_DAU, DOT.NGAY_KET_THUC,
    DN.TEN_DN, BC.MA_BC, BC.TIEU_DE, BC.NGAY_NOP, BC.TRANG_THAI AS TRANG_THAI_BAO_CAO,
    DG.MA_DG, DG.DIEM, DG.NHAN_XET, DG.NGAY_DANH_GIA,
    GV.HO_TEN AS TEN_GIANG_VIEN
FROM DANG_KY_THUC_TAP DK
INNER JOIN TIN_TUYEN_DUNG TIN ON TIN.MA_TIN = DK.MA_TIN
INNER JOIN DOANH_NGHIEP DN ON DN.MA_DN = TIN.MA_DN
INNER JOIN DOT_THUC_TAP DOT ON DOT.MA_DOT = DK.MA_DOT
LEFT JOIN BAO_CAO_THUC_TAP BC ON BC.MA_DANG_KY = DK.MA_DANG_KY
LEFT JOIN DANH_GIA_THUC_TAP DG
    ON DG.MA_BC = BC.MA_BC
   AND DG.TRANG_THAI = 'DA_CONG_BO'
   AND NOT EXISTS (
       SELECT 1
       FROM DANH_GIA_THUC_TAP DG2
       WHERE DG2.MA_BC = DG.MA_BC
         AND DG2.TRANG_THAI = 'DA_CONG_BO'
         AND (
             DG2.NGAY_DANH_GIA > DG.NGAY_DANH_GIA
             OR (DG2.NGAY_DANH_GIA = DG.NGAY_DANH_GIA AND DG2.CREATED_AT > DG.CREATED_AT)
             OR (DG2.NGAY_DANH_GIA = DG.NGAY_DANH_GIA AND DG2.CREATED_AT = DG.CREATED_AT AND DG2.MA_DG > DG.MA_DG)
         )
   )
LEFT JOIN GIANG_VIEN GV ON GV.MA_GV = DG.MA_GV
WHERE DK.MA_SV = :student_code
ORDER BY DOT.NGAY_BAT_DAU DESC, BC.NGAY_NOP DESC, DG.NGAY_DANH_GIA DESC
SQL;
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['student_code' => $studentCode]);
        return $stmt->fetchAll();
    }
}
