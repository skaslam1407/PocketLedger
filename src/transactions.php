<?php

function create_transaction(int $userId, array $data): int
{
    $stmt = db()->prepare('INSERT INTO transactions 
        (user_id, type, amount, category, note, tx_date, payment_mode, counterparty, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())');
    $stmt->execute([
        $userId,
        $data['type'],
        $data['amount'],
        $data['category'] ?? 'General',
        $data['note'] ?? '',
        $data['tx_date'],
        $data['payment_mode'] ?? 'cash',
        $data['counterparty'] ?? '',
    ]);
    return (int) db()->lastInsertId();
}

function fetch_transactions(int $userId, array $filters = []): array
{
    $sql = 'SELECT id, type, amount, category, note, tx_date, payment_mode, counterparty, created_at
            FROM transactions WHERE user_id = :uid';
    $params = ['uid' => $userId];

    if (!empty($filters['from']) && is_valid_date($filters['from'])) {
        $sql .= ' AND tx_date >= :from';
        $params['from'] = $filters['from'];
    }
    if (!empty($filters['to']) && is_valid_date($filters['to'])) {
        $sql .= ' AND tx_date <= :to';
        $params['to'] = $filters['to'];
    }
    if (!empty($filters['type']) && in_array($filters['type'], ['credit', 'debit'], true)) {
        $sql .= ' AND type = :type';
        $params['type'] = $filters['type'];
    }
    if (!empty($filters['search'])) {
        $sql .= ' AND (note LIKE :search OR category LIKE :search OR counterparty LIKE :search)';
        $params['search'] = '%' . $filters['search'] . '%';
    }

    $sql .= ' ORDER BY tx_date DESC, id DESC';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function update_transaction(int $userId, int $id, array $data): bool
{
    $stmt = db()->prepare('UPDATE transactions SET type=?, amount=?, category=?, note=?, tx_date=?, payment_mode=?, counterparty=?, updated_at=NOW()
                           WHERE id=? AND user_id=?');
    return $stmt->execute([
        $data['type'],
        $data['amount'],
        $data['category'] ?? 'General',
        $data['note'] ?? '',
        $data['tx_date'],
        $data['payment_mode'] ?? 'cash',
        $data['counterparty'] ?? '',
        $id,
        $userId,
    ]);
}

function delete_transaction(int $userId, int $id): bool
{
    $stmt = db()->prepare('DELETE FROM transactions WHERE id = ? AND user_id = ?');
    return $stmt->execute([$id, $userId]);
}

function summary_by_period(int $userId, string $period = 'daily'): array
{
    // period: daily|weekly|monthly|yearly
    $groupExpr = match ($period) {
        'weekly' => 'YEARWEEK(tx_date, 1)',
        'monthly' => 'DATE_FORMAT(tx_date, "%Y-%m")',
        'yearly' => 'YEAR(tx_date)',
        default => 'tx_date',
    };
    $stmt = db()->prepare("
        SELECT $groupExpr as label,
               SUM(CASE WHEN type='credit' THEN amount ELSE 0 END) as credit,
               SUM(CASE WHEN type='debit' THEN amount ELSE 0 END) as debit,
               SUM(CASE WHEN type='credit' THEN amount ELSE -amount END) as savings
        FROM transactions
        WHERE user_id = ?
        GROUP BY label
        ORDER BY label ASC
    ");
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function totals(int $userId): array
{
    $stmt = db()->prepare("
        SELECT 
            SUM(CASE WHEN type='credit' THEN amount ELSE 0 END) as credit,
            SUM(CASE WHEN type='debit' THEN amount ELSE 0 END) as debit,
            SUM(CASE WHEN type='credit' THEN amount ELSE -amount END) as savings
        FROM transactions WHERE user_id = ?");
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    return [
        'credit' => (float) ($row['credit'] ?? 0),
        'debit' => (float) ($row['debit'] ?? 0),
        'savings' => (float) ($row['savings'] ?? 0),
    ];
}

function import_rows(int $userId, string $filepath): array
{
    $handle = fopen($filepath, 'r');
    if (!$handle) {
        return ['success' => false, 'message' => 'Unable to read file'];
    }
    $header = fgetcsv($handle);
    $required = ['tx_date', 'type', 'amount'];
    $count = 0;
    while (($row = fgetcsv($handle)) !== false) {
        $data = array_combine($header, $row);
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
        $count++;
    }
    fclose($handle);
    return ['success' => true, 'imported' => $count];
}
