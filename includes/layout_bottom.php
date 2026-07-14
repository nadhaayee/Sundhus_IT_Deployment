    </main>
  </div>
</div>
<script src="/assets/js/sidebar.js"></script>
<script src="/assets/js/modal.js"></script>
<script src="/assets/js/global_search.js"></script>
<script src="/assets/js/notifications.js"></script>
<?php if (!empty($extraScripts)): foreach ($extraScripts as $src): ?>
<script src="<?= e($src) ?>"></script>
<?php endforeach; endif; ?>
</body>
</html>
