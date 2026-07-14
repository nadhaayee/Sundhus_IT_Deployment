(function () {
  var input = document.getElementById('global-search-input');
  var results = document.getElementById('global-search-results');
  if (!input || !results) return;

  var BASE = window.APP_BASE || '';

  var GROUPS = {
    products: { label: 'Products', to: function (r) { return BASE + '/pages/products.php'; }, text: function (r) { return r.name + ' (' + r.barcode + ')'; } },
    customers: { label: 'Customers', to: function () { return BASE + '/pages/customers.php'; }, text: function (r) { return r.name + (r.phone ? ' — ' + r.phone : ''); } },
    suppliers: { label: 'Suppliers', to: function () { return BASE + '/pages/suppliers.php'; }, text: function (r) { return r.name + (r.phone ? ' — ' + r.phone : ''); } },
    sales: { label: 'Sales', to: function (r) { return BASE + '/pages/sale_view.php?id=' + r.id; }, text: function (r) { return r.invoice_no + ' — ' + r.customer_name; } },
    quotations: { label: 'Quotations', to: function (r) { return BASE + '/pages/quotation_view.php?id=' + r.id; }, text: function (r) { return r.quotation_no + ' — ' + r.customer_name; } },
    expenses: { label: 'Expenses', to: function (r) { return BASE + '/pages/expense_view.php?id=' + r.id; }, text: function (r) { return r.expense_no + ' — ' + (r.description || ''); } },
  };

  var timer = null;
  input.addEventListener('input', function () {
    var term = input.value.trim();
    clearTimeout(timer);
    if (!term) { results.classList.add('hidden'); results.innerHTML = ''; return; }
    timer = setTimeout(function () { runSearch(term); }, 250);
  });

  function runSearch(term) {
    fetch(BASE + '/ajax/global_search.php?q=' + encodeURIComponent(term))
      .then(function (r) { return r.json(); })
      .then(function (data) {
        var html = '';
        Object.keys(GROUPS).forEach(function (key) {
          var rows = data[key] || [];
          if (!rows.length) return;
          html += '<div class="px-3 pt-2 pb-1 text-xs font-semibold text-gray-500 uppercase">' + GROUPS[key].label + '</div>';
          rows.forEach(function (row) {
            html += '<a href="' + GROUPS[key].to(row) + '" class="block px-3 py-2 text-sm hover:bg-gray-50">' + escapeHtml(GROUPS[key].text(row)) + '</a>';
          });
        });
        results.innerHTML = html || '<div class="px-3 py-3 text-sm text-gray-500">No matches found.</div>';
        results.classList.remove('hidden');
      });
  }

  function escapeHtml(s) {
    return String(s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  document.addEventListener('mousedown', function (e) {
    if (!input.contains(e.target) && !results.contains(e.target)) {
      results.classList.add('hidden');
    }
  });
})();
