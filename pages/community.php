<?php
$pageTitle   = 'SurfCrew - Community';
$currentPage = 'community.php';
$pageCss     = 'community.css';

session_start();   // must run before any HTML, same as account.php
require __DIR__ . '/../includes/db.php';   // gives us $pdo

// Who is logged in? account.php stores their id in $_SESSION['user_id'].
$currentUserId = $_SESSION['user_id'] ?? null;
$currentUser   = null;   // their username, or null when logged out
if ($currentUserId) {
    $stmt = $pdo->prepare('SELECT username FROM users WHERE user_id = ?');
    $stmt->execute([$currentUserId]);
    $currentUser = $stmt->fetchColumn() ?: null;
}

// Categories come from the database
$categories = $pdo->query('SELECT name FROM categories ORDER BY category_id')
                  ->fetchAll(PDO::FETCH_COLUMN);

$active = $_GET['category'] ?? ($categories[0] ?? '');
if (!in_array($active, $categories)) {
    $active = $categories[0] ?? '';
}

$search   = trim($_GET['q'] ?? '');
$mineOnly = isset($_GET['mine']);
$openedId = (int)($_GET['post'] ?? 0);

// ---------- Handle forms: new post, new comment, delete comment ----------
// Forms post back to this page; we do the database work, then redirect so a
// browser refresh can't submit the same form twice.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$currentUserId) {
        header('Location: account.php');   // must be logged in
        exit;
    }

    // Delete a comment: only the comment's own author can remove it
    if (isset($_POST['delete_comment'])) {
        $stmt = $pdo->prepare('DELETE FROM comments WHERE comment_id = ? AND author_id = ?');
        $stmt->execute([(int)$_POST['delete_comment'], $currentUserId]);
        header('Location: community.php?category=' . urlencode($active) . '&post=' . $openedId);
        exit;
    }

    // Add a comment to the opened post
    if (isset($_POST['comment'])) {
        $text = trim($_POST['comment']);
        if ($text !== '' && $openedId) {
            $stmt = $pdo->prepare('SELECT 1 FROM posts WHERE post_id = ?');
            $stmt->execute([$openedId]);
            if ($stmt->fetchColumn()) {
                $stmt = $pdo->prepare('INSERT INTO comments (post_id, author_id, body) VALUES (?, ?, ?)');
                $stmt->execute([$openedId, $currentUserId, mb_substr($text, 0, 2000)]);
            }
        }
        header('Location: community.php?category=' . urlencode($active) . '&post=' . $openedId);
        exit;
    }

    // Create a new post from the pop-up
    if (isset($_POST['title'], $_POST['body'])) {
        $title    = trim($_POST['title']);
        $body     = trim($_POST['body']);
        $category = $_POST['category'] ?? '';

        $stmt = $pdo->prepare('SELECT category_id FROM categories WHERE name = ?');
        $stmt->execute([$category]);
        $categoryId = $stmt->fetchColumn();

        if ($title !== '' && strlen($title) <= 150 && $body !== '' && $categoryId) {
            $stmt = $pdo->prepare('INSERT INTO posts (category_id, author_id, title, body) VALUES (?, ?, ?, ?)');
            $stmt->execute([$categoryId, $currentUserId, $title, $body]);
            header('Location: community.php?category=' . urlencode($category) . '&post=' . $pdo->lastInsertId());
            exit;
        }
        header('Location: community.php?category=' . urlencode($active));
        exit;
    }
}

// Sort values are a whitelist. The query never uses the raw request value.
$sorts = [
    'newest'   => 'p.created_at DESC',
    'oldest'   => 'p.created_at ASC',
    'comments' => 'comments DESC, p.created_at DESC',
];
$sort = $_GET['sort'] ?? 'newest';
if (!is_string($sort) || !isset($sorts[$sort])) {
    $sort = 'newest';
}

