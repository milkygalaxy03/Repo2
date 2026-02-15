<?php
// stored_xss_vulnerable.php
// Educational/demo only — intentionally vulnerable to Stored XSS.
// Requires db.php that provides a PDO instance $pdo and a table `comments`.

require_once './db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = isset($_POST['name']) ? trim($_POST['name']) : 'Anonymous';
    $comment = isset($_POST['comment']) ? trim($_POST['comment']) : '';

    // Optional: length limits (defense-in-depth even in vuln demo)
    if (mb_strlen($name) > 200) $name = mb_substr($name, 0, 200);
    if (mb_strlen($comment) > 5000) $comment = mb_substr($comment, 0, 5000);

    // Use prepared statement for DB insert (we're focusing on output escaping, not SQLi)
    $stmt = $pdo->prepare("INSERT INTO comments (name, comment) VALUES (:name, :comment)");
    $stmt->execute([':name' => $name, ':comment' => $comment]);

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Fetch comments
$stmt = $pdo->query("SELECT id, name, comment, created_at FROM comments ORDER BY created_at DESC");
$comments = $stmt->fetchAll();
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Stored XSS Demo — Vulnerable</title>
  <style>
    body { font-family: Arial, sans-serif; padding: 20px; }
    .comment { border: 1px solid #ddd; padding: 8px; margin-bottom: 10px; }
  </style>
</head>
<body>
  <h1>Comments (Vulnerable)</h1>

  <?php if (empty($comments)): ?>
    <p>No comments yet.</p>
  <?php else: ?>
    <?php foreach ($comments as $c): ?>
      <div class="comment">
        <strong><?php echo $c['name']; ?></strong> <small style="color:#666">— <?php echo $c['created_at']; ?></small>
        <div class="body">
          <!-- VULNERABLE: rendering raw stored content without escaping -->
          <?php echo $c['comment']; ?>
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
</body>
</html>
