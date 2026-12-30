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
// AVAILABLE CONTEST ID
// =====================================

$availableContestId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if (isset($_GET['id']) && !$availableContestId) {
    http_response_code(404);
    exit('Contest not found.');
}

// =====================================
// CSRF PROTECTION
// =====================================

if (empty($_SESSION['available_contests_csrf'])) {
    $_SESSION['available_contests_csrf'] = bin2hex(random_bytes(32));
}

$error = '';
$title = '';
$content = '';
$replyContent = '';

$availableContest = null;
$availableContests = [];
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
            $_SESSION['available_contests_csrf'],
            postText('csrf')
        )
    ) {
        http_response_code(403);
        $error = 'Your session expired. Refresh and try again.';

    }

    // =================================
    // CREATE AVAILABLE CONTEST
    // =================================

    elseif ($action === 'create' && !$availableContestId) {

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
                'INSERT INTO available_contests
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
                "Location: available_contests.php?id={$newId}",
                true,
                303
            );

            exit;
        }

    }

    // =================================
    // CREATE REPLY
    // =================================

    elseif ($action === 'reply' && $availableContestId) {

        $replyContent = postText('content');

        if ($replyContent === '') {
            $error = 'Enter a reply.';

        } elseif (strlen($replyContent) > 65535) {
            $error = 'The reply is too long.';

        } else {

            $stmt = $pdo->prepare(
                'INSERT INTO available_contests_replies
                    (available_contest_id, user_id, content)

                 SELECT id, ?, ?
                 FROM available_contests
                 WHERE id = ?'
            );

            $stmt->execute([
                $userId,
                $replyContent,
                $availableContestId
            ]);

            if ($stmt->rowCount() === 0) {
                http_response_code(404);
                exit('Contest not found.');
            }

            header(
                "Location: available_contests.php?id={$availableContestId}#replies",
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
// LOAD INDIVIDUAL AVAILABLE CONTEST
// =====================================

if ($availableContestId) {

    $stmt = $pdo->prepare(
        'SELECT
            ac.id,
            ac.title,
            ac.content,
            ac.created_at,
            u.username

         FROM available_contests ac

         JOIN users u
            ON u.id = ac.user_id

         WHERE ac.id = ?'
    );

    $stmt->execute([$availableContestId]);

    $availableContest = $stmt->fetch();

    if (!$availableContest) {
        http_response_code(404);
        exit('Contest not found.');
    }

    // Load replies

    $stmt = $pdo->prepare(
        'SELECT
            r.id,
            r.content,
            r.created_at,
            u.username

         FROM available_contests_replies r

         JOIN users u
            ON u.id = r.user_id

         WHERE r.available_contest_id = ?

         ORDER BY r.created_at ASC, r.id ASC'
    );

    $stmt->execute([$availableContestId]);

    $replies = $stmt->fetchAll();

// =====================================
// LOAD ALL AVAILABLE CONTESTS
// =====================================

} else {

    $stmt = $pdo->query(
        'SELECT
            ac.id,
            ac.title,
            ac.content,
            ac.created_at,
            u.username,

            (
                SELECT COUNT(*)
                FROM available_contests_replies r
                WHERE r.available_contest_id = ac.id
            ) AS reply_count

         FROM available_contests ac

         JOIN users u
            ON u.id = ac.user_id

         ORDER BY ac.created_at DESC, ac.id DESC'
    );

    $availableContests = $stmt->fetchAll();
}

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
   content="width=device-width, initial-scale=1">

<title>
    <?= $availableContest
        ? e($availableContest['title'])
        : 'Available Contests'
    ?> | QED Pilot
</title>

<link rel="stylesheet" href="style.css">

</head>

<body>

<!-- =====================================
     HEADER
===================================== -->

<header class="site-header">

<a class="site-title" href="available_contests.php">
    QED Pilot
</a>

<div class="site-description">     A classic butler that delivers only mathterpieces </div>

</header>

<!-- =====================================      NAVIGATION ===================================== -->

<nav aria-label="Main navigation">

<ul>

<li><a href="home.php">Home</a></li>
<li><a href="">Contests</a></li>
<li><a href="">Practice</a></li>
<li><a href="">Materials</a></li>
<li><a href="forum.php" class="active">Forum</a></li>

</ul>

</nav>

<!-- =====================================      MAIN LAYOUT ===================================== -->

<div class="container">

<div class="layout">

<!-- SIDEBAR -->

<aside class="sidebar">

    <h2>Forum Navigation</h2>

    <ul>

        <li>
            <a href="available_contests.php">
                All Available Contests
            </a>
        </li>

        <?php if ($userId && !$availableContestId): ?>

            <li>
                <a href="#new-available-contest">
                    Add a Contest
                </a>
            </li>

        <?php endif; ?>

        <?php if ($availableContestId): ?>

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

        <a href="available_contests.php">
            Available Contests
        </a>

        <?php if ($availableContest): ?>

            &rsaquo;

            <?= e($availableContest['title']) ?>

        <?php endif; ?>

    </div>

    <!-- ERROR MESSAGE -->

    <?php if ($error !== ''): ?>

        <blockquote role="alert">
            <?= e($error) ?>
        </blockquote>

    <?php endif; ?>


    <?php if ($availableContest): ?>

        <!-- =================================
             INDIVIDUAL AVAILABLE CONTEST
        ================================== -->

        <h1>
            <?= e($availableContest['title']) ?>
        </h1>

        <article class="post">

            <div class="post-header">

                Posted
                <?= e(formatDate($availableContest['created_at'])) ?>

            </div>

            <div class="post-body">

                <div class="post-author">

                    <div class="post-username">
                        <?= e($availableContest['username']) ?>
                    </div>

                    <div class="meta">
                        Author
                    </div>

                </div>

                <div class="post-content">

                    <?= nl2br(e($availableContest['content'])) ?>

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
                    action="available_contests.php?id=<?= (int) $availableContestId ?>"
                >

                    <input
                        type="hidden"
                        name="csrf"
                        value="<?= e($_SESSION['available_contests_csrf']) ?>"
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

            <a href="available_contests.php">
                &larr; Back to all available contests
            </a>

        </p>


    <?php else: ?>

        <!-- =================================
             AVAILABLE CONTESTS INDEX
        ================================== -->

        <h1>
            Available Contests
        </h1>

        <p class="muted">
            Share upcoming mathematics competitions,
            discuss contest opportunities and help
            other members discover new challenges.
        </p>


        <!-- =================================
             CREATE AVAILABLE CONTEST FORM
        ================================== -->

        <?php if ($userId): ?>

            <section class="panel" id="new-available-contest">

                <h2>Add a Contest Information</h2>

                <form
                    method="post"
                    action="available_contests.php"
                >

                    <input
                        type="hidden"
                        name="csrf"
                        value="<?= e($_SESSION['available_contests_csrf']) ?>"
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
                        Publish Contest
                    </button>

                </form>

            </section>

        <?php endif; ?>


        <!-- =================================
             AVAILABLE CONTESTS LIST
        ================================== -->

        <section class="forum">

            <div class="forum-header">
                Community Available Contests
            </div>


            <?php if (!$availableContests): ?>

                <p class="muted" style="padding: 0 14px;">
                    No contests have been published yet.
                </p>

            <?php endif; ?>


            <?php foreach ($availableContests as $item): ?>

                <div class="forum-row">

                    <div>

                        <div class="forum-title">

                            <a href="available_contests.php?id=<?= (int) $item['id'] ?>">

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

                        <a href="available_contests.php?id=<?= (int) $item['id'] ?>#replies">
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

<footer class="site-footer">

© <?= date('Y') ?> QED Pilot

</footer>

</body>
</html>