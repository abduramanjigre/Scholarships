<?php
/** Upload helper (FR-IMP-02). Files are stored outside public/ with random names, parsed, then deleted. */
function upload_import_files(array $files): array
{
    $maxBytes = 5 * 1024 * 1024; // 5 MiB per file
    $maxFiles = 10;
    $allowed = ['csv', 'xlsx'];
    $store = dirname(__DIR__) . '/storage/imports';
    if (!is_dir($store) && !mkdir($store, 0700, true) && !is_dir($store)) {
        throw new RuntimeException('Unable to create the private import directory.');
    }
    $results = [];
    $names = $files['name'] ?? [];
    if (!is_array($names) || count($names) === 0) {
        return [['name' => '(none)', 'status' => 'Error', 'reason' => 'No files selected.']];
    }
    if (count($names) > $maxFiles) {
        return [['name' => '(upload)', 'status' => 'Error', 'reason' => 'Select at most 10 files.']];
    }
    foreach ($names as $i => $name) {
        $display = basename((string) $name);
        $err = $files['error'][$i] ?? UPLOAD_ERR_NO_FILE;
        $size = (int) ($files['size'][$i] ?? 0);
        $tmp = $files['tmp_name'][$i] ?? '';
        $ext = strtolower(pathinfo($display, PATHINFO_EXTENSION));
        $reason = null;
        if ($err !== UPLOAD_ERR_OK) {
            $reason = $err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE
                ? 'File exceeds the server upload limit.' : 'Upload failed (code ' . $err . ').';
        } elseif (!in_array($ext, $allowed, true)) {
            $reason = 'Only .csv and .xlsx files are allowed.';
        } elseif ($size <= 0 || $size > $maxBytes) {
            $reason = 'File must be nonempty and no larger than 5 MB.';
        } elseif (!is_uploaded_file($tmp)) {
            $reason = 'Invalid uploaded file.';
        } else {
            $fh = fopen($tmp, 'rb');
            $prefix = $fh ? fread($fh, 8) : false;
            if ($fh) fclose($fh);
            if ($ext === 'xlsx' && (!is_string($prefix) || !str_starts_with($prefix, "PK\x03\x04"))) {
                $reason = 'Invalid XLSX file format.';
            } elseif ($ext === 'csv' && (!is_string($prefix) || str_contains($prefix, "\0"))) {
                $reason = 'Invalid CSV file format.';
            }
        }
        if ($reason !== null) {
            $results[] = ['name' => $display, 'status' => 'Error', 'reason' => $reason];
            continue;
        }
        $storedName = bin2hex(random_bytes(16)) . '.' . $ext;
        $path = $store . '/' . $storedName;
        if (!move_uploaded_file($tmp, $path)) {
            $results[] = ['name' => $display, 'status' => 'Error', 'reason' => 'Could not store uploaded file.'];
            continue;
        }
        chmod($path, 0600);
        $results[] = [
            'name' => $display,
            'status' => 'Uploaded',
            'reason' => 'File received. Ready for validation.',
            'stored_name' => $storedName,
        ];
    }
    return $results;
}
