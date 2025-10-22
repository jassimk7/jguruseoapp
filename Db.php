<?php
// File: src/Db.php
// Simple PDO wrapper.

class Db {
    private static $pdo;

    public static function get(): PDO {
        if (!self::$pdo) {
            $c = require __DIR__ . '/../config.php';
            $cfg = $c->db;
            self::$pdo = new PDO($cfg->dsn, $cfg->user, $cfg->pass, $cfg->options);
        }
        return self::$pdo;
    }
}
