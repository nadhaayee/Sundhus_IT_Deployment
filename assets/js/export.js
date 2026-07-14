// Print / PNG / PDF export toolbar. Buttons: [data-export="print|png|pdf"] with a shared
// [data-export-target] CSS selector (the printable section) and [data-export-filename].
(function () {
  var toolbar = document.querySelector('[data-export-toolbar]');
  if (!toolbar) return;
  var targetSelector = toolbar.getAttribute('data-export-target');
  var filename = toolbar.getAttribute('data-export-filename') || 'export';

  function withExpandedOverflow(el, fn) {
    var touched = [];
    el.querySelectorAll('*').forEach(function (node) {
      var style = getComputedStyle(node);
      if (style.overflowX === 'auto' || style.overflowX === 'scroll' || style.overflowY === 'auto' || style.overflowY === 'scroll') {
        touched.push([node, node.style.overflow]);
        node.style.overflow = 'visible';
      }
    });
    return Promise.resolve(fn()).finally(function () {
      touched.forEach(function (pair) { pair[0].style.overflow = pair[1]; });
    });
  }

  function renderCanvas(el) {
    return withExpandedOverflow(el, function () {
      return html2canvas(el, {
        scale: 2,
        useCORS: true,
        backgroundColor: '#fff',
        scrollX: -window.scrollX,
        scrollY: -window.scrollY,
        windowWidth: document.documentElement.scrollWidth,
        windowHeight: document.documentElement.scrollHeight,
      });
    });
  }

  toolbar.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-export]');
    if (!btn) return;
    var type = btn.getAttribute('data-export');
    var el = document.querySelector(targetSelector);

    if (type === 'print') {
      window.print();
      return;
    }
    if (type === 'png') {
      renderCanvas(el).then(function (canvas) {
        var a = document.createElement('a');
        a.href = canvas.toDataURL('image/png');
        a.download = filename + '.png';
        a.click();
      });
      return;
    }
    if (type === 'pdf') {
      renderCanvas(el).then(function (canvas) {
        var jsPDFCtor = window.jspdf.jsPDF;
        var pdf = new jsPDFCtor({ unit: 'mm', format: 'a4' });
        var pageWidth = 210, pageHeight = 297;
        var imgHeight = (canvas.height * pageWidth) / canvas.width;
        var img = canvas.toDataURL('image/png');
        var heightLeft = imgHeight;
        var position = 0;
        pdf.addImage(img, 'PNG', 0, position, pageWidth, imgHeight);
        heightLeft -= pageHeight;
        while (heightLeft > 0) {
          position = heightLeft - imgHeight;
          pdf.addPage();
          pdf.addImage(img, 'PNG', 0, position, pageWidth, imgHeight);
          heightLeft -= pageHeight;
        }
        pdf.save(filename + '.pdf');
      });
    }
  });
})();
