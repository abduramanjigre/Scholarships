<?php
require_once __DIR__ . '/config_loader.php';
if (is_dev_mode()): ?>
<div class="alert alert-warning text-center rounded-0 mb-0 py-2" role="alert">
    <strong>Development mode — no login required.</strong>
</div>
<?php endif; ?>
