<?php

function start_session_if_needed(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function current_user(): ?array
{
    start_session_if_needed();
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    $stmt = db()->prepare('SELECT id, name, email, mobile FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}

function register_user(string $name, string $email, string $mobile, string $password): array
{
    $stmt = db()->prepare('SELECT id FROM users WHERE email = ? OR mobile = ? LIMIT 1');
    $stmt->execute([$email, $mobile]);
    if ($stmt->fetch()) {
        return ['success' => false, 'message' => 'Email or mobile already registered'];
    }

    $hash = password_hash($password, PASSWORD_BCRYPT);
    $ins = db()->prepare('INSERT INTO users (name, email, mobile, password_hash, created_at) VALUES (?, ?, ?, ?, NOW())');
    $ins->execute([$name, $email, $mobile, $hash]);
    return ['success' => true, 'user_id' => db()->lastInsertId()];
}

function login_user(string $emailOrMobile, string $password): array
{
    $stmt = db()->prepare('SELECT id, password_hash FROM users WHERE email = ? OR mobile = ? LIMIT 1');
    $stmt->execute([$emailOrMobile, $emailOrMobile]);
    $row = $stmt->fetch();
    if (!$row || !password_verify($password, $row['password_hash'])) {
        return ['success' => false, 'message' => 'Invalid credentials'];
    }
    start_session_if_needed();
    $_SESSION['user_id'] = $row['id'];
    return ['success' => true, 'user_id' => $row['id']];
}

function logout_user(): void
{
    start_session_if_needed();
    session_unset();
    session_destroy();
}
