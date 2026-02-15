<?php
// stored_xss_safe.php
// Safe version: escapes output and uses CSP header. Requires db.php with PDO $pdo.

require_once './db.php';

// CSP header to disallow inline scripts as extra mitigation
header("Content-Security-Policy: default-src 'self'; script-src 'self'");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = isset($_POST['name']) ? trim($_POST['name']) : 'Anonymous';
    $comment = isset($_POST['comment']) ? trim($_POST['comment']) : '';

    // Basic length limits
    if (mb_strlen($name) > 200) $name = mb_substr($name, 0, 200);
    if (mb_strlen($comment) > 5000) $comment = mb_substr($comment, 0, 5000);

    $stmt = $pdo->prepare("INSERT INTO comments (name, comment) VALUES (:name, :comment)");
    $stmt->execute([':name' => $name, ':comment' => $comment]);

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

$stmt = $pdo->query("SELECT id, name, comment, created_at FROM comments ORDER BY created_at DESC");
$comments = $stmt->fetchAll();

function e($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Stored XSS Demo — Safe</title>
  <style>
    body { font-family: Arial, sans-serif; padding: 20px; }
    .comment { border: 1px solid #ddd; padding: 8px; margin-bottom: 10px; }
  </style>
</head>
<body>
  <h1>Comments (Safe)</h1>

  <?php if (empty($comments)): ?>
    <p>No comments yet.</p>
  <?php else: ?>
    <?php foreach ($comments as $c): ?>
      <div class="comment">
        <strong><?php echo e($c['name']); ?></strong> <small style="color:#666">— <?php echo e($c['created_at']); ?></small>
        <div class="body">
          <!-- SAFE: escaped output, newline-preserving -->
          <?php echo nl2br(e($c['comment'])); ?>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>

  <hr/>
  <form method="POST" action="">
    <label>Name:<br/><input type="text" name="name" style="width: 300px;"></label><br/><br/>
    <label>Comment:<br/><textarea name="comment" rows="6" cols="60"></textarea></label><br/><br/>
    <button type="submit">Post Comment</button>
  </form>

  <p><em>Try the same payload — it will be shown as text and not executed.</em></p>
</body>
</html>
