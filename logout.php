<?php
// File: public/logout.php
require __DIR__ . '/_init.php';
Auth::logout();
header('Location: /'); exit;
