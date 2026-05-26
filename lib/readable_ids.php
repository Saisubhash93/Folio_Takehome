<?php

function generate_readable_id(): string {
    $adjectives = [
        'quick', 'lazy', 'happy', 'bright', 'swift', 'calm', 'bold', 'grand',
        'smart', 'warm', 'gentle', 'fresh', 'clear', 'vital', 'keen', 'neat'
    ];
    
    $nouns = [
        'eagle', 'tiger', 'fox', 'bear', 'lion', 'wolf', 'hawk', 'shark',
        'deer', 'owl', 'puma', 'lynx', 'raven', 'cobra', 'storm', 'flame'
    ];
    
    $adj = $adjectives[array_rand($adjectives)];
    $noun = $nouns[array_rand($nouns)];
    $num = mt_rand(100, 999);
    
    return "{$adj}-{$noun}-{$num}";
}

function get_readable_id_for_document(int $doc_id): ?string {
    $stmt = db()->prepare('SELECT readable_id FROM documents WHERE id = ?');
    $stmt->execute([$doc_id]);
    $row = $stmt->fetch();
    return $row ? $row['readable_id'] : null;
}

function find_document_by_readable_id(string $id): ?array {
    $stmt = db()->prepare('SELECT * FROM documents WHERE readable_id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}
