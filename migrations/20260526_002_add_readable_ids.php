<?php

$pdo = db();

$pdo->exec('
    ALTER TABLE documents ADD COLUMN readable_id TEXT DEFAULT NULL
');
