<?php
// File: public/dashboard.php
require __DIR__ . '/_init.php';
if (!$user) {
    header('Location: /login.php'); exit;
}
$messages = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['title'])) {
    $title = trim($_POST['title']);
    $target_keyword = trim($_POST['target_keyword'] ?? null);
    $stmt = $pdo->prepare('INSERT INTO projects (user_id, title, target_keyword) VALUES (?, ?, ?)');
    $stmt->execute([$user['id'], $title, $target_keyword]);
    $messages[] = 'Project created.';
}
$projects = $pdo->prepare('SELECT * FROM projects WHERE user_id = ? ORDER BY created_at DESC');
$projects->execute([$user['id']]);
$projects = $projects->fetchAll();
require __DIR__ . '/header.php';
?>
<div class="row">
  <div class="col-md-8">
    <h3>Your projects</h3>
    <?php if ($messages): ?><div class="alert alert-success"><?=htmlspecialchars(implode('<br>', $messages))?></div><?php endif; ?>
    <form method="post" class="row g-2 mb-3">
      <div class="col-md-6"><input name="title" class="form-control" placeholder="Project title" required></div>
      <div class="col-md-4"><input name="target_keyword" class="form-control" placeholder="Target keyword (optional)"></div>
      <div class="col-md-2"><button class="btn btn-primary w-100">Create</button></div>
    </form>

    <?php if (count($projects) === 0): ?>
      <p>No projects yet. Create one above.</p>
    <?php else: ?>
      <ul class="list-group">
        <?php foreach ($projects as $p): ?>
          <li class="list-group-item d-flex justify-content-between align-items-start">
            <div>
              <strong><?=htmlspecialchars($p['title'])?></strong><br>
              <small>Keyword: <?=htmlspecialchars($p['target_keyword'] ?? '-')?> • Created <?=htmlspecialchars($p['created_at'])?></small>
            </div>
            <div>
              <a class="btn btn-sm btn-outline-primary" 
   href="<?= $base ?: '/' ?>/analysis_view.php?project_id=<?=intval($p['id'])?>">View</a>

<a class="btn btn-sm btn-primary" 
   href="<?= $base ?: '/' ?>/analyze.php?project_id=<?=intval($p['id'])?>">Analyze</a>

            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>

  <div class="col-md-4">
    <div class="card p-3">
      <h6>Account</h6>
      <p><strong><?=htmlspecialchars($user['email'])?></strong><br>Plan ID: <?=intval($user['plan_id'])?></p>
      <small>API key: <?=htmlspecialchars(substr($user['api_key']??'—',0,12))?>…</small>
    </div>
  </div>
</div>
<?php require __DIR__ . '/footer.php'; ?>
