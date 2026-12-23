<section class="ae-page aip-page aip-form-page">
 <header class="ae-heading"><div><div class="ae-crumb">TRANG CHỦ <span>/</span> QUẢN LÝ ĐỢT THỰC TẬP <span>/</span> TẠO ĐỢT MỚI</div><h1>Tạo đợt thực tập mới</h1><p>Khởi tạo đợt thực tập mới và liên kết với năm học tương ứng trong database.</p></div><a class="ae-btn" href="<?=e(route_url('admin-quan-ly-dot-thuc-tap'))?>">← Quay lại danh sách</a></header>
 <?php if(!empty($periodFlash['message'])):?><div class="ae-alert <?=($periodFlash['type']??'')==='success'?'success':'error'?>"><?=e($periodFlash['message'])?></div><?php endif;?>
 <div class="aip-card aip-main-card"><div class="aip-card-head"><span class="material-symbols-outlined">event_available</span><div><h2>Thông tin đợt thực tập</h2><p>Các trường có dấu * là bắt buộc.</p></div></div>
 <form method="post" class="aip-page-form" action="<?=e(route_url('admin-tao-dot-thuc-tap'))?>">
 <input type="hidden" name="csrf_token" value="<?=e($csrfToken)?>"><input type="hidden" name="action" value="create_period">
 <div class="aip-form-grid">
 <label>Mã đợt <small>Tự động đề xuất, có thể giữ nguyên</small><input name="period_id" maxlength="20" value="<?=e($suggestedPeriodId)?>" required></label>
 <label>Tên đợt *<input name="name" maxlength="150" required placeholder="Ví dụ: Đợt thực tập học kỳ 1"></label>
 <label>Năm học (NAM_HOC) *<select name="year" required><option value="">Chọn năm học</option><?php foreach($years as $y):?><option value="<?=e($y['MA_NAM_HOC'])?>"><?=e($y['TEN_NAM_HOC'])?></option><?php endforeach;?></select></label>
 <label>Học kỳ *<select name="term" required><option value="">Chọn học kỳ</option><?php foreach($terms as $k=>$v):?><option value="<?=e($k)?>"><?=e($v)?></option><?php endforeach;?></select></label>
 <label>Ngày bắt đầu *<input type="date" name="start" required></label><label>Ngày kết thúc *<input type="date" name="end" required></label>
 <label>Trạng thái *<select name="status" required><option value="SAP_MO">Đã đóng đăng ký (Khởi tạo)</option><option value="DANG_MO">Đang mở đăng ký</option></select></label>
 </div>
 <div class="aip-form-actions"><a class="ae-btn" href="<?=e(route_url('admin-quan-ly-dot-thuc-tap'))?>">Hủy</a><button class="ae-btn ae-primary" type="submit">Lưu đợt thực tập</button></div>
 </form></div>
</section>
