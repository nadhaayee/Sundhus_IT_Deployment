// Renders CODE128 barcodes into any <svg data-barcode="VALUE"> element on the page.
(function () {
  function render() {
    if (typeof JsBarcode === 'undefined') return;
    document.querySelectorAll('svg[data-barcode]').forEach(function (el) {
      var value = el.getAttribute('data-barcode');
      if (!value) return;
      try {
        JsBarcode(el, value, { format: 'CODE128', displayValue: true, height: 50, fontSize: 14, margin: 6 });
      } catch (e) { /* invalid value, ignore */ }
    });
  }
  document.addEventListener('DOMContentLoaded', render);
  document.addEventListener('modal:shown', render);
})();
