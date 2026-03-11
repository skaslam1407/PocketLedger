$(function () {
    const $tableBody = $('#tx-table-body');
    let chart;
    const txCache = {};
    const fmt = (n) => {
        const num = Number(n) || 0;
        return '₹ ' + num.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    };

    function fetchTotals() {
        $.getJSON('api/transactions.php', {action: 'totals'}, function (data) {
            $('#metric-credit').text(fmt(data.credit));
            $('#metric-debit').text(fmt(data.debit));
            $('#metric-savings').text(fmt(data.savings));
        });
    }

    function fetchList() {
        const params = {
            action: 'list',
            from: $('#filter-from').val(),
            to: $('#filter-to').val(),
            type: $('#filter-type').val(),
            search: $('#filter-search').val()
        };
        $.getJSON('api/transactions.php', params, function (resp) {
            $tableBody.empty();
            Object.keys(txCache).forEach(k => delete txCache[k]);
            resp.data.forEach(function (row) {
                txCache[row.id] = row;
                const badge = row.type === 'credit' ? 'success' : 'danger';
                $tableBody.append(
                    `<tr>
                        <td>${row.tx_date}</td>
                        <td><span class="badge bg-${badge}">${row.type}</span></td>
                        <td>${fmt(row.amount)}</td>
                        <td>${row.category}</td>
                        <td>${row.note}</td>
                        <td>${row.payment_mode}</td>
                        <td>${row.counterparty}</td>
                        <td class="text-nowrap">
                            <button class="btn btn-sm btn-outline-primary btn-edit" data-id="${row.id}">Edit</button>
                            <button class="btn btn-sm btn-outline-danger btn-delete" data-id="${row.id}">Delete</button>
                        </td>
                    </tr>`
                );
            });
        });
    }

    function fetchChart(period = 'monthly') {
        $.getJSON('api/transactions.php', {action: 'summary', period}, function (resp) {
            const labels = resp.data.map(r => r.label);
            const credits = resp.data.map(r => parseFloat(r.credit));
            const debits = resp.data.map(r => parseFloat(r.debit));
            const savings = resp.data.map(r => parseFloat(r.savings));
            const ctx = document.getElementById('chart').getContext('2d');
            if (chart) chart.destroy();
            chart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels,
                    datasets: [
                        {label: 'Credit', backgroundColor: '#0d6efd', data: credits},
                        {label: 'Debit', backgroundColor: '#dc3545', data: debits},
                        {label: 'Savings', backgroundColor: '#198754', data: savings}
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        tooltip: {
                            callbacks: {
                                label: (ctx) => `${ctx.dataset.label}: ${fmt(ctx.parsed.y)}`
                            }
                        }
                    },
                    scales: {
                        y: {
                            ticks: {
                                callback: (value) => '₹ ' + Number(value).toLocaleString('en-IN')
                            }
                        }
                    }
                }
            });
        });
    }

    $('#form-add').on('submit', function (e) {
        e.preventDefault();
        if (!this.checkValidity()) {
            this.reportValidity();
            return;
        }
        const data = $(this).serialize() + '&action=add';
        $.post('api/transactions.php', data, function () {
            $('#form-add')[0].reset();
            fetchTotals();
            fetchList();
            fetchChart($('#chart-period').val());
        }, 'json').fail(function (xhr) {
            alert(xhr.responseJSON?.error || 'Failed to add');
        });
    });

    $('#filters input, #filters select').on('change keyup', function () {
        fetchList();
    });

    $('#chart-period').on('change', function () {
        fetchChart($(this).val());
    });

    $('#btn-logout').on('click', function (e) {
        e.preventDefault();
        $.post('api/auth.php', {action: 'logout'}, function () {
            window.location = 'login.php';
        });
    });

    $('#form-import').on('submit', function (e) {
        e.preventDefault();
        if (!this.checkValidity()) {
            this.reportValidity();
            return;
        }
        const formData = new FormData(this);
        formData.append('action', 'import');
        $.ajax({
            url: 'api/import.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (resp) {
                alert('Imported ' + (resp.imported || 0) + ' rows');
                fetchList();
                fetchTotals();
            },
            error: function (xhr) {
                alert(xhr.responseJSON?.error || 'Import failed');
            }
        });
    });

    $('#btn-export-excel').on('click', function () {
        window.location = 'api/export.php?format=excel';
    });
    $('#btn-export-pdf').on('click', function () {
        window.location = 'api/export.php?format=pdf';
    });

    // Edit flow
    let editModal = new bootstrap.Modal('#modal-edit');
    $tableBody.on('click', '.btn-edit', function () {
        const id = $(this).data('id');
        const row = txCache[id];
        if (!row) return;
        $('#edit-id').val(row.id);
        $('#edit-type').val(row.type);
        $('#edit-amount').val(row.amount);
        $('#edit-date').val(row.tx_date);
        $('#edit-category').val(row.category);
        $('#edit-counterparty').val(row.counterparty);
        $('#edit-payment').val(row.payment_mode);
        $('#edit-note').val(row.note);
        editModal.show();
    });

    $('#form-edit').on('submit', function (e) {
        e.preventDefault();
        if (!this.checkValidity()) {
            this.reportValidity();
            return;
        }
        const data = $(this).serialize() + '&action=update';
        $.post('api/transactions.php', data, function () {
            editModal.hide();
            fetchTotals();
            fetchList();
            fetchChart($('#chart-period').val());
        }, 'json').fail(function (xhr) {
            alert(xhr.responseJSON?.error || 'Update failed');
        });
    });

    // Delete flow
    $tableBody.on('click', '.btn-delete', function () {
        const id = $(this).data('id');
        if (!confirm('Delete this transaction?')) return;
        $.post('api/transactions.php', {action: 'delete', id}, function () {
            fetchTotals();
            fetchList();
            fetchChart($('#chart-period').val());
        }, 'json').fail(function (xhr) {
            alert(xhr.responseJSON?.error || 'Delete failed');
        });
    });

    fetchTotals();
    fetchList();
    fetchChart();
});
