<?php
require_once __DIR__ . '/../src/bootstrap.php';
require_auth();

$format = $_GET['format'] ?? 'excel';
$filters = [
    'from' => $_GET['from'] ?? null,
    'to' => $_GET['to'] ?? null,
    'type' => $_GET['type'] ?? null,
    'search' => $_GET['search'] ?? null,
];
$user = current_user();
$rows = fetch_transactions($user['id'], $filters);

$columns = ['Date', 'Type', 'Amount', 'Category', 'Note', 'Payment', 'Counterparty'];

if ($format === 'excel') {
    if (class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class)) {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray($columns, null, 'A1');
        $r = 2;
        foreach ($rows as $row) {
            $sheet->fromArray([
                $row['tx_date'],
                ucfirst($row['type']),
                $row['amount'],
                $row['category'],
                $row['note'],
                $row['payment_mode'],
                $row['counterparty'],
            ], null, 'A' . $r);
            $r++;
        }
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="transactions.xlsx"');
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }
    // Simple CSV fallback
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="transactions.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, $columns);
    foreach ($rows as $row) {
        fputcsv($out, [
            $row['tx_date'],
            $row['type'],
            $row['amount'],
            $row['category'],
            $row['note'],
            $row['payment_mode'],
            $row['counterparty'],
        ]);
    }
    fclose($out);
    exit;
}

if ($format === 'pdf') {
    if (!class_exists(\TCPDF::class)) {
        json_response(['error' => 'PDF export requires tecnickcom/tcpdf. Install with composer.'], 501);
    }
    $pdf = new \TCPDF();
    $pdf->AddPage();
    $html = '<h3>Transactions</h3><table border="1" cellpadding="4"><thead><tr>';
    foreach ($columns as $col) {
        $html .= '<th>' . htmlspecialchars($col) . '</th>';
    }
    $html .= '</tr></thead><tbody>';
    foreach ($rows as $row) {
        $html .= '<tr>';
        $html .= '<td>' . htmlspecialchars($row['tx_date']) . '</td>';
        $html .= '<td>' . htmlspecialchars($row['type']) . '</td>';
        $html .= '<td>' . htmlspecialchars($row['amount']) . '</td>';
        $html .= '<td>' . htmlspecialchars($row['category']) . '</td>';
        $html .= '<td>' . htmlspecialchars($row['note']) . '</td>';
        $html .= '<td>' . htmlspecialchars($row['payment_mode']) . '</td>';
        $html .= '<td>' . htmlspecialchars($row['counterparty']) . '</td>';
        $html .= '</tr>';
    }
    $html .= '</tbody></table>';
    $pdf->writeHTML($html);
    $pdf->Output('transactions.pdf', 'I');
    exit;
}

json_response(['error' => 'Unsupported format'], 400);
