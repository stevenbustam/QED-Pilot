<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

require_once 'config.php';

$stmt = $pdo->query("SELECT COUNT(*) FROM users");
$totalMembers = $stmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Common Ground Forum</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <header class="site-header">
    <a class="site-title" href="index.html">QED Pilot</a>
    <div class="site-description">A classic butler that delivers only mathterpieces</div>
  </header>

  <nav aria-label="Main navigation">
    <ul>
      <li><a href="home.php">Home</a></li>
      <li><a href="">Contests</a></li>
      <li><a href="">Practice</a></li>
      <li><a href="">Materials</a></li>
      <li><a href="" class="active">Forum</a></li>
    </ul>
  </nav>

  <div class="container">
    <div class="layout">
      <aside class="sidebar">
        <h2>Forum navigation</h2>
        <ul>
          <li><a href="#announcements">Announcements</a></li>
          <li><a href="#community">Community</a></li>
          <li><a href="#past papers">Past Papers</a></li>
          <li><a href="#information">Information</a></li>
        </ul>

        <h3>Statistics</h3>
          <ul>
            <li>Articles: 42,819</li>
            <li>Active Members: <?php echo number_format($totalMembers); ?></li>
            <li>Posts: 841,209</li>
          </ul>
      </aside>

      <main>
        <h1>Forum Index</h1>
        <p>Browse the categories below to find a discussion.</p>

        <section class="forum" id="announcements">
          <div class="forum-header">Announcements</div>

          <a href="news_updates.php" class="aforum"><div class="forum-row">
            <div>
              <div class="forum-title">News &amp; Updates</div>
              <div class="forum-description">
                Site news and community updates.
              </div>
            </div>
            <div class="forum-stats">12 topics</div>
            <div class="forum-stats">48 posts</div>
            <div class="forum-latest">
              Latest: December update<br>
              By Admin
            </div>
          </div></a>

          <a href="rules_guidelines.php" class="aforum"><div class="forum-row">
            <div>
              <div class="forum-title">Rules &amp; Guidelines</div>
              <div class="forum-description">
                Read the community rules before posting.
              </div>
            </div>
            <div class="forum-stats">4 topics</div>
            <div class="forum-stats">16 posts</div>
            <div class="forum-latest">
              Latest: Forum guidelines<br>
              By Admin
            </div>
          </div></a>
        </section>

        <section class="forum" id="community">
          <div class="forum-header">Community</div>

          <a href="general_discussion.php" class="aforum"><div class="forum-row">
            <div>
              <div class="forum-title">General Discussion</div>
              <div class="forum-description">
                Talk about anything related to the community.
              </div>
            </div>
            <div class="forum-stats">84 topics</div>
            <div class="forum-stats">720 posts</div>
            <div class="forum-latest">
              Latest: What are you working on?<br>
              By Alex
            </div>
          </div></a>

          <a href="introductions.php" class="aforum"><div class="forum-row">
            <div>
              <div class="forum-title">Introductions</div>
              <div class="forum-description">
                New here? Introduce yourself.
              </div>
            </div>
            <div class="forum-stats">36 topics</div>
            <div class="forum-stats">192 posts</div>
            <div class="forum-latest">
              Latest: Hello everyone<br>
              By Sam
            </div>
          </div></a>
        </section>

        <section class="forum" id="past papers">
          <div class="forum-header">Past Papers</div>

          <a href="problems_solutions.php" class="aforum"><div class="forum-row">
            <div>
              <div class="forum-title">Problems &amp; Solutions</div>
              <div class="forum-description">
                Share projects, ask questions, and discuss code.
              </div>
            </div>
            <div class="forum-stats">112 topics</div>
            <div class="forum-stats">1,103 posts</div>
            <div class="forum-latest">
              Latest: My first web project<br>
              By Jordan
            </div>
          </div></a>
        </section>

        <section class="forum" id="information">
          <div class="forum-header">Information</div>

          <a href="available_contests.php" class="aforum"><div class="forum-row">
            <div>
              <div class="forum-title">Available Contests</div>
              <div class="forum-description">
                Casual conversations and shared interests.
              </div>
            </div>
            <div class="forum-stats">78 topics</div>
            <div class="forum-stats">812 posts</div>
            <div class="forum-latest">
              Latest: Weekend plans<br>
              By Taylor
            </div>
          </div></a>
        </section>
      </main>
    </div>
  </div>

</body>
<footer class="site-footer">

    &copy; <?= date('Y') ?> QED Pilot

  </footer>
</html>