<?php
/* Renders one-time messages set with flash(). Include inside <main>. */
foreach (take_flashes() as $flashItem): ?>
<div class="alert alert-<?= e($flashItem['type']) ?> alert-dismissible fade show" role="<?= $flashItem['type'] === 'danger' ? 'alert' : 'status' ?>">
    <?= e($flashItem['message']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endforeach; ?>
