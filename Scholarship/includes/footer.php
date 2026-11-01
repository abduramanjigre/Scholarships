<?php
/*
 * Shared footer. Pages may set before including:
 *   $useDataTables  bool    load DataTables JS
 *   $pageScript     string  inline JS (without <script> tags), runs after jQuery loads
 */
$useDataTables = $useDataTables ?? false;
$pageScript = $pageScript ?? '';
?>
<footer class="site-footer py-4 mt-5">
    <div class="container text-center">
        <p class="fw-semibold mb-1">Pathways to Scholarships</p>
        <small>Scholarship information should be verified through the official scholarship provider.</small>
        <div class="mt-2"><small>&copy; <?= date('Y') ?> Pathways to Scholarships</small></div>
    </div>
</footer>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if ($useDataTables): ?>
<script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js"></script>
<script src="https://cdn.datatables.net/2.1.8/js/dataTables.bootstrap5.min.js"></script>
<?php endif; ?>
<script src="assets/site.js"></script>
<?php if (!empty($pageScriptFile)): ?>
<script src="<?= e($pageScriptFile) ?>"></script>
<?php endif; ?>
<?php if ($pageScript !== ''): ?>
<script>
<?= $pageScript ?>
</script>
<?php endif; ?>
</body>
</html>
