(() => {
  const modal=document.getElementById('aev-modal');
  const content=document.getElementById('aev-modal-content');
  if(!modal||!content)return;
  const close=()=>{modal.hidden=true;document.body.style.overflow='';};
  const field=(label,value,full=false)=>`<div class="aev-detail-field${full?' full':''}"><small>${label}</small><b>${value||'—'}</b></div>`;
  const safe=(v)=>String(v??'—').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  document.addEventListener('click',async ev=>{
    const closeButton=ev.target.closest('[data-close-modal]'); if(closeButton){close();return;}
    const button=ev.target.closest('[data-report-id]'); if(!button)return;
    modal.hidden=false;document.body.style.overflow='hidden';content.innerHTML='<p>Đang tải dữ liệu...</p>';
    try{
      const url=new URL(window.location.href);url.searchParams.set('detail',button.dataset.reportId);url.searchParams.set('format','json');
      const response=await fetch(url,{headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}});
      const result=await response.json();if(!response.ok||!result.ok)throw new Error(result.message||'Không thể tải chi tiết hồ sơ.');
      const d=result.data;const state=d.TRANG_THAI_DG==='DA_CONG_BO'?'Đã hoàn tất':(d.TRANG_THAI_DG==='NHAP'?'Chờ giảng viên':'Chưa có đánh giá');
      content.innerHTML=[field('Mã sinh viên',safe(d.MA_SV)),field('Họ tên sinh viên',safe(d.HO_TEN)),field('Lớp',safe(d.LOP)),field('Mã báo cáo',safe(d.MA_BC)),field('Đợt thực tập',safe(d.TEN_DOT)),field('Giảng viên hướng dẫn',safe(d.TEN_GV||'Chưa phân công')),field('Doanh nghiệp tiếp nhận',safe(d.TEN_DN)),field('Điểm giảng viên',d.TRANG_THAI_DG==='DA_CONG_BO'?safe(d.DIEM):'—'),field('Ngày đánh giá',safe(d.NGAY_DANH_GIA)),field('Trạng thái',safe(state)),field('Nhận xét của giảng viên',safe(d.NHAN_XET),true),field('Nội dung báo cáo',safe(d.NOI_DUNG),true)].join('');
    }catch(error){content.innerHTML=`<p class="aev-detail-error">${safe(error.message)}</p>`;}
  });
  document.addEventListener('keydown',ev=>{if(ev.key==='Escape'&&!modal.hidden)close();});
})();
