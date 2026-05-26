<?php

require __DIR__ . '/../lib/bootstrap.php';
require __DIR__ . '/../lib/layout.php';

$staff = current_staff();
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $body = trim($_POST['body'] ?? '');
    $publish_at = !empty($_POST['publish_at']) ? trim($_POST['publish_at']) : null;

    if ($title === '' || $body === '') {
        $error = 'Title and body are required.';
    } else {
        $readable_id = generate_readable_id();
        
        $stmt = db()->prepare('
            INSERT INTO documents (title, body, created_by, publish_at, readable_id)
            VALUES (?, ?, ?, ?, ?)
        ');
        $stmt->execute([$title, $body, $staff['id'], $publish_at, $readable_id]);
        $docId = (int) db()->lastInsertId();

        $details = ['title' => $title, 'readable_id' => $readable_id];
        if ($publish_at) {
            $details['publish_at'] = $publish_at;
        }
        audit_log('create', 'document', $docId, $details);

        header('Location: /admin.php?created=' . $docId . '&rid=' . urlencode($readable_id));
        exit;
    }
}

$search = trim($_GET['q'] ?? '');
$query = '
    SELECT d.*, s.name AS creator_name
    FROM documents d
    JOIN staff s ON s.id = d.created_by
';

if ($search !== '') {
    $query .= ' WHERE d.title LIKE ? OR d.readable_id LIKE ?';
    $stmt = db()->prepare($query . ' ORDER BY d.created_at DESC');
    $search_param = '%' . $search . '%';
    $stmt->execute([$search_param, $search_param]);
    $docs = $stmt->fetchAll();
} else {
    $docs = db()->query($query . ' ORDER BY d.created_at DESC')->fetchAll();
}

render_header('Admin', $staff);
?>

<h1 class="page-title">Admin</h1>
<p class="page-subtitle">Create documents and generate share links for recipients.</p>

<?php if (!empty($_GET['created'])): ?>
    <div class="banner banner-success">Document #<?= (int) $_GET['created'] ?> created with ID: <code><?= h($_GET['rid'] ?? '') ?></code></div>
<?php endif ?>

<?php if ($error): ?>
    <div class="banner banner-error"><?= h($error) ?></div>
<?php endif ?>

<section class="card">
    <h2 class="card-title">New document</h2>
    <form method="post">
        <div class="form-field">
            <label for="title">Title</label>
            <input type="text" id="title" name="title" required>
        </div>
        <div class="form-field">
            <label for="body">Body</label>
            <textarea id="body" name="body" required></textarea>
        </div>
        <div class="form-field">
            <label for="publish_at">Publish at (optional)</label>
            <input type="datetime-local" id="publish_at" name="publish_at">
        </div>
        <button type="submit" class="btn">Create document</button>
    </form>
</section>

<section class="card">
    <h2 class="card-title">Documents</h2>
    <div style="margin-bottom: 1.5rem;">
        <form method="get" style="display: flex; gap: 0.5rem;">
            <input type="text" name="q" placeholder="Search by title or ID..." value="<?= h($search) ?>" style="flex: 1; padding: 0.5rem; border: 1px solid var(--border); border-radius: var(--radius);">
            <button type="submit" class="btn" style="padding: 0.5rem 1rem;">Search</button>
            <?php if ($search !== ''): ?>
                <a href="/admin.php" class="btn" style="padding: 0.5rem 1rem; text-decoration: none;">Clear</a>
            <?php endif ?>
        </form>
    </div>
    <?php if (empty($docs)): ?>
        <p class="empty"><?= $search !== '' ? 'No documents match your search.' : 'No documents yet.' ?></p>
    <?php else: ?>
        <table class="data">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Title</th>
                    <th>Readable ID</th>
                    <th>Status</th>
                    <th>Creator</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($docs as $d): ?>
                    <tr>
                        <td class="id">#<?= (int) $d['id'] ?></td>
                        <td><?= h($d['title']) ?></td>
                        <td><code style="font-size: 0.85em; color: var(--accent);"><?= h($d['readable_id']) ?></code></td>
                        <td>
                            <?php if ($d['publish_at'] && strtotime($d['publish_at']) > time()): ?>
                                <span style="font-size: 0.85em; padding: 0.25rem 0.5rem; background: var(--warn-bg); color: var(--warn-text); border-radius: var(--radius);">
                                    Scheduled
                                </span>
                            <?php else: ?>
                                <span style="font-size: 0.85em; color: var(--text-muted);">Published</span>
                            <?php endif ?>
                        </td>
                        <td><?= h($d['creator_name']) ?></td>
                        <td><a href="/share.php?doc=<?= (int) $d['id'] ?>" class="btn-link">Create share →</a></td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    <?php endif ?>
</section>

<?php render_footer(); ?>
