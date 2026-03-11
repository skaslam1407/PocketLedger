<?php
require_once __DIR__ . '/src/bootstrap.php';
start_session_if_needed();
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>PocketLedger | Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/app.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h3 class="text-center mb-4">PocketLedger</h3>
                    <ul class="nav nav-pills nav-justified mb-3" id="auth-tabs">
                        <li class="nav-item">
                            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-login">Login</button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-register">Register</button>
                        </li>
                    </ul>
                    <div class="tab-content">
                        <div class="tab-pane fade show active" id="tab-login">
                            <form id="form-login">
                                <div class="mb-3">
                                    <label class="form-label">Email or Mobile</label>
                                    <input type="text" class="form-control" name="user" required minlength="3">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Password</label>
                                    <input type="password" class="form-control" name="password" required minlength="6">
                                </div>
                                <button class="btn btn-primary w-100">Login</button>
                            </form>
                        </div>
                        <div class="tab-pane fade" id="tab-register">
                            <form id="form-register">
                                <div class="mb-3">
                                    <label class="form-label">Name</label>
                                    <input type="text" class="form-control" name="name" required minlength="2">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Email</label>
                                    <input type="email" class="form-control" name="email" placeholder="demo@local">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Mobile</label>
                                    <input type="text" class="form-control" name="mobile" pattern="\\+?\\d{8,15}" placeholder="+911234567890">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Password</label>
                                    <input type="password" class="form-control" name="password" required minlength="6" autocomplete="new-password">
                                </div>
                                <button class="btn btn-success w-100">Create Account</button>
                            </form>
                        </div>
                    </div>
                    <div id="auth-alert" class="alert mt-3 d-none"></div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
$(function () {
    const $alert = $('#auth-alert');
    function showAlert(type, text) {
        $alert.removeClass('d-none').removeClass('alert-success alert-danger').addClass('alert-' + type).text(text);
    }
    $('#form-login').on('submit', function (e) {
        e.preventDefault();
        const data = $(this).serialize() + '&action=login';
        $.post('api/auth.php', data, function () {
            window.location = 'index.php';
        }, 'json').fail(function (xhr) {
            showAlert('danger', xhr.responseJSON?.error || 'Login failed');
        });
    });
    $('#form-register').on('submit', function (e) {
        e.preventDefault();
        const data = $(this).serialize() + '&action=register';
        $.post('api/auth.php', data, function () {
            showAlert('success', 'Registered! Please login.');
            new bootstrap.Tab(document.querySelector('[data-bs-target="#tab-login"]')).show();
        }, 'json').fail(function (xhr) {
            showAlert('danger', xhr.responseJSON?.error || 'Registration failed');
        });
    });
});
</script>
</body>
</html>
