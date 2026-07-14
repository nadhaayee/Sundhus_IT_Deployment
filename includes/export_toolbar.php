<?php // Expects $exportTarget (CSS selector of the printable section) and $exportFilename. ?>
<div data-export-toolbar data-export-target="<?= e($exportTarget) ?>" data-export-filename="<?= e($exportFilename) ?>" class="no-print flex items-center gap-2 mb-4">
  <button type="button" data-export="print" class="flex items-center gap-2 px-3 py-2 border rounded-lg text-sm hover:bg-gray-50"><?= icon('printer', 'w-4 h-4') ?> Print</button>
  <button type="button" data-export="png" class="flex items-center gap-2 px-3 py-2 border rounded-lg text-sm hover:bg-gray-50"><?= icon('image', 'w-4 h-4') ?> PNG</button>
  <button type="button" data-export="pdf" class="flex items-center gap-2 px-3 py-2 border rounded-lg text-sm hover:bg-gray-50"><?= icon('download', 'w-4 h-4') ?> PDF</button>
</div>
<script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.2/dist/jspdf.umd.min.js"></script>
<script src="<?= e(url('/assets/js/export.js')) ?>"></script>
