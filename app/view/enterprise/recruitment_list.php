<?php
$fmt=static fn($d)=>$d?date('d/m/Y',strtotime((string)$d)):'—';
$qs=$filters; $base=['page'=>'dn-tin-tuyen-dung'];
$makeUrl=static function(int $p)use($base,$qs){return '?'.http_build_query($base+array_filter($qs,static fn($v)=>$v!=='' )+['p'=>$p]);};
?>
<div class="er-breadcrumb"><a href="<?=e(route_url('dn-tin-tuyen-dung'))?>">Trang chủ</a> › Tuyển dụng › <b>Quản lý tin tuyển dụng</b></div>
<div class="er-page-head"><div><h2>Quản lý tin tuyển dụng</h2><p class="er-muted">Theo dõi, lọc và cập nhật trạng thái các tin tuyển thực tập của doanh nghiệp.</p></div><div class="flex gap-2 flex-wrap"><a class="er-btn secondary" href="<?=e(route_url('dn-ho-so-ung-tuyen'))?>"><span class="material-symbols-outlined">description</span> Hồ sơ ứng tuyển</a><a class="er-btn" href="<?=e(route_url('dn-tao-tin-tuyen-dung'))?>"><span class="material-symbols-outlined">add</span> Đăng tin tuyển thực tập</a></div></div>
<?php if($flashMessage!==''):?><div class="er-alert <?=e($flashType==='success'?'success':'error')?>"><?=e($flashMessage)?></div><?php endif;?>
<section class="er-grid">
<?php foreach([['Tổng số tin tuyển dụng',$stats['total_posts'],'work'],['Tổng chỉ tiêu',$stats['total_quota'],'groups'],['Đang tuyển',$stats['recruiting'],'campaign'],['Quá hạn nộp',$stats['expired'],'event_busy'],['Đã đóng',$stats['closed'],'lock']] as $k):?>
<div class="er-card"><div class="er-kpi-icon"><span class="material-symbols-outlined"><?=e($k[2])?></span></div><div class="er-kpi-label"><?=e($k[0])?></div><div class="er-kpi-value"><?=number_format((int)$k[1])?></div></div>
<?php endforeach;?>
</section>
<section class="er-card">
<div class="er-panel-title">Danh sách tin tuyển thực tập</div>
<form method="get" class="er-filters">
<input type="hidden" name="page" value="dn-tin-tuyen-dung">
<div class="er-field"><label>Tìm kiếm</label><input type="search" name="q" value="<?=e($filters['q'])?>" placeholder="Mã tin, tiêu đề hoặc vị trí"></div>
<div class="er-field"><label>Trạng thái</label><select name="status"><option value="">Tất cả trạng thái</option><?php foreach($statuses as $s):?><option value="<?=e($s)?>" <?=$filters['status']===$s?'selected':''?>><?=e(str_replace('_',' ',$s))?></option><?php endforeach;?></select></div>
<div class="er-field"><label>Ngày đăng từ</label><input type="date" name="from" value="<?=e($filters['from'])?>"></div>
<div class="er-field"><label>Hạn nộp đến</label><input type="date" name="to" value="<?=e($filters['to'])?>"></div>
<div class="flex items-end gap-2"><button class="er-btn" type="submit">Lọc</button><a class="er-btn secondary" href="<?=e(route_url('dn-tin-tuyen-dung'))?>">Đặt lại</a></div>
</form>
<div class="er-table-wrap"><table class="er-table"><thead><tr><th>STT</th><th>Mã tin</th><th>Tiêu đề</th><th>Vị trí</th><th>Ngày đăng</th><th>Hạn nộp</th><th>Số lượng</th><th>Hồ sơ</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>
<?php if(!$listing['rows']):?><tr><td colspan="10"><div class="er-empty"><span class="material-symbols-outlined">search_off</span><p>Không tìm thấy tin tuyển dụng phù hợp.</p></div></td></tr><?php else: foreach($listing['rows'] as $i=>$row): $expired=$row['HAN_NOP']<date('Y-m-d')&&$row['TRANG_THAI']!=='DA_DONG';?>
<tr><td><?=($listing['page']-1)*$listing['per_page']+$i+1?></td><td><a class="er-link" href="<?=e(route_url('dn-chi-tiet-tin').'&ma_tin='.rawurlencode($row['MA_TIN']))?>"><b><?=e($row['MA_TIN'])?></b></a></td><td><a class="er-link" href="<?=e(route_url('dn-chi-tiet-tin').'&ma_tin='.rawurlencode($row['MA_TIN']))?>"><b><?=e($row['TIEU_DE'])?></b></a></td><td><?=e($row['TEN_VI_TRI'])?></td><td><?=$fmt($row['NGAY_DANG'])?></td><td><?=$fmt($row['HAN_NOP'])?></td><td><?=number_format((int)$row['SO_LUONG'])?></td><td><?=number_format((int)$row['APPLICATIONS'])?></td><td><span class="er-pill <?=$row['TRANG_THAI']==='DA_DONG'?'closed':($expired?'expired':'')?>"><?=e($expired?'QUÁ HẠN':str_replace('_',' ',$row['TRANG_THAI']))?></span></td><td><div class="er-actions"><a class="er-link" href="<?=e(route_url('dn-chi-tiet-tin').'&ma_tin='.rawurlencode($row['MA_TIN']))?>">Chi tiết</a><a class="er-link" href="<?=e(route_url('dn-chinh-sua-tin').'&ma_tin='.rawurlencode($row['MA_TIN']))?>">Sửa</a><?php if($row['TRANG_THAI']==='DANG_TUYEN'):?><button class="er-link" type="button" data-close-post="<?=e($row['MA_TIN'])?>" data-post-title="<?=e($row['TIEU_DE'])?>">Đóng tin</button><?php else:?><span class="text-gray-400">—</span><?php endif;?></div></td></tr>
<?php endforeach;endif;?>
</tbody></table></div>
<div class="er-pagination"><span>Hiển thị <?=count($listing['rows'])?> / <?=number_format($listing['total'])?> tin</span><div class="er-pages"><?php if($listing['page']>1):?><a href="<?=e($makeUrl($listing['page']-1))?>">‹ Trước</a><?php endif;?><?php for($p=max(1,$listing['page']-2);$p<=min($listing['pages'],$listing['page']+2);$p++):?><a class="<?=$p===$listing['page']?'current':''?>" href="<?=e($makeUrl($p))?>"><?=$p?></a><?php endfor;?><?php if($listing['page']<$listing['pages']):?><a href="<?=e($makeUrl($listing['page']+1))?>">Sau ›</a><?php endif;?></div></div>
</section>
<div class="er-modal" data-close-modal><div class="er-modal-box"><h3 class="text-lg font-bold">Đóng tin tuyển dụng?</h3><p class="er-muted mt-2">Tin “<b data-modal-title></b>” sẽ ngừng tiếp nhận hồ sơ mới. Bạn có chắc chắn muốn tiếp tục?</p><form method="post" action="<?=e(route_url('dn-tin-tuyen-dung'))?>" class="er-modal-actions"><input type="hidden" name="csrf_token" value="<?=e($csrfToken)?>"><input type="hidden" name="action" value="close"><input type="hidden" name="ma_tin" value=""><button type="button" class="er-btn secondary" data-modal-cancel>Quay lại</button><button type="submit" class="er-btn danger">Xác nhận đóng</button></form></div></div>
