<?php
require_once __DIR__ . '/../src/bootstrap.php';
require_post();

$action = $_POST['action'] ?? '';

if ($action === 'register') {
    $name = sanitize_text($_POST['name'] ?? '');
    $email = sanitize_text($_POST['email'] ?? '');
    $mobile = sanitize_text($_POST['mobile'] ?? '');
    $password = $_POST['password'] ?? '';

    if (strlen($name) < 2) {
        fail('Name must be at least 2 characters', 422);
    }
    if (!$email && !$mobile) {
        fail('Email or mobile is required', 422);
    }
    if ($email && !is_valid_email($email)) {
        fail('Invalid email format', 422);
    }
    if ($mobile && !is_valid_mobile($mobile)) {
        fail('Mobile must be 8-15 digits (optional +)', 422);
    }
    if (strlen($password) < 6) {
        fail('Password must be at least 6 characters', 422);
    }
    $result = register_user($name, $email, $mobile, $password);
    if ($result['success']) {
        json_response(['message' => 'Registered. Please login']);
    }
    json_response(['error' => $result['message']], 400);
}

if ($action === 'login') {
    $user = sanitize_text($_POST['user'] ?? '');
    $password = $_POST['password'] ?? '';
    if (!$user || !$password) {
        fail('User and password are required', 422);
    }
    $result = login_user($user, $password);
    if ($result['success']) {
        json_response(['message' => 'Login successful']);
    }
    json_response(['error' => $result['message']], 401);
}

if ($action === 'logout') {
    logout_user();
    json_response(['message' => 'Logged out']);
}

json_response(['error' => 'Unknown action'], 400);
