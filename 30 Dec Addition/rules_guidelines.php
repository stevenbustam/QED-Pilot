<?php
declare(strict_types=1);

session_start();

// =====================================
// DATABASE CONNECTION
// =====================================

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

// =====================================
// HELPER FUNCTIONS
// =====================================

function e($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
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

// =====================================
// USER AUTHENTICATION
// =====================================

$userId = filter_var(
    $_SESSION['user_id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if ($userId) {
    $stmt = $pdo->prepare(
        'SELECT id FROM users WHERE id = ?'
    );

    $stmt->execute([$userId]);

    if (!$stmt->fetch()) {
        $userId = null;
    }
}

// =====================================
// GUIDELINE ID
// =====================================

$guidelineId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if (isset($_GET['id']) && !$guidelineId) {
    http_response_code(404);
    exit('Guideline not found.');
}

// =====================================
// CSRF PROTECTION
// =====================================

if (empty($_SESSION['rules_csrf'])) {
    $_SESSION['rules_csrf'] = bin2hex(random_bytes(32));
}

$error = '';
$title = '';
$content = '';
$replyContent = '';

$guideline = null;
$guidelines = [];
$replies = [];

// =====================================
// HANDLE FORM SUBMISSIONS
// =====================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = postText('action');

    if (!$userId) {
        http_response_code(403);
        $error = 'Log in to participate.';

    } elseif (
        !hash_equals(
            $_SESSION['rules_csrf'],
            postText('csrf')
        )
    ) {
        http_response_code(403);
        $error = 'Your session expired. Refresh and try again.';

    }

    // =================================
    // CREATE GUIDELINE
    // =================================

    elseif ($action === 'create' && !$guidelineId) {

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
                'INSERT INTO rules_guidelines
                    (user_id, title, content)
                 VALUES (?, ?, ?)'
            );

            $stmt->execute([
                $userId,
                $title,
                $content
            ]);

            $newId = $pdo->lastInsertId();

            header(
                "Location: rules_guidelines.php?id={$newId}",
                true,
                303
            );

            exit;
        }

    }

    // =================================
    // CREATE REPLY
    // =================================

    elseif ($action === 'reply' && $guidelineId) {

        $replyContent = postText('content');

        if ($replyContent === '') {
            $error = 'Enter a reply.';

        } elseif (strlen($replyContent) > 65535) {
            $error = 'The reply is too long.';

        } else {

            $stmt = $pdo->prepare(
                'INSERT INTO rules_guidelines_replies
                    (rules_guidelines_id, user_id, content)

                 SELECT id, ?, ?
                 FROM rules_guidelines
                 WHERE id = ?'
            );

            $stmt->execute([
                $userId,
                $replyContent,
                $guidelineId
            ]);

            if ($stmt->rowCount() === 0) {
                http_response_code(404);
                exit('Guideline not found.');
            }

            header(
                "Location: rules_guidelines.php?id={$guidelineId}#replies",
                true,
                303
            );

            exit;
        }

    } else {

        http_response_code(400);
        $error = 'Invalid action.';
    }
}

// =====================================
// LOAD INDIVIDUAL GUIDELINE
// =====================================

