<?php
// transfer_protected.php
session_start();
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); echo "Method not allowed"; exit;
}

if (!isset($_SESSION['user_id'])) {
    header('Location: login_protected.php'); exit;
}

// Validate CSRF token (server-side)
$token_post = $_POST['csrf_token'] ?? '';
$token_sess = $_SESSION['csrf_token'] ?? '';

if (!is_string($token_post) || !is_string($token_sess) || !hash_equals($token_sess, $token_post)) {
    http_response_code(403);
    echo "CSRF token missing or invalid";
    exit;
}

// proceed with transfer logic (same as vulnerable, but only after token validated)
$from_id = $_SESSION['user_id'];
$to_name = trim($_POST['to'] ?? '');
$amount = intval($_POST['amount'] ?? 0);

if ($to_name === '' || $amount <= 0) {
    echo "Invalid input"; exit;
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT balance FROM users_balance WHERE id = ? FOR UPDATE");
    $stmt->execute([$from_id]);
    $from = $stmt->fetch();
    if (!$from) { throw new Exception("Sender not found"); }

    $stmt = $pdo->prepare("SELECT id, balance FROM users_balance WHERE username = ? FOR UPDATE");
    $stmt->execute([$to_name]);
    $to = $stmt->fetch();

    if (!$to) {
        $stmt = $pdo->prepare("INSERT INTO users_balance (username, balance) VALUES (?, 0)");
        $stmt->execute([$to_name]);
        $to_id = $pdo->lastInsertId();
    } else {
        $to_id = $to['id'];
    }

    if ($from['balance'] < $amount) {
        $pdo->rollBack();
        echo "Insufficient funds";
        exit;
    }

    $stmt = $pdo->prepare("UPDATE users_balance SET balance = balance - ? WHERE id = ?");
    $stmt->execute([$amount, $from_id]);

    $stmt = $pdo->prepare("UPDATE users_balance SET balance = balance + ? WHERE id = ?");
    $stmt->execute([$amount, $to_id]);

    $pdo->commit();
    echo "Transferred $amount to " . htmlspecialchars($to_name);
} catch (Exception $e) {
    $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
