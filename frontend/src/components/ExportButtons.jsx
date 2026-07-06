import { useState } from 'react';
import { Download, Image as ImageIcon, Printer, Loader2 } from 'lucide-react';

const A4_WIDTH_MM = 210;
const A4_HEIGHT_MM = 297;

export default function ExportButtons({ targetRef, filename }) {
  const [busy, setBusy] = useState(false);

  // Report/data tables use overflow-x-auto so they scroll on screen, but that same
  // CSS overflow would clip the export to whatever was visible. Temporarily expand
  // any such containers inside the export target so the full width is captured.
  const withExpandedOverflow = (el, fn) => {
    const affected = [];
    el.querySelectorAll('*').forEach((node) => {
      const style = getComputedStyle(node);
      if (['auto', 'scroll'].includes(style.overflowX) || ['auto', 'scroll'].includes(style.overflowY)) {
        affected.push([node, node.style.overflow]);
        node.style.overflow = 'visible';
      }
    });
    return fn().finally(() => {
      affected.forEach(([node, overflow]) => {
        node.style.overflow = overflow;
      });
    });
  };

  // html2canvas/jsPDF are only needed when a user actually exports, so they're
  // code-split out of the main bundle via dynamic import rather than loaded upfront.
  const renderCanvas = async () => {
    const { default: html2canvas } = await import('html2canvas');
    const el = targetRef.current;
    return withExpandedOverflow(el, () => html2canvas(el, {
      scale: 2,
      useCORS: true,
      backgroundColor: '#ffffff',
      // Without these, html2canvas captures relative to the current window scroll
      // position, which crops/shifts the snapshot on any document taller than the
      // viewport (invoices, quotations, reports) unless the page happens to be
      // scrolled to the very top when the user clicks export.
      scrollX: -window.scrollX,
      scrollY: -window.scrollY,
      windowWidth: document.documentElement.scrollWidth,
      windowHeight: document.documentElement.scrollHeight,
    }));
  };

  const exportPng = async () => {
    setBusy(true);
    try {
      const canvas = await renderCanvas();
      const link = document.createElement('a');
      link.download = `${filename}.png`;
      link.href = canvas.toDataURL('image/png');
      link.click();
    } finally {
      setBusy(false);
    }
  };

  const exportPdf = async () => {
    setBusy(true);
    try {
      const [canvas, { default: jsPDF }] = await Promise.all([renderCanvas(), import('jspdf')]);
      const imgData = canvas.toDataURL('image/png');

      // Fit the capture to standard A4 pages (by width), splitting across as
      // many pages as the content needs rather than one oversized custom page.
      const pdf = new jsPDF({ orientation: 'portrait', unit: 'mm', format: 'a4' });
      const imgWidthMm = A4_WIDTH_MM;
      const imgHeightMm = (canvas.height * imgWidthMm) / canvas.width;

      let heightLeft = imgHeightMm;
      let position = 0;

      pdf.addImage(imgData, 'PNG', 0, position, imgWidthMm, imgHeightMm);
      heightLeft -= A4_HEIGHT_MM;

      while (heightLeft > 0) {
        position -= A4_HEIGHT_MM;
        pdf.addPage();
        pdf.addImage(imgData, 'PNG', 0, position, imgWidthMm, imgHeightMm);
        heightLeft -= A4_HEIGHT_MM;
      }

      pdf.save(`${filename}.pdf`);
    } finally {
      setBusy(false);
    }
  };

  return (
    <div className="flex flex-wrap gap-2 no-print">
      <button
        onClick={() => window.print()}
        className="flex items-center gap-2 text-sm font-medium px-3 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50"
      >
        <Printer size={16} /> Print
      </button>
      <button
        onClick={exportPng}
        disabled={busy}
        className="flex items-center gap-2 text-sm font-medium px-3 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 disabled:opacity-60"
      >
        {busy ? <Loader2 size={16} className="animate-spin" /> : <ImageIcon size={16} />} PNG
      </button>
      <button
        onClick={exportPdf}
        disabled={busy}
        className="flex items-center gap-2 text-sm font-medium px-3 py-2 bg-brand-600 text-white rounded-lg hover:bg-brand-700 disabled:opacity-60"
      >
        {busy ? <Loader2 size={16} className="animate-spin" /> : <Download size={16} />} PDF
      </button>
    </div>
  );
}
