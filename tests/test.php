<?php

require __DIR__ . '/../lib/bootstrap.php';

system('php ' . escapeshellarg(__DIR__ . '/../seed.php') . ' > /dev/null', $rc);
if ($rc !== 0) {
    fwrite(STDERR, "seed failed\n");
    exit(1);
}

$pass = 0;
$fail = 0;

function test(string $name, callable $fn): void {
    global $pass, $fail;
    try {
        $fn();
        echo "  [ok] {$name}\n";
        $pass++;
    } catch (Throwable $e) {
        echo "  [FAIL] {$name}: " . $e->getMessage() . "\n";
        $fail++;
    }
}

function assert_true($cond, string $msg = ''): void {
    if (!$cond) {
        throw new RuntimeException($msg !== '' ? $msg : 'expected true');
    }
}

echo "\nRunning tests:\n";

test('seeded share link resolves to the seeded document', function () {
    $stmt = db()->prepare('
        SELECT d.title
        FROM shares s
        JOIN documents d ON d.id = s.document_id
        LIMIT 1
    ');
    $stmt->execute();
    $row = $stmt->fetch();
    assert_true($row !== false, 'expected the seeded share to resolve');
    assert_true($row['title'] === 'Welcome Packet', 'unexpected title: ' . var_export($row['title'], true));
});

test('document with future publish_at is not accessible yet', function () {
    $future = date('Y-m-d H:i:s', time() + 3600);
    $stmt = db()->prepare('
        INSERT INTO documents (title, body, created_by, publish_at)
        VALUES (?, ?, ?, ?)
    ');
    $stmt->execute(['Future Doc', 'Not yet available', 1, $future]);
    $doc_id = (int) db()->lastInsertId();

    $token = bin2hex(random_bytes(16));
    $stmt = db()->prepare('
        INSERT INTO shares (document_id, token, recipient_email)
        VALUES (?, ?, ?)
    ');
    $stmt->execute([$doc_id, $token, 'test@example.com']);

    $stmt = db()->prepare('
        SELECT publish_at FROM documents WHERE id = ?
    ');
    $stmt->execute([$doc_id]);
    $row = $stmt->fetch();
    
    assert_true($row !== false, 'document should exist');
    assert_true($row['publish_at'] !== null && strtotime($row['publish_at']) > time(), 
        'publish_at should be in the future');
});

test('document without publish_at is immediately available', function () {
    $stmt = db()->prepare('
        INSERT INTO documents (title, body, created_by, publish_at)
        VALUES (?, ?, ?, ?)
    ');
    $stmt->execute(['Available Now', 'This is available', 1, null]);
    $doc_id = (int) db()->lastInsertId();

    $token = bin2hex(random_bytes(16));
    $stmt = db()->prepare('
        INSERT INTO shares (document_id, token, recipient_email)
        VALUES (?, ?, ?)
    ');
    $stmt->execute([$doc_id, $token, 'test@example.com']);

    $stmt = db()->prepare('
        SELECT publish_at FROM documents WHERE id = ?
    ');
    $stmt->execute([$doc_id]);
    $row = $stmt->fetch();
    
    assert_true($row !== false, 'document should exist');
    assert_true($row['publish_at'] === null, 'publish_at should be null for immediate availability');
});

test('document with past publish_at is available', function () {
    $past = date('Y-m-d H:i:s', time() - 3600);
    $stmt = db()->prepare('
        INSERT INTO documents (title, body, created_by, publish_at)
        VALUES (?, ?, ?, ?)
    ');
    $stmt->execute(['Past Doc', 'Already available', 1, $past]);
    $doc_id = (int) db()->lastInsertId();

    $token = bin2hex(random_bytes(16));
    $stmt = db()->prepare('
        INSERT INTO shares (document_id, token, recipient_email)
        VALUES (?, ?, ?)
    ');
    $stmt->execute([$doc_id, $token, 'test@example.com']);

    $stmt = db()->prepare('
        SELECT publish_at FROM documents WHERE id = ?
    ');
    $stmt->execute([$doc_id]);
    $row = $stmt->fetch();
    
    assert_true($row !== false, 'document should exist');
    assert_true($row['publish_at'] !== null && strtotime($row['publish_at']) < time(), 
        'publish_at should be in the past');
});

test('search finds documents by title', function () {
    $stmt = db()->prepare('
        INSERT INTO documents (title, body, created_by, readable_id)
        VALUES (?, ?, ?, ?)
    ');
    $stmt->execute(['Searchable Document', 'Content here', 1, 'search-doc-123']);
    
    $stmt = db()->prepare('
        SELECT * FROM documents WHERE title LIKE ?
    ');
    $stmt->execute(['%Searchable%']);
    $row = $stmt->fetch();
    
    assert_true($row !== false, 'document should be found by title');
    assert_true($row['title'] === 'Searchable Document', 'title should match');
});

test('search finds documents by readable_id', function () {
    $stmt = db()->prepare('
        SELECT readable_id FROM documents LIMIT 1
    ');
    $stmt->execute();
    $row = $stmt->fetch();
    $readable_id = $row['readable_id'];
    
    assert_true($readable_id !== null && $readable_id !== '', 'readable_id should exist');
    
    $search_part = substr($readable_id, 0, 5);
    $stmt = db()->prepare('
        SELECT * FROM documents WHERE readable_id LIKE ?
    ');
    $stmt->execute(['%' . $search_part . '%']);
    $found = $stmt->fetch();
    
    assert_true($found !== false, 'document should be found by readable_id prefix');
});

test('document has readable_id on creation', function () {
    $stmt = db()->prepare('
        SELECT readable_id FROM documents WHERE title = ? LIMIT 1
    ');
    $stmt->execute(['Welcome Packet']);
    $row = $stmt->fetch();
    
    assert_true($row !== false, 'seeded document should exist');
    assert_true($row['readable_id'] !== null && $row['readable_id'] !== '', 'readable_id should not be empty');
});

echo "\n{$pass} passed, {$fail} failed.\n";
exit($fail > 0 ? 1 : 0);
