// File: public/_init.php
<?php
require_once __DIR__ . '/../src/Db.php';
require_once __DIR__ . '/../src/Auth.php';
require_once __DIR__ . '/../src/SeoAnalyzer.php';

$config = require __DIR__ . '/../config.php';
Auth::start();
$pdo = Db::get();
$user = Auth::user();

$base = rtrim($config->base_url ?? '', '/');

function url(string $path, array $params = []): string {
    global $base;
    $path = '/' . ltrim($path, '/');
    $query = $params ? '?' . http_build_query($params) : '';
    return ($base !== '' ? $base : '') . $path . $query;
}
