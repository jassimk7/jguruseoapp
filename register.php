<?php
// File: public/register.php
require __DIR__ . '/_init.php';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
    $pass = trim($_POST['password'] ?? '');
    if (!$email) $errors[] = 'Valid email required.';
    if (strlen($pass) < 6) $errors[] = 'Password must be at least 6 chars.';
    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'Email already registered.';
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $api_key = bin2hex(random_bytes(20));
            $stmt = $pdo->prepare('INSERT INTO users (email, password_hash, api_key) VALUES (?, ?, ?)');
            $stmt->execute([$email, $hash, $api_key]);
            $id = (int)$pdo->lastInsertId();
            Auth::loginById($id);
            header('Location: /dashboard.php'); exit;
        }
    }
}
require __DIR__ . '/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-6">
    <h3>Sign up</h3>
    <?php if ($errors): ?>
      <div class="alert alert-danger"><?=htmlspecialchars(implode('<br>', $errors))?></div>
    <?php endif; ?>
    <form method="post">
      <div class="mb-3">
        <label class="form-label">Email</label>
        <input name="email" class="form-control" required type="email">
      </div>
      <div class="mb-3">
        <label class="form-label">Password</label>
        <input name="password" class="form-control" required type="password">
      </div>
      <button class="btn btn-primary">Create account</button>
    </form>
  </div>
</div>
<?php require __DIR__ . '/footer.php'; ?>
