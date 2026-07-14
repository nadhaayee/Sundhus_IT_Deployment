// Typeahead search-select widgets for Customer/Supplier/Product pickers used in
// Sale/Purchase/Quotation forms. Markup convention: a container with [data-picker]
// (customer|supplier|product), a text input [data-picker-input], a results dropdown
// [data-picker-results], and — for select-mode pickers — a hidden value input
// [data-picker-value] plus a "selected" chip [data-picker-selected].
(function () {
  var RENDERERS = {
    customer: {
      label: function (r) { return r.name + (r.phone ? ' — ' + r.phone : ''); },
      row: function (r) { return '<div class="flex justify-between"><span>' + esc(r.name) + '</span><span class="text-gray-400 text-xs">' + esc(r.phone || '') + '</span></div>'; },
    },
    supplier: {
      label: function (r) { return r.name + (r.phone ? ' — ' + r.phone : ''); },
      row: function (r) { return '<div class="flex justify-between"><span>' + esc(r.name) + '</span><span class="text-gray-400 text-xs">' + esc(r.phone || '') + '</span></div>'; },
    },
    product: {
      label: function (r) { return r.name; },
      row: function (r) {
        var disabled = Number(r.stock_qty) <= 0;
        return '<div class="flex justify-between ' + (disabled ? 'opacity-40' : '') + '"><span>' + esc(r.name) +
          '</span><span class="text-gray-400 text-xs font-mono">' + esc(r.barcode || '') + ' · stock ' + r.stock_qty + '</span></div>';
      },
      disabled: function (r) { return Number(r.stock_qty) <= 0; },
    },
  };

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  function initPicker(container) {
    var type = container.getAttribute('data-picker');
    var renderer = RENDERERS[type];
    if (!renderer) return;
    var mode = container.getAttribute('data-mode') || 'select';
    var searchUrl = container.getAttribute('data-search-url');
    var input = container.querySelector('[data-picker-input]');
    var results = container.querySelector('[data-picker-results]');
    var valueInput = container.querySelector('[data-picker-value]');
    var selectedBox = container.querySelector('[data-picker-selected]');
    var selectedText = container.querySelector('[data-picker-selected-text]');
    var clearBtn = container.querySelector('[data-picker-clear]');
    var timer = null;

    function select(row) {
      if (mode === 'add') {
        container.dispatchEvent(new CustomEvent('picker:add', { detail: row, bubbles: true }));
        input.value = '';
        results.classList.add('hidden');
        return;
      }
      if (valueInput) valueInput.value = row.id;
      if (selectedText) selectedText.textContent = renderer.label(row);
      if (selectedBox) selectedBox.classList.remove('hidden');
      container.querySelector('[data-picker-search-wrap]').classList.add('hidden');
      results.classList.add('hidden');
      input.value = '';
    }

    function search(term) {
      fetch(searchUrl + '?search=' + encodeURIComponent(term)).then(function (r) { return r.json(); }).then(function (rows) {
        if (!rows.length) {
          results.innerHTML = '<div class="px-3 py-2 text-sm text-gray-400">No matches found.</div>';
        } else {
          results.innerHTML = rows.map(function (r) {
            var disabled = renderer.disabled && renderer.disabled(r);
            return '<button type="button" data-row=\'' + JSON.stringify(r).replace(/'/g, '&#39;') + '\'' +
              (disabled ? ' disabled' : '') +
              ' class="w-full text-left px-3 py-2 text-sm hover:bg-gray-50 border-b last:border-0 ' + (disabled ? 'cursor-not-allowed' : '') + '">' +
              renderer.row(r) + '</button>';
          }).join('');
        }
        results.classList.remove('hidden');
      });
    }

    if (input) {
      input.addEventListener('input', function () {
        var term = input.value.trim();
        clearTimeout(timer);
        if (!term) { results.classList.add('hidden'); return; }
        timer = setTimeout(function () { search(term); }, 200);
      });
    }

    results.addEventListener('click', function (e) {
      var btn = e.target.closest('button[data-row]');
      if (!btn || btn.disabled) return;
      select(JSON.parse(btn.getAttribute('data-row')));
    });

    if (clearBtn) {
      clearBtn.addEventListener('click', function () {
        if (valueInput) valueInput.value = '';
        selectedBox.classList.add('hidden');
        container.querySelector('[data-picker-search-wrap]').classList.remove('hidden');
      });
    }

    document.addEventListener('mousedown', function (e) {
      if (!container.contains(e.target)) results.classList.add('hidden');
    });

    // Quick "add new customer/product" inline widget (customer and product pickers). This is
    // deliberately a plain <div>, not a nested <form> — a <form> inside the page's outer
    // invoice/quotation/purchase <form> is invalid HTML, and browsers drop the inner tag,
    // leaving its submit button to submit the outer form instead. We POST via fetch and read
    // fields manually instead.
    var quickAddToggle = container.querySelector('[data-picker-quickadd-toggle]');
    var quickAddForm = container.querySelector('[data-picker-quickadd-form]');
    if (quickAddToggle && quickAddForm) {
      var quickAddSubmit = quickAddForm.querySelector('[data-picker-quickadd-submit]');
      quickAddToggle.addEventListener('click', function () {
        quickAddForm.classList.toggle('hidden');
      });
      quickAddSubmit.addEventListener('click', function () {
        var nameInput = quickAddForm.querySelector('[name="name"]');
        if (!nameInput.value.trim()) { nameInput.focus(); return; }
        var formData = new FormData();
        quickAddForm.querySelectorAll('[name]').forEach(function (field) {
          formData.append(field.name, field.value);
        });
        fetch(quickAddForm.getAttribute('data-action'), { method: 'POST', body: formData })
          .then(function (r) { return r.json(); })
          .then(function (row) {
            if (row.error) { alert(row.error); return; }
            select(row);
            quickAddForm.querySelectorAll('input[type="text"], input[type="number"]').forEach(function (field) { field.value = ''; });
            quickAddForm.classList.add('hidden');
          });
      });
    }
  }

  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-picker]').forEach(initPicker);
  });
})();
