<?php
// === 2) New page: public/competitors.php ===
// File: public/competitors.php
require __DIR__ . '/_init.php';
if (!$user) { header('Location: ' . url('login.php')); exit; }

$keyword = trim($_GET['keyword'] ?? '');
$limit = isset($_GET['limit']) ? min(10, max(1, (int)$_GET['limit'])) : 5; // max 10
$useSerpApi = isset($_GET['use_serpapi']) ? (bool)$_GET['use_serpapi'] : null;
$results = [];
$errors = [];

if ($keyword !== '') {
    // pick api key from config if present
    $config = require __DIR__ . '/../config.php';
    $apiKey = $config->serp_api_key ?? null;
    if ($useSerpApi && empty($apiKey)) {
        $errors[] = 'SerpAPI selected but serp_api_key is not set in config.php. Falling back to DuckDuckGo.';
    }
    // get top competitor URLs (limited)
    $competitors = SeoAnalyzer::getTopCompetitors($keyword, $limit, $useSerpApi ? $apiKey : ($apiKey ?? null));
    if (empty($competitors)) {
        $errors[] = 'No search results found (or parsing failed). Try a different keyword or enable SerpAPI key in config.php.';
    } else {
        // For each competitor, fetch page and run a short analysis snapshot.
        foreach ($competitors as $c) {
            $link = $c['link'];
            // Attempt to fetch page (short timeout)
            $html = SeoAnalyzer::fetchUrl($link, 6);
            if (!$html) {
                $results[] = [
                    'title' => $c['title'] ?? $link,
                    'link' => $link,
                    'error' => 'Failed to fetch page',
                ];
                continue;
            }
            $meta = SeoAnalyzer::extractMetaAndHeadings($html);
            $text = SeoAnalyzer::htmlToText($html);
            $analysis = SeoAnalyzer::analyze($text, null);
            // combine into a snapshot
            $results[] = [
                'title' => $c['title'] ?? $meta['meta_title'] ?? '',
                'link' => $link,
                'source' => $c['source'] ?? 'unknown',
                'meta' => $meta,
                'snapshot' => $analysis,
            ];
        }
    }
}

// render page
require __DIR__ . '/header.php';
?>
<div class="row">
  <div class="col-md-8">
    <h3>Competitor analysis (keyword)</h3>
    <p class="text-muted">Enter a keyword and the app will fetch the top search results and produce a quick SEO snapshot for each. Use SerpAPI for reliable results (add serp_api_key to config.php).</p>

    <form class="row g-2 mb-3" method="get">
      <div class="col-md-7">
        <input name="keyword" class="form-control" placeholder="Enter keyword (e.g. best running shoes)" value="<?=htmlspecialchars($keyword)?>" required>
      </div>
      <div class="col-md-2">
        <select name="limit" class="form-select">
          <option <?= $limit==3 ? 'selected' : '' ?> value="3">Top 3</option>
          <option <?= $limit==5 ? 'selected' : '' ?> value="5">Top 5</option>
          <option <?= $limit==7 ? 'selected' : '' ?> value="7">Top 7</option>
          <option <?= $limit==10 ? 'selected' : '' ?> value="10">Top 10</option>
        </select>
      </div>
      <div class="col-md-2">
        <div class="form-check">
          <input class="form-check-input" type="checkbox" name="use_serpapi" id="use_serpapi" value="1" <?= $useSerpApi ? 'checked' : '' ?>>
          <label class="form-check-label" for="use_serpapi">Use SerpAPI</label>
        </div>
      </div>
      <div class="col-md-1">
        <button class="btn btn-primary w-100">Go</button>
      </div>
    </form>

    <?php if ($errors): ?>
      <div class="alert alert-warning"><?=htmlspecialchars(implode('<br>', $errors))?></div>
    <?php endif; ?>

    <?php if (!empty($results)): ?>
      <div class="table-responsive">
        <table class="table table-sm table-striped">
          <thead>
            <tr>
              <th>#</th>
              <th>Title / Domain</th>
              <th>Title len</th>
              <th>Meta len</th>
              <th>H1</th>
              <th>Words</th>
              <th>Flesch</th>
              <th>Hints</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($results as $i => $r): ?>
              <tr>
                <td><?=($i+1)?></td>
                <td style="min-width:220px">
                  <div><strong><?=htmlspecialchars(mb_strimwidth($r['title'] ?? '', 0, 80, '...'))?></strong></div>
                  <div class="text-muted small"><?=htmlspecialchars(parse_url($r['link'], PHP_URL_HOST) ?? $r['link'])?></div>
                </td>
                <td><?=intval($r['meta']['title_len'] ?? 0)?></td>
                <td><?=intval($r['meta']['meta_len'] ?? 0)?></td>
                <td><?=intval($r['meta']['h1_count'] ?? 0)?></td>
                <td><?=intval($r['snapshot']['word_count'] ?? 0)?></td>
                <td><?=htmlspecialchars($r['snapshot']['flesch_reading_ease'] ?? '-')?></td>
                <td style="max-width:240px">
                  <?php
                    $hints = [];
                    if (!empty($r['meta']['hints'])) $hints = array_merge($hints, $r['meta']['hints']);
                    if (!empty($r['snapshot']['suggestions'])) $hints = array_merge($hints, $r['snapshot']['suggestions']);
                    $hints = array_slice($hints, 0, 3);
                  ?>
                  <ul class="small mb-0">
                    <?php if (empty($hints)): ?><li class="text-muted">—</li><?php else: foreach ($hints as $h): ?><li><?=htmlspecialchars($h)?></li><?php endforeach; endif; ?>
                  </ul>
                </td>
                <td>
                  <?php if (!empty($r['link'])): ?>
                    <a class="btn btn-sm btn-outline-primary" href="<?=htmlspecialchars($r['link'])?>" target="_blank">Open</a>
                    <a class="btn btn-sm btn-primary" href="<?=htmlspecialchars(url('analyze.php', ['project_id' => $project['id'] ?? 0]))?>" onclick="event.preventDefault(); window.open('<?=htmlspecialchars(url('analyze.php', ['project_id' => $project['id'] ?? 0]))?>?text='+encodeURIComponent('<?=rawurlencode($r['snapshot']['top_words'] ? implode(' ', array_keys($r['snapshot']['top_words'])) : ($r['meta']['meta_title'] ?? ''))?>'), '_blank')">Quick analyze</a>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>

  </div>

  <div class="col-md-4">
    <div class="card p-3">
      <h6>Notes</h6>
      <ul class="small">
        <li>SerpAPI is recommended for accurate, stable results. Add <code>$config->serp_api_key</code> in <code>config.php</code>.</li>
        <li>DuckDuckGo parse is a fallback and may miss or reorder results.</li>
        <li>Each competitor fetch is synchronous; limiting results to 5 reduces wait/timeouts.</li>
      </ul>
    </div>
  </div>
</div>

<?php require __DIR__ . '/footer.php'; ?>
