document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      const message = form.dataset.confirm || 'Bạn có chắc muốn thực hiện thao tác này?';
      if (!window.confirm(message)) event.preventDefault();
    });
  });

  const descriptions = {
    ADMIN: 'Quản trị hệ thống và quản lý tài khoản. Chỉ tài khoản có hồ sơ ADMIN hợp lệ mới được phép truy cập cổng quản trị.',
    SINH_VIEN: 'Truy cập Cổng Sinh viên, quản lý hồ sơ cá nhân, đăng ký thực tập và theo dõi tiến độ.',
    GIANG_VIEN: 'Truy cập Cổng Giảng viên, theo dõi sinh viên được phân công, duyệt đăng ký và đánh giá thực tập.',
    DOANH_NGHIEP: 'Truy cập Cổng Doanh nghiệp, quản lý tin tuyển dụng, hồ sơ ứng tuyển và sinh viên thực tập.'
  };
  const select = document.getElementById('aap-new-role');
  const description = document.getElementById('aap-role-summary-description');
  if (select) {
    const updateSummary = () => {
      if (description) description.textContent = descriptions[select.value] || 'Chưa có mô tả cho vai trò này.';
    };
    select.addEventListener('change', updateSummary);
    updateSummary();
  }
});
