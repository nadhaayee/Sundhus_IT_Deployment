    </main>
  </div>
</div>
<script src="<?= e(url('/assets/js/sidebar.js')) ?>"></script>
<script src="<?= e(url('/assets/js/modal.js')) ?>"></script>
<script src="<?= e(url('/assets/js/global_search.js')) ?>"></script>
<script src="<?= e(url('/assets/js/notifications.js')) ?>"></script>
<?php if (!empty($extraScripts)): foreach ($extraScripts as $src): ?>
<script src="<?= e(url($src)) ?>"></script>
<?php endforeach; endif; ?>
</body>
</html>
