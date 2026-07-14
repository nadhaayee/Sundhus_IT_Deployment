<?php
// Document header shared by the "new" (data-entry) pages, matching the printed view pages'
// header block. Expects $settings (app_settings()), $docTitle, optional $docNumberLabel.
?>
<div class="flex justify-between items-start mb-6 pb-4 border-b">
  <div>
    <?php if (!empty($settings['logo_path'])): ?><img src="<?= e(url($settings['logo_path'])) ?>" class="h-12 mb-2"><?php endif; ?>
    <div class="font-semibold text-lg"><?= e($settings['company_name'] ?? 'Sundhus IT') ?></div>
    <div class="text-sm text-gray-500"><?= e($settings['address'] ?? '') ?></div>
    <div class="text-sm text-gray-500"><?= e($settings['phone'] ?? '') ?></div>
  </div>
  <div class="text-right">
    <div class="text-xl font-bold text-red-700"><?= e($docTitle) ?></div>
    <div class="text-sm text-gray-500 italic"><?= e($docNumberLabel ?? 'Assigned automatically on save') ?></div>
    <div class="text-sm text-gray-500"><?= e(format_datetime(date('Y-m-d H:i:s'))) ?></div>
  </div>
</div>
