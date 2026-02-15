<?php
// dashboard.php (no CSRF)
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$stmt = $pdo->prepare("SELECT username, balance FROM users_balance WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();
if (!$user) {
    echo "User not found"; exit;
}
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><title>Dashboard (no CSRF)</title></head>
<body>
  <h2>Welcome <?=htmlspecialchars($user['username'])?> (no CSRF)</h2>
  <p id="balance">Balance: <?=htmlspecialchars($user['balance'])?></p>

  <h3>Transfer (vulnerable)</h3>
  <form action="transfer.php" method="post">
    To: <input name="to" value="friend" />
    Amount: <input name="amount" type="number" value="100"/>
    <button>Transfer</button>
  </form>

  <p><a href="login.php">Back to login</a></p>
</body>
</html>
