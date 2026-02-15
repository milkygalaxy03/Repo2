<?php
include_once("db.php");

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = $_POST['username'] ?? '';
    $pass = $_POST['password'] ?? '';

    // WARNING: Intentionally vulnerable to SQL Injection for testing only!
    $sql = "SELECT * FROM users WHERE username='$user' AND password='$pass'";
    $result = $conn->query($sql);

    if ($result && $result->num_rows > 0) {
        $message = "<p style='color:green;'>Login successful!</p>";
    } else {
        $message = "<p style='color:red;'>Invalid credentials.</p>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>Test Login Page</title>
<style>
  body { font-family: Arial, sans-serif; max-width: 400px; margin: 40px auto; }
  form div { margin-bottom: 15px; }
  label { display: block; margin-bottom: 5px; }
  input[type="text"], input[type="password"] { width: 100%; padding: 8px; box-sizing: border-box; }
  button { padding: 10px 15px; }
</style>
</head>
<body>
<h2>Login</h2>
<?php echo $message; ?>
<form method="POST" action="login.php">
  <div>
    <label for="username">Username:</label>
    <input id="username" name="username" type="text" required />
  </div>
  <div>
    <label for="password">Password:</label>
    <input id="password" name="password" type="password" required />
  </div>
  <button type="submit">Log In</button>
</form>
<p><small>Note: This page is intentionally vulnerable for testing only. Do NOT use in production.</small></p>
</body>
</html>
