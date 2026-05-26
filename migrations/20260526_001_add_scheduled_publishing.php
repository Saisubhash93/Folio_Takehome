<?php

$pdo = db();

$pdo->exec('
    ALTER TABLE documents ADD COLUMN publish_at TEXT DEFAULT NULL
');
