<?php
$pageTitle   = 'SurfCrew - Community';
$currentPage = 'community.php';
$pageCss     = 'community.css';

// DATABASE PLAN:
//   Step 1. require __DIR__ . '/../includes/db.php';   // gives us $pdo
//   Step 2. Replace $posts / $comments / $opened below with queries
//           (filter by category, search text, and "my discussions").
//   Step 3. Add post / comment submit and delete with INSERT / DELETE using $pdo.
// UNTIL THEN: plain empty arrays, so the page shows its empty states.

$categories  = ['General Discussion', 'Surf Conditions', 'Local Knowledge', 'Crew Recruitment'];
$currentUser = null; // Once the user is logged in, set this to the current user's username

// Each post:    ['id', 'user', 'title', 'body', 'date', 'comments']
// Each comment: ['id', 'user', 'date', 'text']
$posts    = [];
$comments = [];
$opened   = []; // The post currently open for viewing comments (same keys as a post)

$active = $_GET['category'] ?? $categories[0];
if (!in_array($active, $categories)) {
    $active = $categories[0];
}

$search   = trim($_GET['q'] ?? '');
$mineOnly = isset($_GET['mine']);
$openedId = (int)($_GET['post'] ?? 0);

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
        <label for="q">Search discussions</label>
        <div class="search-row">
            <input type="text" id="q" name="q" value="<?= htmlspecialchars($search) ?>"
                   placeholder="Search by title, topic, or keyword">
            <button type="submit" class="btn btn-outline">Search</button>
        </div>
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
                <select class="sort" name="sort" aria-label="Sort">
                    <option>Sort: Most recent</option>
                    <option>Sort: Most comments</option>
                </select>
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
                                <form method="post" action="">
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