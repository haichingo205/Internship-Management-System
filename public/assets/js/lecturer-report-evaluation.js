document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('gradeForm');
  if (!form) return;
  form.addEventListener('submit', (event) => {
    const score = Number(form.elements.diem.value);
    if (!Number.isFinite(score) || score < 0 || score > 10) {
      event.preventDefault();
      alert('Điểm phải nằm trong khoảng từ 0 đến 10.');
      return;
    }
    if (!window.confirm('Xác nhận lưu đánh giá cho báo cáo ' + form.elements.ma_bc.value + '?')) {
      event.preventDefault();
    }
  });
});