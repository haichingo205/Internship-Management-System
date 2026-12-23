(function () {
  'use strict';

  // Đảm bảo các liên kết chọn đơn có trạng thái truy cập hiện tại rõ ràng.
  document.querySelectorAll('.tracking-tab[aria-current="page"]').forEach(function (tab) {
    tab.setAttribute('aria-label', tab.textContent.trim() + ', đang được chọn');
  });
})();
