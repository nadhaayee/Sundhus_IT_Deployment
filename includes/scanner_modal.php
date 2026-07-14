<div id="barcode-scanner-modal" class="modal-overlay hidden">
  <div class="modal-panel max-w-md mt-16">
    <div class="flex items-center justify-between px-4 py-3 border-b">
      <div class="font-medium">Scan Barcode</div>
      <button type="button" data-scanner-close class="p-1 rounded hover:bg-gray-100"><?= icon('x', 'w-4 h-4') ?></button>
    </div>
    <div class="p-4">
      <div id="barcode-scanner-region"></div>
      <div id="barcode-scanner-error" class="hidden mt-2 text-sm text-red-600"></div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script src="<?= e(url('/assets/js/scanner.js')) ?>"></script>
