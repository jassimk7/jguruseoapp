<?php
// File: public/login.php
require __DIR__ . '/_init.php';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass = trim($_POST['password'] ?? '');
    $stmt = $pdo->prepare('SELECT id, password_hash FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $u = $stmt->fetch();
    if ($u && password_verify($pass, $u['password_hash'])) {
        Auth::loginById((int)$u['id']);
        header('Location: /dashboard.php'); exit;
    } else {
        $err = 'Invalid credentials';
    }
}
require __DIR__ . '/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-5">
    <h3>Login</h3>
    <?php if ($err): ?><div class="alert alert-danger"><?=htmlspecialchars($err)?></div><?php endif; ?>
    <form method="post">
      <div class="mb-3"><input name="email" placeholder="email" class="form-control" required></div>
      <div class="mb-3"><input name="password" placeholder="password" class="form-control" required type="password"></div>
      <button class="btn btn-primary">Login</button>
    </form>
  </div>
</div>
<?php require __DIR__ . '/footer.php'; ?>
