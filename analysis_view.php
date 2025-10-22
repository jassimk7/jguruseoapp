// File: public/analysis_view.php
<?php
require __DIR__ . '/_init.php';
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$project_id = isset($_GET['project_id']) ? (int)$_GET['project_id'] : null;

if ($id) {
    $stmt = $pdo->prepare('SELECT a.*, p.user_id FROM analyses a JOIN projects p ON a.project_id = p.id WHERE a.id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
} elseif ($project_id) {
    $stmt = $pdo->prepare('SELECT a.*, p.user_id FROM analyses a JOIN projects p ON a.project_id = p.id WHERE a.project_id = ? ORDER BY a.created_at DESC LIMIT 1');
    $stmt->execute([$project_id]);
    $row = $stmt->fetch();
} else {
    $row = null;
}

if (!$row) { echo "No analysis found"; exit; }
if ($row['user_id'] !== $user['id']) { http_response_code(403); echo "Forbidden"; exit; }

$result = json_decode($row['result_json'], true);
require __DIR__ . '/header.php';
?>
<div class="row">
  <div class="col-md-8">
    <h3>Analysis result</h3>
    <p><strong>Word count:</strong> <?=intval($result['word_count'])?> • <strong>Flesch:</strong> <?=htmlspecialchars($result['flesch_reading_ease'])?></p>

    <div class="card mb-3">
      <div class="card-body">
        <h5>Keyword</h5>
        <p><?=htmlspecialchars($result['keyword'] ?? '-')?> — occurrences: <?=intval($result['keyword_count'] ?? 0)?> — density: <?=htmlspecialchars($result['keyword_density_percent'] ?? 0)?>%</p>
      </div>
    </div>

    <?php if (!empty($result['meta'])): ?>
    <div class="card mb-3">
      <div class="card-body">
        <h5>Meta & Headings</h5>
        <p><strong>Title:</strong> <?=htmlspecialchars($result['meta']['meta_title'] ?? '-')?> <small>(<?=intval($result['meta']['title_len'] ?? 0)?> chars)</small></p>
        <p><strong>Meta description:</strong> <?=htmlspecialchars($result['meta']['meta_description'] ?? '-')?> <small>(<?=intval($result['meta']['meta_len'] ?? 0)?> chars)</small></p>
        <p><strong>H1 count:</strong> <?=intval($result['meta']['h1_count'] ?? 0)?></p>

        <?php if (!empty($result['meta']['headings'])): ?>
          <?php foreach ($result['meta']['headings'] as $tag => $list): ?>
            <?php if (count($list) > 0): ?>
              <div><strong><?=strtoupper($tag)?>:</strong>
                <ul>
                  <?php foreach ($list as $h): ?><li><?=htmlspecialchars($h)?></li><?php endforeach; ?>
                </ul>
              </div>
            <?php endif; ?>
          <?php endforeach; ?>
        <?php endif; ?>

        <?php if (!empty($result['meta']['hints'])): ?>
          <div class="mt-2">
            <strong>Hints:</strong>
            <ul>
              <?php foreach ($result['meta']['hints'] as $hint): ?><li><?=htmlspecialchars($hint)?></li><?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>
      </div>
    </div>
    <?php endif; ?>

    <div class="card mb-3">
      <div class="card-body">
        <h5>Top words</h5>
        <ol>
          <?php foreach ($result['top_words'] as $w=>$c): ?>
            <li><?=htmlspecialchars($w)?> — <?=intval($c)?></li>
          <?php endforeach; ?>
        </ol>
      </div>
    </div>

    <div class="card mb-3">
      <div class="card-body">
        <h5>Suggestions</h5>
        <ul>
          <?php foreach ($result['suggestions'] as $s): ?>
            <li><?=htmlspecialchars($s)?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>

  </div>
  <div class="col-md-4">
    <div class="card p-3">
      <small>Analysis created: <?=htmlspecialchars($row['created_at'])?></small>
      <?php if ($row['url']): ?><p><a href="<?=htmlspecialchars($row['url'])?>" target="_blank">Source URL</a></p><?php endif; ?>
      <p><a class="btn btn-sm btn-outline-secondary" href="<?= htmlspecialchars(url('analyze.php', ['project_id' => $row['project_id']])) ?>">Analyze again</a></p>
    </div>
  </div>
</div>
<?php require __DIR__ . '/footer.php'; ?>
