// File: public/header.php
<?php
if (!isset($config)) $config = require __DIR__ . '/../config.php';
?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title><?=htmlspecialchars($config->site_name) ?></title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm mb-4">
  <div class="container">
    <a class="navbar-brand" href="<?= htmlspecialchars(url('index.php')) ?>"><?=htmlspecialchars($config->site_name)?></a>
    <div>
      <?php if (!empty($user)): ?>
        <a class="btn btn-outline-primary btn-sm" href="<?= htmlspecialchars(url('dashboard.php')) ?>">Dashboard</a>
        <a class="btn btn-outline-secondary btn-sm" href="<?= htmlspecialchars(url('logout.php')) ?>">Logout</a>
      <?php else: ?>
        <a class="btn btn-primary btn-sm" href="<?= htmlspecialchars(url('login.php')) ?>">Login</a>
        <a class="btn btn-outline-primary btn-sm" href="<?= htmlspecialchars(url('register.php')) ?>">Sign up</a>
      <?php endif; ?>
    </div>
  </div>
</nav>
<div class="container">
