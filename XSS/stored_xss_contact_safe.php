<?php
require_once  './db.php'; // adjust if db.php path is different

// Defense-in-depth CSP: disallow inline scripts/styles to reduce XSS impact
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'");

$errors = [];
$old = ['name' => '', 'email' => '', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Trim and capture raw inputs
    $name = isset($_POST['name']) ? trim((string)$_POST['name']) : '';
    $email = isset($_POST['email']) ? trim((string)$_POST['email']) : '';
    $message = isset($_POST['message']) ? trim((string)$_POST['message']) : '';

    // Preserve shown values in case of validation error
    $old['name'] = $name;
    $old['email'] = $email;
    $old['message'] = $message;

    // Basic validation
    if ($name === '') {
        $errors[] = 'Name is required.';
    } elseif (mb_strlen($name) > 255) {
        $errors[] = 'Name must be 255 characters or fewer.';
    }

    if ($email === '') {
        $errors[] = 'Email is required.';
    } elseif (mb_strlen($email) > 320) {
        $errors[] = 'Email must be 320 characters or fewer.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email is not a valid address.';
    }

    if ($message === '') {
        $errors[] = 'Message is required.';
    } elseif (mb_strlen($message) > 10000) {
        $errors[] = 'Message must be 10,000 characters or fewer.';
    }

    // If validation passed, insert into DB (store raw input but escape on output)
    if (empty($errors)) {
        $stmt = $pdo->prepare("
            INSERT INTO contact_messages (name, email, message)
            VALUES (:name, :email, :message)
        ");
        $stmt->execute([
            ':name' => $name,
            ':email' => $email,
            ':message' => $message
        ]);

        // Redirect to GET to avoid resubmission and clear old values
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
}

// Fetch recent messages (most recent first)
$stmt = $pdo->query("SELECT id, name, email, message, created_at FROM contact_messages ORDER BY created_at DESC LIMIT 100");
$messages = $stmt->fetchAll();

// Escape helper (context: HTML body / attribute where appropriate)
function e($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Contact Messages (Safe Demo)</title>
  <style>
    body { font-family: Arial, sans-serif; padding: 20px; background: #f8f9fb; }
    .entry { border: 1px solid #ddd; padding: 12px; margin-bottom: 12px; background: #fff; border-radius: 6px; }
    .meta { color: #666; font-size: 0.9em; margin-bottom: 8px; }
    label { display:block; margin-top:8px; }
    input[type="text"], input[type="email"] { width: 420px; padding:6px; }
    textarea { width: 680px; max-width:100%; padding:6px; }
    .danger-note { color: #0a6; font-weight: bold; margin-top: 12px; } /* green note for safe page */
    .errors { background:#ffe6e6; border:1px solid #f2c2c2; padding:10px; margin-bottom:12px; border-radius:6px; color:#6a1d1d; }
  </style>
</head>
<body>
  <h1>Contact Messages (SAFE — demo)</h1>

  <?php if (!empty($errors)): ?>
    <div class="errors" role="alert">
      <strong>There were some problems with your submission:</strong>
      <ul>
        <?php foreach ($errors as $err): ?>
          <li><?php echo e($err); ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <?php if (empty($messages)): ?>
    <p>No messages yet.</p>
  <?php else: ?>
    <?php foreach ($messages as $m): ?>
      <div class="entry">
        <div class="meta">
          <strong><?php echo e($m['name']); ?></strong>
          &nbsp;&middot;&nbsp;
          <em><?php echo e($m['email']); ?></em>
          &nbsp;&middot;&nbsp;
          <small><?php echo e($m['created_at']); ?></small>
        </div>

        <div class="body">
          <!-- SAFE: escaped output; preserve newlines -->
          <?php echo nl2br(e($m['message'])); ?>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>

  <hr/>

  <form method="POST" action="">
    <label>Your name:<br/>
      <input type="text" name="name" maxlength="255" value="<?php echo e($old['name']); ?>" />
    </label>

    <label>Your email:<br/>
      <input type="email" name="email" maxlength="320" value="<?php echo e($old['email']); ?>" />
    </label>

    <label>Message:<br/>
      <textarea name="message" rows="6" cols="80"><?php echo e($old['message']); ?></textarea>
    </label>

    <br/><br/>
    <button type="submit">Send Message</button>
  </form>

  <p class="danger-note">This page safely escapes user input on output. If you need to allow limited HTML (e.g., <strong>&lt;b&gt;</strong>, <em>&lt;i&gt;</em>, links), use a robust whitelist sanitizer like HTMLPurifier or DOMPurify server-side before storing or before rendering.</p>
</body>
</html>
