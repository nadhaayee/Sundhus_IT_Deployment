// Line-item cart used by Sale/Purchase/Quotation "new" forms. Mirrors includes/pricing.php's
// Pricing::compute() purely for a live subtotal/discount/tax/total preview — the authoritative
// calculation still happens server-side on submit.
(function () {
  var cart = document.getElementById('cart');
  if (!cart) return;

  var unitField = cart.getAttribute('data-unit-field') || 'unit_price';
  var hasDiscount = cart.getAttribute('data-has-discount') === '1';
  var showCost = cart.getAttribute('data-show-cost') === '1';
  var showStock = cart.getAttribute('data-show-stock') === '1';
  var currency = cart.getAttribute('data-currency') || 'LKR';
  var rowsBody = document.getElementById('cart-rows');
  var emptyRow = document.getElementById('cart-empty-row');
  var hiddenContainer = document.getElementById('cart-items-hidden');
  var form = cart.closest('form');
  var discountTypeEl = document.getElementById('discount_type');
  var discountValueEl = document.getElementById('discount_value');
  var taxEl = document.getElementById('tax_percentage');

  var items = [];

  function fmt(n) {
    return currency + ' ' + Number(n || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }

  function round2(n) { return Math.round(n * 100) / 100; }

  function computeTotals() {
    var subtotal = items.reduce(function (sum, it) { return sum + Number(it.quantity) * Number(it[unitField]); }, 0);
    var discountType = hasDiscount && discountTypeEl ? discountTypeEl.value : 'fixed';
    var discountValue = hasDiscount && discountValueEl ? Number(discountValueEl.value || 0) : 0;
    var discountAmount = discountType === 'percent' ? subtotal * discountValue / 100 : discountValue;
    discountAmount = Math.max(0, Math.min(discountAmount, subtotal));
    var taxPercentage = taxEl ? Number(taxEl.value || 0) : 0;
    var taxable = subtotal - discountAmount;
    var taxAmount = taxable * taxPercentage / 100;
    var total = taxable + taxAmount;
    return {
      subtotal: round2(subtotal),
      discount_amount: round2(discountAmount),
      tax_amount: round2(taxAmount),
      total: round2(total),
    };
  }

  function renderSummary() {
    var t = computeTotals();
    setText('summary-subtotal', fmt(t.subtotal));
    if (document.getElementById('summary-discount')) setText('summary-discount', '-' + fmt(t.discount_amount));
    setText('summary-tax', '+' + fmt(t.tax_amount));
    setText('summary-total', fmt(t.total));
  }

  function setText(id, text) {
    var el = document.getElementById(id);
    if (el) el.textContent = text;
  }

  function renderRows() {
    if (!items.length) {
      rowsBody.innerHTML = '';
      if (emptyRow) rowsBody.appendChild(emptyRow);
      renderSummary();
      return;
    }
    rowsBody.innerHTML = items.map(function (it, idx) {
      return '<tr>' +
        '<td class="px-3 py-2">' + escapeHtml(it.product_name) + '</td>' +
        (showCost ? '<td class="px-3 py-2 text-gray-500">' + fmt(it.purchase_price) + '</td>' : '') +
        (showStock ? '<td class="px-3 py-2 text-gray-500">' + Number(it.stock_qty || 0) + '</td>' : '') +
        '<td class="px-3 py-2"><input type="number" min="1" value="' + it.quantity + '" data-idx="' + idx + '" data-field="quantity" class="w-20 px-2 py-1 border rounded"></td>' +
        '<td class="px-3 py-2"><input type="number" step="0.01" min="0" value="' + it[unitField] + '" data-idx="' + idx + '" data-field="' + unitField + '" class="w-28 px-2 py-1 border rounded"></td>' +
        '<td class="px-3 py-2 text-right">' + fmt(Number(it.quantity) * Number(it[unitField])) + '</td>' +
        '<td class="px-3 py-2 text-right"><button type="button" data-remove="' + idx + '" class="text-red-600 hover:underline">Remove</button></td>' +
        '</tr>';
    }).join('');
    renderSummary();
  }

  function escapeHtml(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  function addItem(row) {
    var existing = items.find(function (it) { return it.product_id && String(it.product_id) === String(row.id); });
    if (existing) {
      existing.quantity = Number(existing.quantity) + 1;
    } else {
      var item = { product_id: row.id, product_name: row.name, quantity: 1, purchase_price: row.purchase_price ?? 0, stock_qty: row.stock_qty ?? 0 };
      item[unitField] = unitField === 'unit_cost' ? (row.purchase_price ?? 0) : (row.selling_price ?? 0);
      items.push(item);
    }
    renderRows();
  }

  cart.addEventListener('picker:add', function (e) { addItem(e.detail); });

  rowsBody.addEventListener('input', function (e) {
    var idx = e.target.getAttribute('data-idx');
    var field = e.target.getAttribute('data-field');
    if (idx === null) return;
    items[idx][field] = e.target.value;
    renderRows();
  });

  rowsBody.addEventListener('click', function (e) {
    var idx = e.target.getAttribute('data-remove');
    if (idx === null) return;
    items.splice(Number(idx), 1);
    renderRows();
  });

  [discountTypeEl, discountValueEl, taxEl].forEach(function (el) {
    if (el) el.addEventListener('input', renderSummary);
  });

  if (form) {
    form.addEventListener('submit', function (e) {
      if (!items.length) {
        e.preventDefault();
        alert('Add at least one product line.');
        return;
      }
      hiddenContainer.innerHTML = items.map(function (it, idx) {
        var fields = ['product_id', 'product_name', 'quantity', unitField];
        return fields.map(function (f) {
          return '<input type="hidden" name="items[' + idx + '][' + f + ']" value="' + escapeHtml(it[f] ?? '') + '">';
        }).join('');
      }).join('');
    });
  }

  var productPickerInput = document.getElementById('product-picker-input');
  if (productPickerInput) {
    productPickerInput.addEventListener('barcode:scanned', function (e) {
      var code = e.detail;
      fetch((window.APP_BASE || '') + '/ajax/barcode_lookup.php?barcode=' + encodeURIComponent(code)).then(function (r) {
        return r.json().then(function (data) { return { ok: r.ok, data: data }; });
      }).then(function (res) {
        productPickerInput.value = '';
        if (res.ok) {
          addItem(res.data);
        } else {
          alert(res.data.error || 'Product not found for this barcode.');
        }
      });
    });
  }

  renderRows();
})();
