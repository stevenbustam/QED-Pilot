<?php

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
// DISCUSSION ID
// =====================================

$discussionId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if (isset($_GET['id']) && !$discussionId) {

    http_response_code(404);

    exit('Discussion not found.');
}

// =====================================
// CSRF PROTECTION
// =====================================

if (empty($_SESSION['discussion_csrf'])) {

    $_SESSION['discussion_csrf'] = bin2hex(
        random_bytes(32)
    );
}

// =====================================
// VARIABLES
// =====================================

$error = '';

$title = '';
$content = '';
$replyContent = '';

$discussion = null;

$discussions = [];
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
            $_SESSION['discussion_csrf'],
            postText('csrf')
        )
    ) {

        http_response_code(403);

        $error = 'Your session expired. Refresh and try again.';

    }

    // =================================
    // CREATE DISCUSSION
    // =================================

    elseif ($action === 'create' && !$discussionId) {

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
                'INSERT INTO general_discussion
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
                "Location: general_discussion.php?id={$newId}",
                true,
                303
            );

            exit;
        }

    }

    // =================================
    // CREATE REPLY
    // =================================

    elseif ($action === 'reply' && $discussionId) {

        $replyContent = postText('content');

        if ($replyContent === '') {

            $error = 'Enter a reply.';

        } elseif (strlen($replyContent) > 65535) {

            $error = 'The reply is too long.';

        } else {

            $stmt = $pdo->prepare(
                'INSERT INTO general_discussion_replies
                    (general_discussion_id, user_id, content)

                 SELECT id, ?, ?
                 FROM general_discussion
                 WHERE id = ?'
            );

            $stmt->execute([
                $userId,
                $replyContent,
                $discussionId
            ]);

            if ($stmt->rowCount() === 0) {

                http_response_code(404);

                exit('Discussion not found.');
            }

            header(
                "Location: general_discussion.php?id={$discussionId}#replies",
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
// LOAD INDIVIDUAL DISCUSSION
// =====================================

if ($discussionId) {

    $stmt = $pdo->prepare(
        'SELECT
            d.id,
            d.title,
            d.content,
            d.created_at,
            u.username

         FROM general_discussion d

         JOIN users u
            ON u.id = d.user_id

         WHERE d.id = ?'
    );

    $stmt->execute([$discussionId]);

    $discussion = $stmt->fetch();

    if (!$discussion) {

        http_response_code(404);

        exit('Discussion not found.');
    }

    // LOAD REPLIES

    $stmt = $pdo->prepare(
        'SELECT
            r.id,
            r.content,
            r.created_at,
            u.username

         FROM general_discussion_replies r

         JOIN users u
            ON u.id = r.user_id

         WHERE r.general_discussion_id = ?

         ORDER BY r.created_at ASC, r.id ASC'
    );

    $stmt->execute([$discussionId]);

    $replies = $stmt->fetchAll();

// =====================================
// LOAD ALL DISCUSSIONS
// =====================================

} else {

    $stmt = $pdo->query(
        'SELECT
            d.id,
            d.title,
            d.content,
            d.created_at,
            u.username,

            (
                SELECT COUNT(*)
                FROM general_discussion_replies r
                WHERE r.general_discussion_id = d.id
            ) AS reply_count

         FROM general_discussion d

         JOIN users u
            ON u.id = d.user_id

         ORDER BY d.created_at DESC, d.id DESC'
    );

    $discussions = $stmt->fetchAll();
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>
        <?= $discussion
            ? e($discussion['title'])
            : 'General Discussion'
        ?> | QED Pilot
    </title>

    <link rel="stylesheet" href="style.css">

</head>

<body>

<!-- =====================================
     HEADER
===================================== -->

<header class="site-header">

    <a class="site-title" href="general_discussion.php">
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
                    <a href="general_discussion.php">
                        All Discussions
                    </a>
                </li>

                <?php if ($userId && !$discussionId): ?>

                    <li>
                        <a href="#new-discussion">
                            Start Discussion
                        </a>
                    </li>

                <?php endif; ?>

                <?php if ($discussionId): ?>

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

                <a href="general_discussion.php">
                    General Discussion
                </a>

                <?php if ($discussion): ?>

                    &rsaquo;

                    <?= e($discussion['title']) ?>

                <?php endif; ?>

            </div>

            <!-- ERROR MESSAGE -->

            <?php if ($error !== ''): ?>

                <blockquote role="alert">
                    <?= e($error) ?>
                </blockquote>

            <?php endif; ?>


            <?php if ($discussion): ?>

                <!-- =================================
                     INDIVIDUAL DISCUSSION
                ================================== -->

                <h1>
                    <?= e($discussion['title']) ?>
                </h1>

                <article class="post">

                    <div class="post-header">

                        Posted
                        <?= e(formatDate($discussion['created_at'])) ?>

                    </div>

                    <div class="post-body">

                        <div class="post-author">

                            <div class="post-username">
                                <?= e($discussion['username']) ?>
                            </div>

                            <div class="meta">
                                Author
                            </div>

                        </div>

                        <div class="post-content">

                            <?= nl2br(e($discussion['content'])) ?>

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

                    <article
                        class="post"
                        id="reply-<?= (int) $reply['id'] ?>"
                    >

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
                            action="general_discussion.php?id=<?= (int) $discussionId ?>"
                        >

                            <input
                                type="hidden"
                                name="csrf"
                                value="<?= e($_SESSION['discussion_csrf']) ?>"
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

                    <a href="general_discussion.php">
                        &larr; Back to all discussions
                    </a>

                </p>


            <?php else: ?>


                <!-- =================================
                     DISCUSSION INDEX
                ================================== -->

                <h1>
                    General Discussion
                </h1>

                <p class="muted">
                    Discuss ideas, share knowledge and connect
                    with the QED Pilot community.
                </p>


                <!-- =================================
                     CREATE DISCUSSION FORM
                ================================== -->

                <?php if ($userId): ?>

                    <section class="panel" id="new-discussion">

                        <h2>Start a Discussion</h2>

                        <form
                            method="post"
                            action="general_discussion.php"
                        >

                            <input
                                type="hidden"
                                name="csrf"
                                value="<?= e($_SESSION['discussion_csrf']) ?>"
                            >

                            <input
                                type="hidden"
                                name="action"
                                value="create"
                            >

                            <p>

                                <label for="title">
                                    Discussion Title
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
                                    Discussion Content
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
                                Publish Discussion
                            </button>

                        </form>

                    </section>

                <?php endif; ?>


                <!-- =================================
                     DISCUSSION LIST
                ================================== -->

                <section class="forum">

                    <div class="forum-header">
                        Community Discussions
                    </div>


                    <?php if (!$discussions): ?>

                        <p class="muted" style="padding: 0 14px;">

                            No discussions have been created yet.

                        </p>

                    <?php endif; ?>


                    <?php foreach ($discussions as $item): ?>

                        <div class="forum-row">

                            <div>

                                <div class="forum-title">

                                    <a href="general_discussion.php?id=<?= (int) $item['id'] ?>">

                                        <?= e($item['title']) ?>

                                    </a>

                                </div>

                                <div class="forum-description">

                                    Started by
                                    <?= e($item['username']) ?>

                                </div>

                            </div>


                            <div class="forum-stats">

                                <?= (int) $item['reply_count'] ?>
                                replies

                            </div>


                            <div class="forum-stats">

                                <a href="general_discussion.php?id=<?= (int) $item['id'] ?>#replies">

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