// Posts in the active category, with a comment count
$sql = "SELECT p.post_id AS id,
               u.username AS `user`,
               p.title,
               p.body,
               DATE_FORMAT(p.created_at, '%b %e, %Y') AS `date`,
               COUNT(c.comment_id) AS comments
        FROM posts p
        JOIN categories cat ON cat.category_id = p.category_id
        JOIN users u        ON u.user_id = p.author_id
        LEFT JOIN comments c ON c.post_id = p.post_id
        WHERE cat.name = :category";
$params = [':category' => $active];

if ($search !== '') {
    $sql .= " AND (p.title LIKE :like_title OR p.body LIKE :like_body)";
    $params[':like_title'] = '%' . $search . '%';
    $params[':like_body']  = '%' . $search . '%';
}
if ($mineOnly) {
    $sql .= " AND u.username = :me";
    $params[':me'] = $currentUser ?? '';   // nobody logged in = no results
}

$sql .= " GROUP BY p.post_id, u.username, p.title, p.body, p.created_at
          ORDER BY " . $sorts[$sort];

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$posts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// The opened post and its comments
$opened   = [];
$comments = [];
if ($openedId) {
    $stmt = $pdo->prepare(
        "SELECT p.post_id AS id,
                u.username AS `user`,
                p.title,
                p.body,
                DATE_FORMAT(p.created_at, '%b %e, %Y') AS `date`
         FROM posts p
         JOIN users u ON u.user_id = p.author_id
         WHERE p.post_id = :id"
    );
    $stmt->execute([':id' => $openedId]);
    $opened = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

    if ($opened) {
        $stmt = $pdo->prepare(
            "SELECT c.comment_id AS id,
                    u.username AS `user`,
                    DATE_FORMAT(c.created_at, '%b %e, %Y') AS `date`,
                    c.body AS `text`
             FROM comments c
             JOIN users u ON u.user_id = c.author_id
             WHERE c.post_id = :post_id
             ORDER BY c.created_at"
        );
        $stmt->execute([':post_id' => $openedId]);
        $comments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

// Two-letter avatar text: Sam_Rivera -> SR
function initials($name) {
    $parts = explode('_', $name);
    return strtoupper(substr($parts[0], 0, 1) . substr($parts[1] ?? '', 0, 1));
}

require __DIR__ . '/../includes/header.php';
?>

<div class="community">

    <div class="page-header">
        <div>
            <h1>Community Discussions</h1>
            <p class="subtitle">Ask questions, share local knowledge, and find your next surf crew.</p>
        </div>
        <button type="button" class="btn btn-gold" id="open-post">Create New Post</button>
    </div>

    <form class="search" method="get" action="community.php">
        <input type="hidden" name="category" value="<?= htmlspecialchars($active) ?>">
        <?php if ($mineOnly): ?>
            <input type="hidden" name="mine" value="1">
        <?php endif; ?>
        <label for="q">Search discussions</label>
        <div class="search-row">
            <input type="text" id="q" name="q" value="<?= htmlspecialchars($search) ?>"
                   placeholder="Search by title, topic, or keyword">
            <button type="submit" class="btn btn-outline">Search</button>
        </div>
        <select class="sort" name="sort" aria-label="Sort">
            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option>
            <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Oldest</option>
            <option value="comments" <?= $sort === 'comments' ? 'selected' : '' ?>>Most comments</option>
        </select>
    </form>

    <div class="layout">

        <aside class="categories">
            <h2>Categories</h2>
            <?php foreach ($categories as $cat): ?>
                <a class="cat <?= $cat === $active ? 'active' : '' ?>"
                   href="?category=<?= urlencode($cat) ?>"><?= htmlspecialchars($cat) ?></a>
            <?php endforeach; ?>
            <p class="guidelines">Community guidelines: be respectful, share safely, and look after each other.</p>
        </aside>

        <div class="content">
            <div class="list-header">
                <h2><?= htmlspecialchars($active) ?></h2>
                <div class="tabs">
                    <a class="tab <?= !$mineOnly ? 'active' : '' ?>"
                       href="?category=<?= urlencode($active) ?>">All</a>
                    <a class="tab <?= $mineOnly ? 'active' : '' ?>"
                       href="?category=<?= urlencode($active) ?>&mine=1">My discussions</a>
                </div>
            </div>

            <?php if (!$posts): ?>
                <p class="empty">No discussions yet. Be the first to post.</p>
            <?php endif; ?>

            <?php foreach ($posts as $p): ?>
                <a class="card post <?= (int)$p['id'] === $openedId ? 'selected' : '' ?>"
                   href="?category=<?= urlencode($active) ?>&post=<?= (int)$p['id'] ?>">
                    <div class="avatar"><?= htmlspecialchars(initials($p['user'])) ?></div>
                    <div class="post-main">
                        <div class="post-top">
                            <span class="user"><?= htmlspecialchars($p['user']) ?></span>
                            <span class="meta"><?= htmlspecialchars($p['date']) ?> · <?= (int)$p['comments'] ?> comments</span>
                        </div>
                        <div class="post-title"><?= htmlspecialchars($p['title']) ?></div>
                        <div class="post-body"><?= htmlspecialchars($p['body']) ?></div>
                    </div>
                </a>
            <?php endforeach; ?>

            <?php if ($opened): ?>
                <section class="card opened">
                    <p class="crumb">Opened discussion · <?= htmlspecialchars($active) ?></p>
                    <h3><?= htmlspecialchars($opened['title']) ?></h3>
                    <p class="opened-body">
                        <?= htmlspecialchars($opened['user']) ?> · <?= htmlspecialchars($opened['date']) ?>
                        — <?= htmlspecialchars($opened['body']) ?>
                    </p>

                    <?php foreach ($comments as $c): ?>
                        <div class="comment">
                            <div class="avatar"><?= htmlspecialchars(initials($c['user'])) ?></div>
                            <div class="comment-main">
                                <div class="comment-top"><?= htmlspecialchars($c['user']) ?> · <?= htmlspecialchars($c['date']) ?></div>
                                <div><?= htmlspecialchars($c['text']) ?></div>
                            </div>
                            <?php if ($currentUser && $c['user'] === $currentUser): ?>
                                <form method="post" action="" onsubmit="return confirm('Delete this comment?');">
                                    <button type="submit" name="delete_comment" value="<?= (int)$c['id'] ?>"
                                            class="btn btn-danger">Delete</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>

                    <?php if ($currentUser): ?>
                        <form class="reply" method="post" action="">
                            <label for="comment">Your comment · <?= htmlspecialchars($currentUser) ?></label>
                            <div class="reply-row">
                                <input type="text" id="comment" name="comment" placeholder="Write a helpful reply…">
                                <button type="submit" class="btn btn-gold">Submit comment</button>
                            </div>
                        </form>
                    <?php else: ?>
                        <p class="empty"><a href="account.php">Log in</a> to comment.</p>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
        </div><!-- end .content -->

    </div><!-- end .layout -->

    <!-- New post pop-up. Opened by js/community.js -->
    <dialog id="post-dialog" class="modal">
        <form class="modal-body" method="post" action="community.php">
            <div class="modal-header">
                <h2>Create New Post</h2>
                <button type="button" class="btn btn-outline modal-close" id="close-post" aria-label="Close">&times;</button>
            </div>

            <label for="post-title">Title</label>
            <input type="text" id="post-title" name="title" maxlength="120" required>

            <label for="post-category">Category</label>
            <select id="post-category" name="category">
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= htmlspecialchars($cat) ?>" <?= $cat === $active ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="post-body">Body</label>
            <textarea id="post-body" name="body" rows="4" required></textarea>

            <div class="modal-actions">
                <button type="button" class="btn btn-outline" id="cancel-post">Cancel</button>
                <button type="submit" class="btn btn-gold">Publish Post</button>
            </div>
        </form>
    </dialog>

</div><!-- end .community -->

<script src="../js/community.js"></script>

<?php require __DIR__ . '/../includes/footer.php'; ?>