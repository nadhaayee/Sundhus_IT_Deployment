(function () {
  var btn = document.getElementById('notif-bell-btn');
  var badge = document.getElementById('notif-badge');
  var dropdown = document.getElementById('notif-dropdown');
  if (!btn || !dropdown) return;

  var BASE = window.APP_BASE || '';

  var SECTIONS = [
    { key: 'low_stock', title: 'Low Stock', empty: 'All products are sufficiently stocked.', link: BASE + '/pages/products.php',
      text: function (r) { return r.name + ' — ' + r.stock_qty + '/' + r.min_stock_qty; } },
    { key: 'unpaid_invoices', title: 'Unpaid Invoices', empty: 'No unpaid invoices.', link: BASE + '/pages/sales.php',
      text: function (r) { return r.invoice_no + ' — ' + r.customer_name; } },
    { key: 'overdue_quotations', title: 'Overdue Quotations', empty: 'No overdue quotations.', link: BASE + '/pages/quotations.php',
      text: function (r) { return r.quotation_no + ' — ' + r.customer_name; } },
    { key: 'warranty_expiring', title: 'Warranty Expiring Soon', empty: 'No warranties expiring soon.', link: BASE + '/pages/sales.php',
      text: function (r) { return r.product_name + ' (' + r.invoice_no + ')'; } },
  ];

  var lastData = null;

  function load() {
    fetch(BASE + '/ajax/notifications.php').then(function (r) { return r.json(); }).then(function (data) {
      lastData = data;
      if (data.total_count > 0) {
        badge.textContent = data.total_count > 9 ? '9+' : data.total_count;
        badge.classList.remove('hidden');
      } else {
        badge.classList.add('hidden');
      }
    });
  }

  function render() {
    if (!lastData) { dropdown.innerHTML = '<div class="p-3 text-sm text-gray-500">Loading...</div>'; return; }
    var html = '<div class="px-3 py-2 border-b text-xs text-gray-500">Today: ' + lastData.daily_summary.count + ' sales · LKR ' +
      Number(lastData.daily_summary.total).toLocaleString(undefined, { minimumFractionDigits: 2 }) + '</div>';
    SECTIONS.forEach(function (s) {
      var rows = lastData[s.key] || [];
      html += '<div class="px-3 pt-2 pb-1 text-xs font-semibold text-gray-500 uppercase">' + s.title + '</div>';
      if (!rows.length) {
        html += '<div class="px-3 pb-2 text-sm text-gray-400">' + s.empty + '</div>';
      } else {
        rows.forEach(function (r) {
          html += '<a href="' + s.link + '" class="block px-3 py-1.5 text-sm hover:bg-gray-50">' + escapeHtml(s.text(r)) + '</a>';
        });
      }
    });
    dropdown.innerHTML = html;
  }

  function escapeHtml(s) {
    return String(s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  btn.addEventListener('click', function () {
    var willOpen = dropdown.classList.contains('hidden');
    dropdown.classList.toggle('hidden');
    if (willOpen) render();
  });
  document.addEventListener('mousedown', function (e) {
    if (!btn.contains(e.target) && !dropdown.contains(e.target)) dropdown.classList.add('hidden');
  });

  load();
  setInterval(load, 60000);
})();
