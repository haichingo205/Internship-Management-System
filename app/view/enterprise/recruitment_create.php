<div class="er-breadcrumb"><a href="<?=e(route_url('dn-tin-tuyen-dung'))?>">Trang chủ</a> › <a href="<?=e(route_url('dn-tin-tuyen-dung'))?>">Quản lý tin tuyển dụng</a> › <b>Đăng tin tuyển thực tập</b></div>
<div class="er-page-head"><div><h2>Đăng tin tuyển thực tập</h2><p class="er-muted">Tạo tin tuyển dụng mới và khai báo chi tiết vị trí thực tập cần tuyển.</p></div><a class="er-btn secondary" href="<?=e(route_url('dn-tin-tuyen-dung'))?>">← Quay lại danh sách</a></div>
<?php if($errorMessage!==''):?><div class="er-alert error"><?=e($errorMessage)?></div><?php endif;?>
<section class="er-card"><form method="post" action="<?=e(route_url('dn-tao-tin-tuyen-dung'))?>" data-submit-loading>
<input type="hidden" name="csrf_token" value="<?=e($csrfToken)?>">
<div class="mb-5"><h3 class="er-section-head">Thông tin tin tuyển dụng</h3><p class="er-muted">Nhập tiêu đề, mô tả chung và thời hạn tiếp nhận hồ sơ.</p></div>
<div class="er-form-grid">
<div class="er-field wide"><label for="title">Tiêu đề tin tuyển dụng *</label><input id="title" name="title" maxlength="255" required value="<?=e($old['title']??'')?>"></div>
<div class="er-field wide"><label for="description">Mô tả tin tuyển dụng *</label><textarea id="description" name="description" required><?=e($old['description']??'')?></textarea></div>
<div class="er-field"><label for="posted">Ngày đăng *</label><input id="posted" type="date" name="posted" required value="<?=e($old['posted']??date('Y-m-d'))?>"></div>
<div class="er-field"><label for="deadline">Hạn nộp hồ sơ *</label><input id="deadline" type="date" name="deadline" min="<?=e($old['posted']??date('Y-m-d'))?>" required value="<?=e($old['deadline']??'')?>"></div>
<div class="er-field"><label for="industry">Ngành *</label><select id="industry" name="industry" required><option value="">Chọn ngành</option><?php foreach($options['industries'] as $x):?><option value="<?=e($x['MA_NGANH'])?>" <?=($old['industry']??'')===$x['MA_NGANH']?'selected':''?>><?=e($x['TEN_NGANH'])?></option><?php endforeach;?></select></div>
<div class="er-field"><label for="period">Đợt thực tập (không bắt buộc)</label><select id="period" name="period"><option value="">Không gắn đợt</option><?php foreach($options['periods'] as $x):?><option value="<?=e($x['MA_DOT'])?>" <?=($old['period']??'')===$x['MA_DOT']?'selected':''?>><?=e($x['TEN_DOT'])?> (<?=e($x['TRANG_THAI'])?>)</option><?php endforeach;?></select></div>
</div>
<hr class="my-7">
<div class="mb-4"><h3 class="er-section-head">Vị trí thực tập</h3><p class="er-muted">Một tin tuyển dụng liên kết với một vị trí theo cấu trúc database hiện tại. Chọn vị trí có sẵn trong danh mục dùng chung.</p></div>
<div class="er-field"><label for="position">Vị trí trong danh mục *</label><select id="position" name="position" data-position-select required><option value="">Chọn vị trí thực tập</option><?php foreach($options['positions'] as $x):?><option value="<?=e($x['MA_VI_TRI'])?>" data-name="<?=e($x['TEN_VI_TRI'])?>" data-quota="<?=e((string)$x['SO_LUONG'])?>" data-description="<?=e($x['MO_TA_CONG_VIEC'])?>" <?=($old['position']??'')===$x['MA_VI_TRI']?'selected':''?>><?=e($x['TEN_VI_TRI'])?> — <?=e($x['MA_VI_TRI'])?></option><?php endforeach;?></select></div>
<div class="grid md:grid-cols-3 gap-3 mt-4 text-sm">
<div class="er-card"><small class="text-gray-500">Tên vị trí</small><p data-position-name class="font-semibold mt-1">Chưa chọn</p></div>
<div class="er-card"><label for="quota" class="text-gray-500">Số lượng cần tuyển *</label><input id="quota" name="quota" type="number" min="1" max="2147483647" step="1" required value="<?=e($old['quota']??'')?>" data-position-quota class="mt-1 w-full rounded-md border border-gray-300 px-3 py-2 font-semibold"><small class="text-gray-500">Mặc định theo danh mục: <span data-position-catalog-quota>—</span>. Chỉ áp dụng cho tin này.</small></div>
<div class="er-card md:col-span-1"><small class="text-gray-500">Mô tả công việc</small><p data-position-description class="mt-1 text-gray-600">Chọn vị trí để xem mô tả.</p></div>
</div>
<hr class="my-7">
<div class="mb-4"><h3 class="er-section-head">Yêu cầu tuyển dụng</h3><p class="er-muted">Có thể thêm nhiều yêu cầu; mỗi yêu cầu được lưu riêng theo mã tin.</p></div>
<div data-requirements><?php $reqs=$old['requirements']??[''];foreach($reqs as $req):?><div class="er-requirement"><input type="text" name="requirements[]" maxlength="500" placeholder="Nhập yêu cầu tuyển dụng" value="<?=e($req)?>" required style="flex:1;border:1px solid #d1d5db;border-radius:8px;padding:10px"><button type="button" class="er-btn danger" onclick="this.parentElement.remove()">Xóa</button></div><?php endforeach;?></div>
<button type="button" class="er-btn secondary mt-2" data-add-requirement>+ Thêm yêu cầu</button>
<div class="flex justify-end gap-3 mt-8"><a class="er-btn secondary" href="<?=e(route_url('dn-tin-tuyen-dung'))?>">Hủy</a><button class="er-btn" type="submit">Đăng tin tuyển dụng</button></div>
</form></section>
<script>document.addEventListener('DOMContentLoaded',()=>{const s=document.querySelector('[data-position-select]');if(s&&s.value)s.dispatchEvent(new Event('change'));});</script>
