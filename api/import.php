<?php
require_once __DIR__ . '/../src/bootstrap.php';
require_auth();
require_post();

if (empty($_FILES['file'])) {
    json_response(['error' => 'No file uploaded'], 400);
}

$file = $_FILES['file'];
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$target = __DIR__ . '/../storage/imports/' . uniqid('import_', true) . '.' . $ext;

if ($file['error'] !== UPLOAD_ERR_OK) {
    fail('Upload failed with code ' . $file['error'], 400);
}
if ($file['size'] > 2 * 1024 * 1024) { // 2MB limit
    fail('File too large (max 2MB)', 413);
}
if (!in_array($ext, ['csv', 'xls', 'xlsx'], true)) {
    fail('Only CSV, XLS, XLSX allowed', 415);
}

if (!move_uploaded_file($file['tmp_name'], $target)) {
    json_response(['error' => 'Failed to store upload'], 500);
}

$user = current_user();
$userId = $user['id'];

if ($ext === 'csv') {
    $result = import_rows($userId, $target);
    json_response($result);
}

if (in_array($ext, ['xlsx', 'xls'], true)) {
    if (!class_exists(\PhpOffice\PhpSpreadsheet\IOFactory::class)) {
        json_response(['error' => 'Excel import requires phpoffice/phpspreadsheet. Install with composer.'], 501);
    }
    $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($target);
    $sheet = $spreadsheet->getActiveSheet();
    $rows = $sheet->toArray(null, true, true, true);
    $header = array_shift($rows);
    $header = array_map('strtolower', $header);
    $imported = 0;
    foreach ($rows as $row) {
        $data = array_combine($header, array_values($row));
        if (!$data || !isset($data['type'], $data['amount'])) {
            continue;
        }
        $data['type'] = strtolower(trim($data['type']));
        if (!in_array($data['type'], ['credit', 'debit'], true)) {
            continue;
        }
        create_transaction($userId, [
            'type' => $data['type'],
            'amount' => (float) $data['amount'],
            'category' => $data['category'] ?? 'Imported',
            'note' => $data['note'] ?? '',
            'tx_date' => to_date($data['tx_date'] ?? 'now'),
            'payment_mode' => $data['payment_mode'] ?? 'cash',
            'counterparty' => $data['counterparty'] ?? '',
        ]);
        $imported++;
    }
    json_response(['success' => true, 'imported' => $imported]);
}

json_response(['error' => 'Unsupported file type'], 415);
