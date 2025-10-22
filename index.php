<?php
// File: public/index.php
require __DIR__ . '/_init.php';
require __DIR__ . '/header.php';
?>
<div class="row">
  <div class="col-md-8">
    <h1>Build a Surfer-like SaaS (PHP + MySQL)</h1>
    <p>Minimal MVP to get you started: sign up, create projects, analyze content or a URL, and view results.</p>
    <hr>
    <h4>Quick start</h4>
    <ol>
      <li>Run <code>db.sql</code> in MySQL</li>
      <li>Update <code>config.php</code> with DB credentials</li>
      <li>Place files under your web root</li>
    </ol>
  </div>
  <div class="col-md-4">
    <div class="card p-3">
      <h5>Features</h5>
      <ul>
        <li>Auth & projects</li>
        <li>Simple SEO analyzer</li>
        <li>JSON API placeholder</li>
      </ul>
    </div>
  </div>
</div>
<?php require __DIR__ . '/footer.php'; ?>
