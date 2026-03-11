<?php
require_once __DIR__ . '/../src/bootstrap.php';
require_auth();

$action = $_REQUEST['action'] ?? 'list';
$user = current_user();
$userId = $user['id'];

switch ($action) {
    case 'add':
        require_post();
        $type = $_POST['type'] ?? '';
        $amount = (float) ($_POST['amount'] ?? 0);
        if (!in_array($type, ['credit', 'debit'], true)) {
            fail('Type must be credit or debit', 422);
        }
        if ($amount <= 0) {
            fail('Amount must be greater than zero', 422);
        }
        $txDate = to_date($_POST['tx_date'] ?? 'now');
        if (!is_valid_date($txDate)) {
            fail('Invalid date format (use YYYY-MM-DD)', 422);
        }
        $data = [
            'type' => $type,
            'amount' => $amount,
            'category' => substr(sanitize_text($_POST['category'] ?? 'General'), 0, 80),
            'note' => substr(sanitize_text($_POST['note'] ?? ''), 0, 255),
            'tx_date' => $txDate,
            'payment_mode' => substr(sanitize_text($_POST['payment_mode'] ?? 'cash'), 0, 40),
            'counterparty' => substr(sanitize_text($_POST['counterparty'] ?? ''), 0, 120),
        ];
        $id = create_transaction($userId, $data);
        json_response(['message' => 'Transaction added', 'id' => $id]);

    case 'update':
        require_post();
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            fail('Invalid transaction id', 422);
        }
        $type = $_POST['type'] ?? '';
        $amount = (float) ($_POST['amount'] ?? 0);
        if (!in_array($type, ['credit', 'debit'], true)) {
            fail('Type must be credit or debit', 422);
        }
        if ($amount <= 0) {
            fail('Amount must be greater than zero', 422);
        }
        $txDate = to_date($_POST['tx_date'] ?? 'now');
        if (!is_valid_date($txDate)) {
            fail('Invalid date format (use YYYY-MM-DD)', 422);
        }
        $data = [
            'type' => $type,
            'amount' => $amount,
            'category' => substr(sanitize_text($_POST['category'] ?? 'General'), 0, 80),
            'note' => substr(sanitize_text($_POST['note'] ?? ''), 0, 255),
            'tx_date' => $txDate,
            'payment_mode' => substr(sanitize_text($_POST['payment_mode'] ?? 'cash'), 0, 40),
            'counterparty' => substr(sanitize_text($_POST['counterparty'] ?? ''), 0, 120),
        ];
        update_transaction($userId, $id, $data);
        json_response(['message' => 'Transaction updated']);

    case 'delete':
        require_post();
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            fail('Invalid transaction id', 422);
        }
        delete_transaction($userId, $id);
        json_response(['message' => 'Transaction deleted']);

    case 'list':
        $filters = [
            'from' => (isset($_GET['from']) && is_valid_date($_GET['from'])) ? $_GET['from'] : null,
            'to' => (isset($_GET['to']) && is_valid_date($_GET['to'])) ? $_GET['to'] : null,
            'type' => $_GET['type'] ?? null,
            'search' => substr(sanitize_text($_GET['search'] ?? ''), 0, 120),
        ];
        $rows = fetch_transactions($userId, $filters);
        json_response(['data' => $rows]);

    case 'summary':
        $period = $_GET['period'] ?? 'daily';
        $data = summary_by_period($userId, $period);
        json_response(['data' => $data]);

    case 'totals':
        json_response(totals($userId));

    default:
        json_response(['error' => 'Unknown action'], 400);
}
