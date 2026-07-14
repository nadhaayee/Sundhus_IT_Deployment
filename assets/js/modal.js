// Generic modal open/close + "edit" population from data-* attributes already rendered
// server-side in a table row, so opening an edit form needs no AJAX round-trip.
(function () {
  document.addEventListener('click', function (e) {
    var opener = e.target.closest('[data-modal-open]');
    if (opener) {
      var modal = document.getElementById(opener.getAttribute('data-modal-open'));
      if (!modal) return;
      if (opener.hasAttribute('data-fill')) {
        var form = modal.querySelector('form');
        if (form) {
          Array.from(opener.attributes).forEach(function (attr) {
            if (attr.name.indexOf('data-field-') === 0) {
              var field = attr.name.replace('data-field-', '');
              var input = form.querySelector('[name="' + field + '"]');
              if (input) {
                if (input.type === 'checkbox') {
                  input.checked = attr.value === '1' || attr.value === 'true';
                } else {
                  input.value = attr.value;
                }
              }
            }
          });
        }
      }
      modal.classList.remove('hidden');
      document.dispatchEvent(new CustomEvent('modal:shown', { detail: { modal: modal } }));
      return;
    }
    var closer = e.target.closest('[data-modal-close]');
    if (closer) {
      var overlay = closer.closest('.modal-overlay');
      if (overlay) overlay.classList.add('hidden');
    }
  });
})();
