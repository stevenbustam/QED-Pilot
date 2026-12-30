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
<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>QED Pilot</title>
    <link rel="stylesheet" href="style.css" />
  </head>
  <body>
    <!-- HEADER -->
    <header class="site-header">
      <a href="#" class="site-title">QED Pilot</a>
      <div class="site-description">
        A classic butler that delivers only mathterpieces
      </div>
    </header>

    <!-- NAVIGATION -->
    <nav class="navbar">
      <ul>
        <li><a href="" class="active">Home</a></li>
        <li><a href="">Contests</a></li>
        <li><a href="">Practice</a></li>
        <li><a href="">Materials</a></li>
        <li><a href="forum.php">Forum</a></li>
      </ul>
    </nav>

    <!-- MAIN CONTAINER -->
    <div class="container">
      <div class="layout">
        <!-- SIDEBAR -->
        <aside class="sidebar">
          <h2><a href="#QEDPilot">Explore QED Pilot</a></h2>
          <ul>
            <li><a href="#Contest Collection">Contest Collection</a></li>
            <li><a href="#Practice Problems">Practice Problems</a></li>
            <li><a href="#Study Materials">Study Materials</a></li>
          </ul>

          <h3><a href="#Topics">Topics</a></h3>
          <ul>
            <li><a href="#Algebra">Algebra</a></li>
            <li><a href="#Geometry">Geometry</a></li>
            <li><a href="#Number Theory">Number Theory</a></li>
            <li><a href="#Combinatorics">Combinatorics</a></li>
          </ul>

          <h3>Statistics</h3>
          <ul>
            <li>Articles: 42,819</li>
            <li>Active Members: <?php echo number_format($totalMembers); ?></li>
            <li>Posts: 841,209</li>
          </ul>
        </aside>

        <!-- MAIN CONTENT -->
        <main class="content">
          <h1 id="QEDPilot">Regarding QED Pilot &amp; Its Background</h1>
          <p class="meta">
            QED Pilot is an all-in-one platform designed to help students
            develop their mathematical problem-solving skills and prepare for
            mathematics olympiads. It provides a comprehensive collection of
            past contests and competition problems, a structured practice system
            with questions categorized by difficulty levels, and a library of
            learning materials covering essential mathematical concepts and
            techniques. With an integrated AI-powered solution evaluation
            system, students can submit their work and receive automated
            feedback to better understand their mistakes and improve their
            reasoning. Whether preparing for their first mathematics competition
            or tackling advanced olympiad problems, QED Pilot aims to provide
            the resources, guidance, and practice needed to become a more
            confident and capable problem solver.
            <img
              class="monochrome"
              src="home.jpeg"
              alt="Math Olympiad Training in Ignatius Global School"
            />
          </p>

          <p class="meta">
            QED Pilot is an independent, student-led, nonprofit initiative
            created by students from Ignatius Global School and Ngee Ann
            Secondary School. Built upon our own experiences, challenges, and
            journeys in mathematics olympiad preparation, this platform reflects
            our understanding of the difficulties students face when seeking
            quality resources, structured practice, and meaningful feedback. We
            believe that opportunities to explore and excel in mathematics
            should be accessible to everyone, regardless of their background or
            financial circumstances. Rather than pursuing commercial interests,
            our mission is to share what we have learned, support fellow
            aspiring mathematicians, and contribute to a more accessible and
            collaborative mathematics olympiad community.
          </p>
          <h2 id="Contest Collection">Contest Collections</h2>
          <p class="meta">
            The Contest Collection provides students with a centralized archive
            of mathematics olympiad problems gathered from various competitions,
            making it easier to explore and practice questions from different
            sources. To ensure an efficient and personalized learning
            experience, the collection can be filtered according to mathematical
            topics, such as Algebra, Geometry, Number Theory, and Combinatorics,
            as well as the learning materials and difficulty levels associated
            with each question. This allows students to focus on specific areas
            they wish to improve, discover problems suited to their current
            abilities, and gradually challenge themselves with more advanced
            questions. By organizing contest problems into an accessible and
            structured collection, QED Pilot makes independent practice and
            olympiad preparation more manageable.
          </p>
          <h2 id="Practice Problems">Practice Problems</h2>
          <p class="meta">
            The Practice Problems section offers a structured environment for
            students to strengthen their mathematical understanding and develop
            their problem-solving abilities through carefully categorized
            questions of varying difficulty levels. Students can explore
            problems ranging from fundamental concepts to challenging
            olympiad-level questions, allowing them to progressively build their
            skills at their own pace. Each problem is designed to encourage
            logical reasoning, creative thinking, and the application of
            mathematical techniques rather than simply memorizing formulas. With
            questions organized by topic and difficulty, students can focus on
            their weaker areas, reinforce what they have learned, and gradually
            prepare themselves for more demanding mathematical competitions.
          </p>
          <h2 id="Study Materials">Study Materials</h2>
          <p class="meta">
            The Study Materials section serves as a learning resource library
            containing explanations, notes, formulas, theorems, and
            problem-solving techniques across various mathematical topics
            relevant to olympiad preparation. Organized into different subjects
            and levels of difficulty, these materials help students build a
            strong mathematical foundation before progressing to more advanced
            concepts. Rather than focusing solely on memorizing formulas, the
            resources emphasize understanding mathematical principles,
            recognizing useful patterns, and learning how to apply different
            techniques to unfamiliar problems. Students can use these materials
            alongside the Contest Collection and Practice Problems sections to
            reinforce their knowledge, explore new concepts independently, and
            develop a deeper appreciation for mathematics.
          </p>
          <h1 id="Topics">Components of Math Olympiad</h1>
          <p class="meta">Mathematics Olympiads generally consist of four main components: Algebra, Geometry, Number Theory, and Combinatorics. Each component focuses on a different area of mathematical problem-solving. Algebra involves variables, equations, inequalities, polynomials, and mathematical identities. Geometry focuses on shapes, angles, triangles, circles, areas, and spatial relationships. Number Theory explores integers, divisibility, prime numbers, remainders, and properties of numbers. Combinatorics deals with counting techniques, permutations, combinations, probability, and logical arrangements. Together, these four branches develop essential mathematical skills, including logical reasoning, analytical thinking, creativity, and advanced problem-solving abilities.</p>
          <h2 id="Algebra">Algebra</h2>
          <p class="meta">
            Algebra in mathematics olympiads is a branch of mathematics that focuses on solving problems using symbols, variables, equations, expressions, and mathematical relationships. Unlike ordinary school algebra, olympiad algebra emphasizes logical reasoning, creativity, and problem-solving techniques rather than simply applying formulas. It covers important topics such as algebraic identities, factorization, polynomials, inequalities, quadratic equations, sequences, systems of equations, and functional equations. Students are often challenged to discover hidden patterns, simplify complicated expressions, prove mathematical statements, and find elegant solutions to unfamiliar problems. Mastering olympiad algebra requires a strong understanding of mathematical concepts, careful manipulation of equations, and the ability to think strategically.
          </p>
          <h2 id="Geometry">Geometry</h2>
          <p class="meta">
            Geometry in mathematics olympiads is a branch of mathematics that focuses on studying shapes, figures, angles, lines, distances, and spatial relationships. Unlike ordinary school geometry, olympiad geometry emphasizes logical reasoning, visual thinking, and the ability to construct mathematical proofs. It covers important topics such as triangles, circles, quadrilaterals, polygons, similarity, congruence, area, and geometric transformations. Students are often challenged to identify hidden relationships, discover useful properties, prove geometric statements, and solve complex problems using theorems and creative approaches. Mastering olympiad geometry requires strong visualization skills, a deep understanding of geometric principles, and the ability to connect different mathematical concepts to develop elegant solutions.
          </p>
          <h2 id="Number Theory">Number Theory</h2>
          <p class="meta">
            Number Theory in mathematics olympiads is a branch of mathematics that focuses on studying integers and their fundamental properties, including divisibility, prime numbers, factors, multiples, and remainders. Unlike ordinary school mathematics, olympiad number theory emphasizes logical reasoning, mathematical proofs, and discovering patterns within numbers. It covers important topics such as divisibility rules, greatest common divisors (GCD), least common multiples (LCM), prime factorization, modular arithmetic, Diophantine equations, and congruences. Students are often challenged to identify numerical patterns, prove properties of integers, solve equations involving whole numbers, and explore relationships between different numbers. Mastering olympiad number theory requires a strong understanding of integer properties, analytical thinking, and the ability to develop creative and logical solutions to challenging problems.
          </p>
          <h2 id="Combinatorics">Combinatorics</h2>
          <p class="meta">
            Combinatorics in mathematics olympiads is a branch of mathematics that focuses on counting, arranging, selecting, and analyzing different possibilities under specific conditions. Unlike ordinary school mathematics, olympiad combinatorics emphasizes logical reasoning, systematic thinking, and creative problem-solving rather than simply applying formulas. It covers important topics such as permutations, combinations, the pigeonhole principle, counting principles, probability, graph theory, and combinatorial identities. Students are often challenged to determine the number of possible arrangements, identify patterns, analyze complex situations, and prove that certain configurations or outcomes are possible or impossible. Mastering olympiad combinatorics requires strong analytical skills, careful reasoning, and the ability to approach problems from different perspectives to discover efficient and elegant solutions.
          </p>
        </main>
      </div>
    </div>
  </body>
  <footer class="site-footer">

    &copy; <?= date('Y') ?> QED Pilot

  </footer>
</html>