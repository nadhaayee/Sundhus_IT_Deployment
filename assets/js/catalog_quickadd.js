// Generic "+" quick-add for lookup <select> fields (Category, Brand, ...). Uses event
// delegation and DOM-relative lookups (closest/querySelector scoped to the enclosing
// [data-quickadd-group]) rather than element ids, since this markup can be duplicated many
// times on one page (e.g. once per product row's edit modal on products.php).
(function () {
  document.addEventListener('click', function (e) {
    var toggle = e.target.closest('[data-quickadd-toggle]');
    if (toggle) {
      var group = toggle.closest('[data-quickadd-group]');
      group.querySelector('[data-quickadd-panel]').classList.toggle('hidden');
      return;
    }

    var submit = e.target.closest('[data-quickadd-submit]');
    if (!submit) return;
    var panel = submit.closest('[data-quickadd-panel]');
    var group2 = submit.closest('[data-quickadd-group]');
    var input = panel.querySelector('[data-quickadd-name]');
    var name = input.value.trim();
    if (!name) { input.focus(); return; }

    var body = new FormData();
    body.append('name', name);
    body.append('csrf_token', panel.querySelector('[data-quickadd-csrf]').value);
    fetch(panel.getAttribute('data-quickadd-url'), { method: 'POST', body: body })
      .then(function (r) { return r.json(); })
      .then(function (row) {
        if (row.error) { alert(row.error); return; }
        var select = group2.querySelector('[data-quickadd-select]');
        var opt = document.createElement('option');
        opt.value = row.id;
        opt.textContent = row.name;
        opt.selected = true;
        select.appendChild(opt);
        input.value = '';
        panel.classList.add('hidden');
      });
  });
})();