if ($guidelineId) {

    $stmt = $pdo->prepare(
        'SELECT
            g.id,
            g.title,
            g.content,
            g.created_at,
            u.username

         FROM rules_guidelines g

         JOIN users u
            ON u.id = g.user_id

         WHERE g.id = ?'
    );

    $stmt->execute([$guidelineId]);

    $guideline = $stmt->fetch();

    if (!$guideline) {
        http_response_code(404);
        exit('Guideline not found.');
    }

    // Load replies

    $stmt = $pdo->prepare(
        'SELECT
            r.id,
            r.content,
            r.created_at,
            u.username

         FROM rules_guidelines_replies r

         JOIN users u
            ON u.id = r.user_id

         WHERE r.rules_guidelines_id = ?

         ORDER BY r.created_at ASC, r.id ASC'
    );

    $stmt->execute([$guidelineId]);

    $replies = $stmt->fetchAll();

// =====================================
// LOAD ALL GUIDELINES
// =====================================

} else {

    $stmt = $pdo->query(
        'SELECT
            g.id,
            g.title,
            g.content,
            g.created_at,
            u.username,

            (
                SELECT COUNT(*)
                FROM rules_guidelines_replies r
                WHERE r.rules_guidelines_id = g.id
            ) AS reply_count

         FROM rules_guidelines g

         JOIN users u
            ON u.id = g.user_id

         ORDER BY g.created_at DESC, g.id DESC'
    );

    $guidelines = $stmt->fetchAll();
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>
        <?= $guideline
            ? e($guideline['title'])
            : 'Rules & Guidelines'
        ?> | QED Pilot
    </title>

    <link rel="stylesheet" href="style.css">

</head>

<body>

<!-- =====================================
     HEADER
===================================== -->

<header class="site-header">

    <a class="site-title" href="rules_guidelines.php">
        QED Pilot
    </a>

    <div class="site-description">
        A classic butler that delivers only mathterpieces
    </div>

</header>

<!-- =====================================
     NAVIGATION
===================================== -->

<nav aria-label="Main navigation">

    <ul>

        <li><a href="home.php">Home</a></li>
        <li><a href="">Contests</a></li>
        <li><a href="">Practice</a></li>
        <li><a href="">Materials</a></li>
        <li><a href="forum.php" class="active">Forum</a></li>

    </ul>

</nav>

<!-- =====================================
     MAIN LAYOUT
===================================== -->

<div class="container">

    <div class="layout">

        <!-- SIDEBAR -->

        <aside class="sidebar">

            <h2>Forum Navigation</h2>

            <ul>

                <li>
                    <a href="rules_guidelines.php">
                        All Guidelines
                    </a>
                </li>

                <?php if ($userId && !$guidelineId): ?>

                    <li>
                        <a href="#new-guideline">
                            Create Guideline
                        </a>
                    </li>

                <?php endif; ?>

                <?php if ($guidelineId): ?>

                    <li>
                        <a href="#replies">
                            Replies
                        </a>
                    </li>

                <?php endif; ?>

            </ul>

        </aside>

        <!-- MAIN CONTENT -->

        <main>

            <!-- BREADCRUMBS -->

            <div class="breadcrumbs">

                <a href="rules_guidelines.php">
                    Rules &amp; Guidelines
                </a>

                <?php if ($guideline): ?>

                    &rsaquo;

                    <?= e($guideline['title']) ?>

                <?php endif; ?>

            </div>

            <!-- ERROR MESSAGE -->

            <?php if ($error !== ''): ?>

                <blockquote role="alert">
                    <?= e($error) ?>
                </blockquote>

            <?php endif; ?>


            <?php if ($guideline): ?>

                <!-- =================================
                     INDIVIDUAL GUIDELINE
                ================================== -->

                <h1>
                    <?= e($guideline['title']) ?>
                </h1>

                <article class="post">

                    <div class="post-header">

                        Posted
                        <?= e(formatDate($guideline['created_at'])) ?>

                    </div>

                    <div class="post-body">

                        <div class="post-author">

                            <div class="post-username">
                                <?= e($guideline['username']) ?>
                            </div>

                            <div class="meta">
                                Author
                            </div>

                        </div>

                        <div class="post-content">

                            <?= nl2br(e($guideline['content'])) ?>

                        </div>

                    </div>

                </article>


                <!-- =================================
                     REPLIES
                ================================== -->

                <h2 id="replies">
                    Replies (<?= count($replies) ?>)
                </h2>

                <?php if (!$replies): ?>

                    <p class="muted">
                        No replies yet.
                    </p>

                <?php endif; ?>


                <?php foreach ($replies as $reply): ?>

                    <article class="post"
                             id="reply-<?= (int) $reply['id'] ?>">

                        <div class="post-header">

                            Posted
                            <?= e(formatDate($reply['created_at'])) ?>

                        </div>

                        <div class="post-body">

                            <div class="post-author">

                                <div class="post-username">
                                    <?= e($reply['username']) ?>
                                </div>

                            </div>

                            <div class="post-content">

                                <?= nl2br(e($reply['content'])) ?>

                            </div>

                        </div>

                    </article>

                <?php endforeach; ?>


                <!-- =================================
                     REPLY FORM
                ================================== -->

                <?php if ($userId): ?>

                    <section class="panel">

                        <h2>Post a Reply</h2>

                        <form
                            method="post"
                            action="rules_guidelines.php?id=<?= (int) $guidelineId ?>"
                        >

                            <input
                                type="hidden"
                                name="csrf"
                                value="<?= e($_SESSION['rules_csrf']) ?>"
                            >

                            <input
                                type="hidden"
                                name="action"
                                value="reply"
                            >

                            <label for="reply-content">
                                Reply
                            </label>

                            <textarea
                                id="reply-content"
                                name="content"
                                required
                            ><?= e($replyContent) ?></textarea>

                            <p>

                                <button
                                    type="submit"
                                    class="button-primary"
                                >
                                    Post Reply
                                </button>

                            </p>

                        </form>

                    </section>

                <?php else: ?>

                    <p class="muted">
                        Log in to reply.
                    </p>

                <?php endif; ?>


                <p>

                    <a href="rules_guidelines.php">
                        &larr; Back to all guidelines
                    </a>

                </p>


            <?php else: ?>

                <!-- =================================
                     GUIDELINES INDEX
                ================================== -->

                <h1>
                    Rules &amp; Guidelines
                </h1>

                <p class="muted">
                    Community rules, policies and guidelines.
                </p>


                <!-- =================================
                     CREATE GUIDELINE FORM
                ================================== -->

                <?php if ($userId): ?>

                    <section class="panel" id="new-guideline">

                        <h2>Create a Guideline</h2>

                        <form
                            method="post"
                            action="rules_guidelines.php"
                        >

                            <input
                                type="hidden"
                                name="csrf"
                                value="<?= e($_SESSION['rules_csrf']) ?>"
                            >

                            <input
                                type="hidden"
                                name="action"
                                value="create"
                            >

                            <p>

                                <label for="title">
                                    Title
                                </label>

                                <input
                                    type="text"
                                    id="title"
                                    name="title"
                                    maxlength="255"
                                    value="<?= e($title) ?>"
                                    required
                                >

                            </p>

                            <p>

                                <label for="content">
                                    Content
                                </label>

                                <textarea
                                    id="content"
                                    name="content"
                                    required
                                ><?= e($content) ?></textarea>

                            </p>

                            <button
                                type="submit"
                                class="button-primary"
                            >
                                Publish Guideline
                            </button>

                        </form>

                    </section>

                <?php endif; ?>


                <!-- =================================
                     GUIDELINES LIST
                ================================== -->

                <section class="forum">

                    <div class="forum-header">
                        Community Rules &amp; Guidelines
                    </div>


                    <?php if (!$guidelines): ?>

                        <p class="muted" style="padding: 0 14px;">
                            No guidelines have been published yet.
                        </p>

                    <?php endif; ?>


                    <?php foreach ($guidelines as $item): ?>

                        <div class="forum-row">

                            <div>

                                <div class="forum-title">

                                    <a href="rules_guidelines.php?id=<?= (int) $item['id'] ?>">

                                        <?= e($item['title']) ?>

                                    </a>

                                </div>

                                <div class="forum-description">

                                    Posted by
                                    <?= e($item['username']) ?>

                                </div>

                            </div>


                            <div class="forum-stats">

                                <?= (int) $item['reply_count'] ?>
                                replies

                            </div>


                            <div class="forum-stats">

                                <a href="rules_guidelines.php?id=<?= (int) $item['id'] ?>#replies">
                                    View replies
                                </a>

                            </div>


                            <div class="forum-latest">

                                <?= e(formatDate($item['created_at'])) ?>

                            </div>

                        </div>

                    <?php endforeach; ?>

                </section>

            <?php endif; ?>

        </main>

    </div>

</div>


<!-- =====================================
     FOOTER
===================================== -->



</body>
<footer class="site-footer">

    &copy; <?= date('Y') ?> QED Pilot

  </footer>
</html>