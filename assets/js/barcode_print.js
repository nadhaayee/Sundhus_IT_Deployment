// Barcode sticker printing (pages/barcode_print.php). Search/scan products into a queue with
// a quantity per line, then render N copies of each product's barcode into a print-only label
// sheet (see .label-sheet in style.css) and open the browser print dialog.
(function () {
  var container = document.getElementById('label-queue');
  if (!container) return;

  var rowsBody = document.getElementById('label-rows');
  var emptyRow = document.getElementById('label-empty-row');
  var currency = container.getAttribute('data-currency') || 'LKR';
  var items = [];

  function fmt(n) {
    return currency + ' ' + Number(n || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }

  function escapeHtml(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  function renderRows() {
    if (!items.length) {
      rowsBody.innerHTML = '';
      if (emptyRow) rowsBody.appendChild(emptyRow);
      return;
    }
    rowsBody.innerHTML = items.map(function (it, idx) {
      return '<tr>' +
        '<td class="px-3 py-2">' + escapeHtml(it.name) + '</td>' +
        '<td class="px-3 py-2 font-mono text-xs">' + escapeHtml(it.barcode) + '</td>' +
        '<td class="px-3 py-2">' + fmt(it.selling_price) + '</td>' +
        '<td class="px-3 py-2"><input type="number" min="1" value="' + it.quantity + '" data-idx="' + idx + '" class="w-20 px-2 py-1 border rounded"></td>' +
        '<td class="px-3 py-2 text-right"><button type="button" data-remove="' + idx + '" class="text-red-600 hover:underline">Remove</button></td>' +
        '</tr>';
    }).join('');
  }

  function addItem(row) {
    if (!row.barcode) { alert('This product has no barcode set.'); return; }
    var existing = items.find(function (it) { return String(it.product_id) === String(row.id); });
    if (existing) {
      existing.quantity += 1;
    } else {
      items.push({ product_id: row.id, name: row.name, barcode: row.barcode, selling_price: row.selling_price ?? 0, quantity: 1 });
    }
    renderRows();
  }

  container.addEventListener('picker:add', function (e) { addItem(e.detail); });

  rowsBody.addEventListener('input', function (e) {
    var idx = e.target.getAttribute('data-idx');
    if (idx === null) return;
    items[idx].quantity = Math.max(1, parseInt(e.target.value, 10) || 1);
  });

  rowsBody.addEventListener('click', function (e) {
    var idx = e.target.getAttribute('data-remove');
    if (idx === null) return;
    items.splice(Number(idx), 1);
    renderRows();
  });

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

  var printBtn = document.getElementById('print-labels-btn');
  var showPriceCb = document.getElementById('show-price');
  var sheet = document.getElementById('label-sheet');

  printBtn.addEventListener('click', function () {
    if (!items.length) {
      alert('Add at least one product to print.');
      return;
    }
    var showPrice = showPriceCb.checked;
    var html = '';
    items.forEach(function (it) {
      for (var i = 0; i < it.quantity; i++) {
        html += '<div class="barcode-label">' +
          '<div class="label-name">' + escapeHtml(it.name) + '</div>' +
          (showPrice ? '<div class="label-price">' + fmt(it.selling_price) + '</div>' : '') +
          '<svg data-barcode="' + escapeHtml(it.barcode) + '"></svg>' +
          '</div>';
      }
    });
    sheet.innerHTML = html;
    sheet.querySelectorAll('svg[data-barcode]').forEach(function (el) {
      try {
        JsBarcode(el, el.getAttribute('data-barcode'), { format: 'CODE128', displayValue: true, height: 35, fontSize: 11, margin: 2 });
      } catch (err) { /* invalid barcode value, skip */ }
    });
    window.print();
  });

  renderRows();
})();
