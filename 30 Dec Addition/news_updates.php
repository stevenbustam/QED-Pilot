<?php
declare(strict_types=1);

session_start();

// Replace these with your database credentials.
// If you already have a PDO connection file, require it here instead.
$dbHost = 'localhost';
$dbName = 'qedpilot_db';
$dbUser = 'root';
$dbPass = '';

try {
    $pdo = new PDO(
        "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4",
        $dbUser,
        $dbPass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Could not connect to the database.');
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function postText(string $key): string
{
    return isset($_POST[$key]) && is_string($_POST[$key])
        ? trim($_POST[$key])
        : '';
}

function formatDate(string $date): string
{
    return date('d M Y, H:i', strtotime($date));
}

$userId = filter_var(
    $_SESSION['user_id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$newsId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if (isset($_GET['id']) && !$newsId) {
    http_response_code(404);
    exit('News update not found.');
}

if (empty($_SESSION['news_csrf'])) {
    $_SESSION['news_csrf'] = bin2hex(random_bytes(32));
}

$error = '';
$title = '';
$content = '';
$replyContent = '';
$news = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = postText('action');

    if (!$userId) {
        http_response_code(403);
        $error = 'Log in to post.';
    } elseif (!hash_equals($_SESSION['news_csrf'], postText('csrf'))) {
        http_response_code(403);
        $error = 'Your session token expired. Refresh the page and try again.';
    } elseif ($action === 'create' && !$newsId) {
        $title = postText('title');
        $content = postText('content');

        if ($title === '' || $content === '') {
            $error = 'Enter a title and content.';
        } elseif (mb_strlen($title, 'UTF-8') > 255) {
            $error = 'The title must be 255 characters or fewer.';
        } elseif (strlen($content) > 65535) {
            $error = 'The content is too long.';
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO news_updates (user_id, title, content)
                 VALUES (?, ?, ?)'
            );
            $stmt->execute([$userId, $title, $content]);

            $newId = $pdo->lastInsertId();
            header("Location: news_updates.php?id={$newId}", true, 303);
            exit;
        }
    } elseif ($action === 'reply' && $newsId) {
        $replyContent = postText('content');

        if ($replyContent === '') {
            $error = 'Enter a reply.';
        } elseif (strlen($replyContent) > 65535) {
            $error = 'The reply is too long.';
        } else {
            // Insert only if the parent update still exists.
            $stmt = $pdo->prepare(
                'INSERT INTO news_updates_replies
                    (news_update_id, user_id, content)
                 SELECT id, ?, ?
                 FROM news_updates
                 WHERE id = ?'
            );
            $stmt->execute([$userId, $replyContent, $newsId]);

            if ($stmt->rowCount() === 0) {
                http_response_code(404);
                exit('News update not found.');
            }

            header("Location: news_updates.php?id={$newsId}#replies", true, 303);
            exit;
        }
    } else {
        http_response_code(400);
        $error = 'Invalid action.';
    }
}

$replies = [];
$updates = [];

if ($newsId) {
    $stmt = $pdo->prepare(
        'SELECT n.id, n.title, n.content, n.created_at, u.username
         FROM news_updates n
         JOIN users u ON u.id = n.user_id
         WHERE n.id = ?'
    );
    $stmt->execute([$newsId]);
    $news = $stmt->fetch();

    if (!$news) {
        http_response_code(404);
        exit('News update not found.');
    }

    $stmt = $pdo->prepare(
        'SELECT r.id, r.content, r.created_at, u.username
         FROM news_updates_replies r
         JOIN users u ON u.id = r.user_id
         WHERE r.news_update_id = ?
         ORDER BY r.created_at ASC, r.id ASC'
    );
    $stmt->execute([$newsId]);
    $replies = $stmt->fetchAll();
} else {
    $stmt = $pdo->query(
        'SELECT n.id, n.title, n.content, n.created_at, u.username,
                (SELECT COUNT(*)
                 FROM news_updates_replies r
                 WHERE r.news_update_id = n.id) AS reply_count
         FROM news_updates n
         JOIN users u ON u.id = n.user_id
         ORDER BY n.created_at DESC, n.id DESC'
    );
    $updates = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $news ? e($news['title']) : 'News & Updates' ?> | QED Pilot</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="site-header">
    <a class="site-title" href="news_updates.php">QED Pilot</a>
    <div class="site-description">A classic butler that delivers only mathterpieces</div>
</header>

<nav aria-label="Main navigation">
    <ul>
      <li><a href="home.php">Home</a></li>
      <li><a href="">Contests</a></li>
      <li><a href="">Practice</a></li>
      <li><a href="">Materials</a></li>
      <li><a href="forum.php" class="active">Forum</a></li>
    </ul>
</nav>

<div class="container">
    <div class="layout">

        <aside class="sidebar">
            <h2>Forum Navigation</h2>
            <ul>
                <li><a href="news_updates.php">All news updates</a></li>
                <?php if ($userId && !$newsId): ?>
                    <li><a href="#new-update">Post an update</a></li>
                <?php endif; ?>
                <?php if ($newsId): ?>
                    <li><a href="#replies">Replies</a></li>
                <?php endif; ?>
            </ul>
        </aside>

        <main>
            <div class="breadcrumbs">
                <a href="news_updates.php">News &amp; Updates</a>
                <?php if ($news): ?>
                    &rsaquo; <?= e($news['title']) ?>
                <?php endif; ?>
            </div>

            <?php if ($error !== ''): ?>
                <blockquote role="alert"><?= e($error) ?></blockquote>
            <?php endif; ?>

            <?php if ($news): ?>

                <h1><?= e($news['title']) ?></h1>

                <article class="post">
                    <div class="post-header">
                        Posted <?= e(formatDate($news['created_at'])) ?>
                    </div>
                    <div class="post-body">
                        <div class="post-author">
                            <div class="post-username"><?= e($news['username']) ?></div>
                            <div class="meta">Author</div>
                        </div>
                        <div class="post-content">
                            <?= nl2br(e($news['content'])) ?>
                        </div>
                    </div>
                </article>

                <h2 id="replies">Replies (<?= count($replies) ?>)</h2>

                <?php if (!$replies): ?>
                    <p class="muted">No replies yet.</p>
                <?php endif; ?>

                <?php foreach ($replies as $reply): ?>
                    <article class="post" id="reply-<?= (int) $reply['id'] ?>">
                        <div class="post-header">
                            Posted <?= e(formatDate($reply['created_at'])) ?>
                        </div>
                        <div class="post-body">
                            <div class="post-author">
                                <div class="post-username"><?= e($reply['username']) ?></div>
                            </div>
                            <div class="post-content">
                                <?= nl2br(e($reply['content'])) ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>

                <?php if ($userId): ?>
                    <section class="panel">
                        <h2>Post a Reply</h2>
                        <form method="post" action="news_updates.php?id=<?= (int) $newsId ?>">
                            <input type="hidden" name="csrf" value="<?= e($_SESSION['news_csrf']) ?>">
                            <input type="hidden" name="action" value="reply">

                            <label for="reply-content">Reply</label>
                            <textarea id="reply-content" name="content" required><?= e($replyContent) ?></textarea>

                            <p><button type="submit" class="button-primary">Post Reply</button></p>
                        </form>
                    </section>
                <?php else: ?>
                    <p class="muted">Log in to reply.</p>
                <?php endif; ?>

                <p><a href="news_updates.php">&larr; Back to all updates</a></p>

            <?php else: ?>

                <h1>News &amp; Updates</h1>
                <p class="muted">Announcements and the latest community updates.</p>

                <?php if ($userId): ?>
                    <section class="panel" id="new-update">
                        <h2>Post a News Update</h2>
                        <form method="post" action="news_updates.php">
                            <input type="hidden" name="csrf" value="<?= e($_SESSION['news_csrf']) ?>">
                            <input type="hidden" name="action" value="create">

                            <p>
                                <label for="title">Title</label>
                                <input type="text" id="title" name="title"
                                       maxlength="255" value="<?= e($title) ?>" required>
                            </p>

                            <p>
                                <label for="content">Content</label>
                                <textarea id="content" name="content" required><?= e($content) ?></textarea>
                            </p>

                            <button type="submit" class="button-primary">Publish Update</button>
                        </form>
                    </section>
                <?php endif; ?>

                <section class="forum">
                    <div class="forum-header">Latest Updates</div>

                    <?php if (!$updates): ?>
                        <p class="muted" style="padding: 0 14px;">No news updates yet.</p>
                    <?php endif; ?>

                    <?php foreach ($updates as $update): ?>
                        <div class="forum-row">
                            <div>
                                <div class="forum-title">
                                    <a href="news_updates.php?id=<?= (int) $update['id'] ?>">
                                        <?= e($update['title']) ?>
                                    </a>
                                </div>
                                <div class="forum-description">
                                    Posted by <?= e($update['username']) ?>
                                </div>
                            </div>

                            <div class="forum-stats">
                                <?= (int) $update['reply_count'] ?> replies
                            </div>

                            <div class="forum-stats">
                                <a href="news_updates.php?id=<?= (int) $update['id'] ?>#replies">View replies</a>
                            </div>

                            <div class="forum-latest">
                                <?= e(formatDate($update['created_at'])) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </section>

            <?php endif; ?>
        </main>
    </div>
</div>



</body>
<footer class="site-footer">

    &copy; <?= date('Y') ?> QED Pilot

  </footer>
</html>