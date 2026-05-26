<?php

require __DIR__ . '/../lib/bootstrap.php';
require __DIR__ . '/../lib/layout.php';

$token = $_GET['token'] ?? '';

$stmt = db()->prepare('
    SELECT d.*, s.recipient_email
    FROM shares s
    JOIN documents d ON d.id = s.document_id
    WHERE s.token = ?
');
$stmt->execute([$token]);
$doc = $stmt->fetch();

if (!$doc) {
    http_response_code(404);
    render_header('Not found');
    ?>
    <div class="centered-message">
        <h1>Share link not found</h1>
        <p>The link you used is invalid or has been removed.</p>
    </div>
    <?php
    render_footer();
    exit;
}

$is_scheduled = $doc['publish_at'] && strtotime($doc['publish_at']) > time();

render_header($doc['title']);
?>

<h1 class="page-title"><?= h($doc['title']) ?></h1>
<p class="meta">Shared with <?= h($doc['recipient_email']) ?></p>

<?php if ($is_scheduled): ?>
    <div class="banner banner-warn">
        This document will be available starting <?= h(date('F j, Y \a\t g:i A', strtotime($doc['publish_at']))) ?>.
    </div>
<?php else: ?>
    <pre class="doc-body"><?= h($doc['body']) ?></pre>
<?php endif ?>

<?php render_footer(); ?>
