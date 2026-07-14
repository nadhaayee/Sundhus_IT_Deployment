// Generic camera barcode scanner, wired to any button with data-open-scanner="<input id>".
// Requires a #barcode-scanner-modal with a #barcode-scanner-region div (see scanner_modal.php).
(function () {
  var modal = document.getElementById('barcode-scanner-modal');
  if (!modal) return;
  var regionId = 'barcode-scanner-region';
  var html5Qrcode = null;
  var targetInput = null;
  var errorBox = document.getElementById('barcode-scanner-error');

  function start() {
    if (typeof Html5Qrcode === 'undefined') return;
    html5Qrcode = new Html5Qrcode(regionId);
    html5Qrcode.start(
      { facingMode: 'environment' },
      { fps: 10, qrbox: { width: 250, height: 150 } },
      function (decodedText) {
        stop();
        modal.classList.add('hidden');
        if (targetInput) {
          targetInput.dispatchEvent(new CustomEvent('barcode:scanned', { detail: decodedText, bubbles: true }));
          targetInput.value = decodedText;
          targetInput.dispatchEvent(new Event('input', { bubbles: true }));
          targetInput.dispatchEvent(new Event('change', { bubbles: true }));
          if (targetInput.dataset.scanSubmit === 'true') {
            var form = targetInput.closest('form');
            if (form) form.submit();
          }
        }
      },
      function () { /* per-frame decode failure, ignore */ }
    ).catch(function () {
      if (errorBox) {
        errorBox.textContent = 'Could not access the camera. Check permissions and try again.';
        errorBox.classList.remove('hidden');
      }
    });
  }

  function stop() {
    if (html5Qrcode) {
      html5Qrcode.stop().then(function () { html5Qrcode.clear(); }).catch(function () {});
      html5Qrcode = null;
    }
  }

  document.addEventListener('click', function (e) {
    var opener = e.target.closest('[data-open-scanner]');
    if (opener) {
      targetInput = document.getElementById(opener.getAttribute('data-open-scanner'));
      if (errorBox) errorBox.classList.add('hidden');
      modal.classList.remove('hidden');
      start();
      return;
    }
    if (e.target.closest('[data-scanner-close]')) {
      stop();
      modal.classList.add('hidden');
    }
  });
})();
