<?php
// transfer.php (no CSRF)
session_start();
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo "Method not allowed";
    exit;
}

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php'); exit;
}

$from_id = $_SESSION['user_id'];
$to_name = trim($_POST['to'] ?? '');
$amount = intval($_POST['amount'] ?? 0);

if ($to_name === '' || $amount <= 0) {
    echo "Invalid input"; exit;
}

try {
    $pdo->beginTransaction();

    // lock sender row
    $stmt = $pdo->prepare("SELECT balance FROM users_balance WHERE id = ? FOR UPDATE");
    $stmt->execute([$from_id]);
    $from = $stmt->fetch();
    if (!$from) { throw new Exception("Sender not found"); }

    // find recipient
    $stmt = $pdo->prepare("SELECT id, balance FROM users_balance WHERE username = ? FOR UPDATE");
    $stmt->execute([$to_name]);
    $to = $stmt->fetch();

    if (!$to) {
        // create recipient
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
