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
// INTRODUCTION ID
// =====================================

$introductionId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if (isset($_GET['id']) && !$introductionId) {

    http_response_code(404);

    exit('Introduction not found.');
}

// =====================================
// CSRF PROTECTION
// =====================================

if (empty($_SESSION['introductions_csrf'])) {

    $_SESSION['introductions_csrf'] = bin2hex(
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

$introduction = null;

$introductions = [];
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
            $_SESSION['introductions_csrf'],
            postText('csrf')
        )
    ) {

        http_response_code(403);

        $error = 'Your session expired. Refresh and try again.';

    }

    // =================================
    // CREATE INTRODUCTION
    // =================================

    elseif ($action === 'create' && !$introductionId) {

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
                'INSERT INTO introductions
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
                "Location: introductions.php?id={$newId}",
                true,
                303
            );

            exit;
        }

    }

    // =================================
    // CREATE REPLY
    // =================================

    elseif ($action === 'reply' && $introductionId) {

        $replyContent = postText('content');

        if ($replyContent === '') {

            $error = 'Enter a reply.';

        } elseif (strlen($replyContent) > 65535) {

            $error = 'The reply is too long.';

        } else {

            $stmt = $pdo->prepare(
                'INSERT INTO introductions_replies
                    (introduction_id, user_id, content)

                 SELECT id, ?, ?
                 FROM introductions
                 WHERE id = ?'
            );

            $stmt->execute([
                $userId,
                $replyContent,
                $introductionId
            ]);

            if ($stmt->rowCount() === 0) {

                http_response_code(404);

                exit('Introduction not found.');
            }

            header(
                "Location: introductions.php?id={$introductionId}#replies",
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
// LOAD INDIVIDUAL INTRODUCTION
// =====================================

if ($introductionId) {

    $stmt = $pdo->prepare(
        'SELECT
            i.id,
            i.title,
            i.content,
            i.created_at,
            u.username

         FROM introductions i

         JOIN users u
            ON u.id = i.user_id

         WHERE i.id = ?'
    );

    $stmt->execute([$introductionId]);

    $introduction = $stmt->fetch();

    if (!$introduction) {

        http_response_code(404);

        exit('Introduction not found.');
    }

    // LOAD REPLIES

    $stmt = $pdo->prepare(
        'SELECT
            r.id,
            r.content,
            r.created_at,
            u.username

         FROM introductions_replies r

         JOIN users u
            ON u.id = r.user_id

         WHERE r.introduction_id = ?

         ORDER BY r.created_at ASC, r.id ASC'
    );

    $stmt->execute([$introductionId]);

    $replies = $stmt->fetchAll();

// =====================================
// LOAD ALL INTRODUCTIONS
// =====================================

} else {

    $stmt = $pdo->query(
        'SELECT
            i.id,
            i.title,
            i.content,
            i.created_at,
            u.username,

            (
                SELECT COUNT(*)
                FROM introductions_replies r
                WHERE r.introduction_id = i.id
            ) AS reply_count

         FROM introductions i

         JOIN users u
            ON u.id = i.user_id

         ORDER BY i.created_at DESC, i.id DESC'
    );

    $introductions = $stmt->fetchAll();
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>
        <?= $introduction
            ? e($introduction['title'])
            : 'Introductions'
        ?> | QED Pilot
    </title>

    <link rel="stylesheet" href="style.css">

</head>

<body>

<!-- =====================================
     HEADER
===================================== -->

<header class="site-header">

    <a class="site-title" href="introductions.php">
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
                    <a href="introductions.php">
                        All Introductions
                    </a>
                </li>

                <?php if ($userId && !$introductionId): ?>

                    <li>
                        <a href="#new-introduction">
                            Introduce Yourself
                        </a>
                    </li>

                <?php endif; ?>

                <?php if ($introductionId): ?>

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

                <a href="introductions.php">
                    Introductions
                </a>

                <?php if ($introduction): ?>

                    &rsaquo;

                    <?= e($introduction['title']) ?>

                <?php endif; ?>

            </div>

            <!-- ERROR MESSAGE -->

            <?php if ($error !== ''): ?>

                <blockquote role="alert">
                    <?= e($error) ?>
                </blockquote>

            <?php endif; ?>


            <?php if ($introduction): ?>

                <!-- =================================
                     INDIVIDUAL INTRODUCTION
                ================================== -->

                <h1>
                    <?= e($introduction['title']) ?>
                </h1>

                <article class="post">

                    <div class="post-header">

                        Posted
                        <?= e(formatDate($introduction['created_at'])) ?>

                    </div>

                    <div class="post-body">

                        <div class="post-author">

                            <div class="post-username">
                                <?= e($introduction['username']) ?>
                            </div>

                            <div class="meta">
                                Member
                            </div>

                        </div>

                        <div class="post-content">

                            <?= nl2br(e($introduction['content'])) ?>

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

                        <h2>Reply to Introduction</h2>

                        <form
                            method="post"
                            action="introductions.php?id=<?= (int) $introductionId ?>"
                        >

                            <input
                                type="hidden"
                                name="csrf"
                                value="<?= e($_SESSION['introductions_csrf']) ?>"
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

                    <a href="introductions.php">
                        &larr; Back to all introductions
                    </a>

                </p>


            <?php else: ?>


                <!-- =================================
                     INTRODUCTIONS INDEX
                ================================== -->

                <h1>
                    Member Introductions
                </h1>

                <p class="muted">
                    Get to know the QED Pilot community.
                    Introduce yourself, share your interests
                    and connect with other members.
                </p>


                <!-- =================================
                     CREATE INTRODUCTION FORM
                ================================== -->

                <?php if ($userId): ?>

                    <section class="panel" id="new-introduction">

                        <h2>Introduce Yourself</h2>

                        <form
                            method="post"
                            action="introductions.php"
                        >

                            <input
                                type="hidden"
                                name="csrf"
                                value="<?= e($_SESSION['introductions_csrf']) ?>"
                            >

                            <input
                                type="hidden"
                                name="action"
                                value="create"
                            >

                            <p>

                                <label for="title">
                                    Introduction Title
                                </label>

                                <input
                                    type="text"
                                    id="title"
                                    name="title"
                                    maxlength="255"
                                    value="<?= e($title) ?>"
                                    placeholder="Hello, I'm a new member!"
                                    required
                                >

                            </p>

                            <p>

                                <label for="content">
                                    About Yourself
                                </label>

                                <textarea
                                    id="content"
                                    name="content"
                                    placeholder="Tell the community about yourself, your interests and what you hope to learn..."
                                    required
                                ><?= e($content) ?></textarea>

                            </p>

                            <button
                                type="submit"
                                class="button-primary"
                            >
                                Publish Introduction
                            </button>

                        </form>

                    </section>

                <?php endif; ?>


                <!-- =================================
                     INTRODUCTIONS LIST
                ================================== -->

                <section class="forum">

                    <div class="forum-header">
                        Community Introductions
                    </div>


                    <?php if (!$introductions): ?>

                        <p class="muted" style="padding: 0 14px;">

                            No introductions have been posted yet.

                        </p>

                    <?php endif; ?>


                    <?php foreach ($introductions as $item): ?>

                        <div class="forum-row">

                            <div>

                                <div class="forum-title">

                                    <a href="introductions.php?id=<?= (int) $item['id'] ?>">

                                        <?= e($item['title']) ?>

                                    </a>

                                </div>

                                <div class="forum-description">

                                    Introduced by
                                    <?= e($item['username']) ?>

                                </div>

                            </div>


                            <div class="forum-stats">

                                <?= (int) $item['reply_count'] ?>
                                replies

                            </div>


                            <div class="forum-stats">

                                <a href="introductions.php?id=<?= (int) $item['id'] ?>#replies">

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