<?php
// login_protected.php
session_start();
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    if ($username === '') {
        $error = "Please enter username";
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users_balance WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        if ($user) {
            // set session user id
            $_SESSION['user_id'] = $user['id'];
            // generate CSRF token for session (if not present)
            if (empty($_SESSION['csrf_token'])) {
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            }
            header('Location: dashboard_protected.php');
            exit;
        } else {
            $error = "User not found. Create user 'harsh' in DB or sign up.";
        }
    }
}
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><title>Login (protected)</title></head>
<body>
<h2>Login (protected)</h2>
<?php if (!empty($error)) echo "<p style='color:red;'>".htmlspecialchars($error)."</p>"; ?>
<form method="post" action="login_protected.php">
  <label>Username: <input type="text" name="username" value="harsh"></label>
  <button type="submit">Login</button>
</form>
</body>
</html>
