<?php
// dashboard_protected.php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login_protected.php');
    exit;
}

// ensure CSRF token exists for this session
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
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
<head><meta charset="utf-8"><title>Dashboard (protected)</title></head>
<body>
  <h2>Welcome <?=htmlspecialchars($user['username'])?> (protected)</h2>
  <p id="balance">Balance: <?=htmlspecialchars($user['balance'])?></p>

  <h3>Transfer (CSRF-protected)</h3>
  <form action="transfer_protected.php" method="post">
    <input type="hidden" name="csrf_token" value="<?=htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8')?>" />
    To: <input name="to" value="attacker" />
    Amount: <input name="amount" type="number" value="100"/>
    <button>Transfer</button>
  </form>

  <p><a href="login_protected.php">Back to login</a></p>
</body>
</html>
