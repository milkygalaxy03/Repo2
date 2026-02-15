<?php
require_once './db.php'; // adjust path if your db.php is elsewhere

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $message = isset($_POST['message']) ? trim($_POST['message']) : '';

    // Basic length limits (defense-in-depth even in vuln demo)
    if (mb_strlen($name) > 255) $name = mb_substr($name, 0, 255);
    if (mb_strlen($email) > 320) $email = mb_substr($email, 0, 320);
    if (mb_strlen($message) > 10000) $message = mb_substr($message, 0, 10000);

    // Insert (prepared statements used to avoid SQLi; XSS is demonstrated on output)
    $stmt = $pdo->prepare("
        INSERT INTO contact_messages (name, email, message)
        VALUES (:name, :email, :message)
    ");
    $stmt->execute([
        ':name' => $name,
        ':email' => $email,
        ':message' => $message
    ]);

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Fetch messages (most recent first)
$stmt = $pdo->query("SELECT id, name, email, message, created_at FROM contact_messages ORDER BY created_at DESC");
$messages = $stmt->fetchAll();
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Contact Messages (Vulnerable Demo)</title>
  <style>
    body { font-family: Arial, sans-serif; padding: 20px; background: #f8f9fb; }
    .entry { border: 1px solid #ddd; padding: 12px; margin-bottom: 12px; background: #fff; border-radius: 6px; }
    .meta { color: #666; font-size: 0.9em; margin-bottom: 8px; }
    label { display:block; margin-top:8px; }
    input[type="text"], input[type="email"] { width: 420px; padding:6px; }
    textarea { width: 680px; max-width:100%; padding:6px; }
    .danger-note { color: #a33; font-weight: bold; margin-top: 12px; }
  </style>
</head>
<body>
  <h1>Contact Messages (VULNERABLE — demo only)</h1>

  <?php if (empty($messages)): ?>
    <p>No messages yet.</p>
  <?php else: ?>
    <?php foreach ($messages as $m): ?>
      <div class="entry">
        <div class="meta">
          <strong><?php echo $m['name']; ?></strong>
          &nbsp;&middot;&nbsp;
          <em><?php echo $m['email']; ?></em>
          &nbsp;&middot;&nbsp;
          <small><?php echo $m['created_at']; ?></small>
        </div>

        <div class="body">
          <!-- VULNERABLE: rendering raw stored content without escaping -->
          <?php echo $m['message']; ?>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>

  <hr/>

  <form method="POST" action="">
    <label>Your name:<br/><input type="text" name="name" maxlength="255" /></label>
    <label>Your email:<br/><input type="email" name="email" maxlength="320" /></label>
    <label>Message:<br/><textarea name="message" rows="6" cols="80"></textarea></label>
    <br/><br/>
    <button type="submit">Send Message</button>
  </form>

  <p class="danger-note">This page intentionally renders message contents without escaping so you can observe stored XSS in a local lab. Do not deploy publicly.</p>
</body>
</html>
