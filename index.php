<?php
require_once __DIR__ . '/src/bootstrap.php';
start_session_if_needed();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
$user = current_user();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>PocketLedger Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/app.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom">
    <div class="container-fluid">
        <a class="navbar-brand" href="#"><strong>PocketLedger</strong></a>
        <div class="d-flex align-items-center gap-3">
            <span class="text-muted">Hi, <?= htmlspecialchars($user['name'] ?? 'User') ?></span>
            <button id="btn-logout" class="btn btn-outline-secondary btn-sm">Logout</button>
        </div>
    </div>
    <div class="container">
        <small class="text-muted">Track credit, debit, savings & expenses with quick analytics.</small>
    </div>
</nav>

<div class="container py-4">
    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="card card-metric p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted">Total Credit</div>
                        <div class="fs-4 fw-bold text-success" id="metric-credit">0.00</div>
                    </div>
                    <span class="badge bg-success">IN</span>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-metric p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted">Total Debit</div>
                        <div class="fs-4 fw-bold text-danger" id="metric-debit">0.00</div>
                    </div>
                    <span class="badge bg-danger">OUT</span>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-metric p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted">Savings (Net)</div>
                        <div class="fs-4 fw-bold text-primary" id="metric-savings">0.00</div>
                    </div>
                    <span class="badge bg-primary">NET</span>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <strong>Analytics</strong>
                        <div class="text-muted small">Daily, weekly, monthly or yearly</div>
                    </div>
                    <select id="chart-period" class="form-select form-select-sm w-auto">
                        <option value="daily">Daily</option>
                        <option value="weekly">Weekly</option>
                        <option value="monthly" selected>Monthly</option>
                        <option value="yearly">Yearly</option>
                    </select>
                </div>
                <div class="card-body chart-container">
                    <canvas id="chart" height="280"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header"><strong>Add Transaction</strong></div>
                <div class="card-body">
                    <form id="form-add">
                        <div class="row g-2 mb-3">
                            <div class="col-5">
                                <label class="form-label">Type</label>
                                <select class="form-select" name="type" required>
                                    <option value="credit">Credit</option>
                                    <option value="debit">Debit</option>
                                </select>
                            </div>
                            <div class="col-7">
                                <label class="form-label">Amount</label>
                                <input type="number" step="0.01" min="0.01" class="form-control" name="amount" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Date</label>
                            <input type="date" class="form-control" name="tx_date" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Category</label>
                            <input type="text" class="form-control" name="category" placeholder="Groceries, Rent, Salary..." maxlength="80">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Counterparty</label>
                            <input type="text" class="form-control" name="counterparty" placeholder="Client / Shop / Bank" maxlength="120">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Payment Mode</label>
                            <input type="text" class="form-control" name="payment_mode" placeholder="UPI / Cash / Card" maxlength="40">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Note</label>
                            <textarea class="form-control" name="note" rows="2" maxlength="255"></textarea>
                        </div>
                        <button class="btn btn-primary w-100">Save Transaction</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="card mt-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <strong>Transactions</strong>
            <div class="d-flex gap-2 align-items-center" id="filters">
                <input type="date" id="filter-from" class="form-control form-control-sm" placeholder="From">
                <input type="date" id="filter-to" class="form-control form-control-sm" placeholder="To">
                <select id="filter-type" class="form-select form-select-sm">
                    <option value="">All</option>
                    <option value="credit">Credit</option>
                    <option value="debit">Debit</option>
                </select>
                <input type="search" id="filter-search" class="form-control form-control-sm" placeholder="Search">
                <button class="btn btn-outline-success btn-sm" id="btn-export-excel">Export Excel</button>
                <button class="btn btn-outline-danger btn-sm" id="btn-export-pdf">Export PDF</button>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped align-middle">
                    <thead>
                    <tr>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Amount (₹)</th>
                        <th>Category</th>
                        <th>Note</th>
                        <th>Payment</th>
                        <th>Counterparty</th>
                        <th>Actions</th>
                    </tr>
                    </thead>
                    <tbody id="tx-table-body"></tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card mt-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <strong>Import from CSV / Excel</strong>
            <div class="d-flex align-items-center gap-3">
                <small class="text-muted">Columns: tx_date, type, amount, category, note, payment_mode, counterparty</small>
                <a class="btn btn-sm btn-outline-primary" href="assets/import-sample.csv" download>Download sample CSV</a>
            </div>
        </div>
        <div class="card-body">
            <form id="form-import" class="d-flex align-items-center gap-3">
                <input type="file" name="file" accept=".csv,.xlsx,.xls" class="form-control" required>
                <button class="btn btn-secondary">Upload &amp; Import</button>
            </form>
        </div>
    </div>
</div>

<!-- Edit modal -->
<div class="modal fade" id="modal-edit" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form id="form-edit">
        <div class="modal-header">
          <h5 class="modal-title">Edit Transaction</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
            <input type="hidden" name="id" id="edit-id">
            <div class="row g-2 mb-3">
                <div class="col-5">
                    <label class="form-label">Type</label>
                    <select class="form-select" name="type" id="edit-type" required>
                        <option value="credit">Credit</option>
                        <option value="debit">Debit</option>
                    </select>
                </div>
                <div class="col-7">
                    <label class="form-label">Amount</label>
                    <input type="number" step="0.01" min="0.01" class="form-control" name="amount" id="edit-amount" required>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">Date</label>
                <input type="date" class="form-control" name="tx_date" id="edit-date" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Category</label>
                <input type="text" class="form-control" name="category" id="edit-category" maxlength="80">
            </div>
            <div class="mb-3">
                <label class="form-label">Counterparty</label>
                <input type="text" class="form-control" name="counterparty" id="edit-counterparty" maxlength="120">
            </div>
            <div class="mb-3">
                <label class="form-label">Payment Mode</label>
                <input type="text" class="form-control" name="payment_mode" id="edit-payment" maxlength="40">
            </div>
            <div class="mb-3">
                <label class="form-label">Note</label>
                <textarea class="form-control" name="note" id="edit-note" rows="2" maxlength="255"></textarea>
            </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button class="btn btn-primary">Save changes</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="assets/js/app.js?v=3"></script>
</body>
</html>
