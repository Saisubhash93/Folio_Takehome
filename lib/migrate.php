<?php

function ensure_migrations_table(): void {
    $pdo = db();
    $pdo->exec('
        CREATE TABLE IF NOT EXISTS migrations_run (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL UNIQUE,
            ran_at TEXT NOT NULL
        )
    ');
}

function run_migrations(): void {
    $pdo = db();
    ensure_migrations_table();

    $dir = __DIR__ . '/../migrations';
    if (!is_dir($dir)) {
        return;
    }

    $files = array_filter(scandir($dir), fn($f) => str_ends_with($f, '.php'));
    sort($files);

    $stmt = $pdo->prepare('SELECT name FROM migrations_run WHERE name = ?');
    
    foreach ($files as $file) {
        $stmt->execute([$file]);
        if ($stmt->fetch()) {
            continue;
        }

        require $dir . '/' . $file;
        
        $pdo->prepare('INSERT INTO migrations_run (name, ran_at) VALUES (?, datetime("now"))')
            ->execute([$file]);
    }
}
