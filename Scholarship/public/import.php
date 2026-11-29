<?php
require_once __DIR__ . '/../includes/app.php';
require_role(['Administrator', 'Super-admin']);

$pageTitle = 'Import Scholarships';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your session expired. Reload the page and try again.';
    } else {
        require_once __DIR__ . '/../includes/import_upload.php';
        require_once __DIR__ . '/../includes/import_pipeline.php';
        try {
            $_SESSION['last_import'] = import_stage(upload_import_files($_FILES['scholarship_files'] ?? []));
            header('Location: import_validation.php');
            exit;
        } catch (Throwable $e) {
            $errors[] = user_error_message($e);
        }
    }
}

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/nav.php';
require __DIR__ . '/../includes/dev_banner.php';
?>
<main id="main-content" class="container py-5" style="max-width: 850px">
    <h1>Import Scholarship Files</h1>
    <p class="text-muted">Upload up to 10 CSV or XLSX files (5 MB and 5,000 rows including the header per file). Rows go to a staging area first;
        nothing is added to the live list until you review the validation report and commit.</p>
    <?php foreach ($errors as $error): ?>
        <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
    <?php endforeach; ?>

    <div class="mb-4">
        <a class="btn btn-outline-primary" href="download_template.php">Download CSV Template (29 fields)</a>
    </div>

    <form method="post" enctype="multipart/form-data" class="card card-body" id="import-form">
        <?= csrf_field() ?>
        <label class="form-label" for="scholarship_files">Select scholarship files</label>
        <input class="form-control" id="scholarship_files" name="scholarship_files[]" type="file"
               accept=".csv,.xlsx" multiple required aria-describedby="files-help">
        <div class="form-text" id="files-help">Name files <code>LastName_FirstName.csv</code> or
            <code>LastName_FirstName.xlsx</code> so the contributing student is recorded.
            For a combined workbook, put all scholarship rows under one template header on the first worksheet.</div>
        <div class="invalid-feedback" id="files-error"></div>
        <button class="btn btn-primary mt-3" type="submit">Upload and Validate</button>
    </form>

    <p class="mt-4">
        <a href="import_validation.php">View last validation report</a> ·
        <a href="import_history.php">Import history</a>
    </p>
</main>
<?php
$pageScript = <<<'JS'
$('#import-form').on('submit', function (event) {
    const files = $('#scholarship_files')[0].files;
    let problem = '';
    if (!files.length) problem = 'Choose at least one file.';
    else if (files.length > 10) problem = 'Choose at most 10 files.';
    else {
        for (const f of files) {
            if (!/\.(csv|xlsx)$/i.test(f.name)) { problem = f.name + ': only .csv and .xlsx files are allowed.'; break; }
            if (f.size > 5 * 1024 * 1024) { problem = f.name + ': file is larger than 5 MB.'; break; }
        }
    }
    $('#scholarship_files').toggleClass('is-invalid', problem !== '');
    $('#files-error').text(problem);
    if (problem) event.preventDefault();
});
JS;
require __DIR__ . '/../includes/footer.php';
