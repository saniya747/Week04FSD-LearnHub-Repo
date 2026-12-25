<?php
require_once 'functions.php';
require_once 'connect.php';

function toCourse($row) {
    return [
        "id" => $row["CourseID"],
        "title" => $row["CourseName"],
        "description" => $row["CourseDescription"] ?? "",
        "image" => $row["CourseImage"]
            ? "uploads/" . rawurlencode($row["CourseImage"])
            : "students.png",
        "alt" => $row["CourseName"],
        "category" => [
            "Level" => $row["Level"],
            "Length" => $row["Weeks"]
        ]
    ];
}

$search = trim($_GET['q'] ?? '');
$filter = trim($_GET['filter'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;
$levels = ['Beginner', 'Intermediate', 'Advanced'];

$where = [];
$params = [];
if ($search !== '') {
    $where[] = 'CourseName LIKE :search';
    $params['search'] = '%' . $search . '%';
}
if ($filter !== '') {
    $where[] = 'Level = :filter';
    $params['filter'] = $filter;
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$count = $pdo->prepare('SELECT COUNT(*) FROM LH_Courses' . $whereSql);
$count->execute($params);
$totalPages = max(1, (int) ceil($count->fetchColumn() / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare(
    'SELECT * FROM LH_Courses' . $whereSql .
    ' ORDER BY CourseID DESC LIMIT :limit OFFSET :offset'
);
foreach ($params as $key => $value) {
    $stmt->bindValue(':' . $key, $value);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$featuredCourses = array_map('toCourse', $stmt->fetchAll());

// The sections below use every course, not just the current page
$all = $pdo->prepare('SELECT * FROM LH_Courses ORDER BY CourseID DESC');
$all->execute();
$allCourses = array_map('toCourse', $all->fetchAll());

$beginnerCourses = getCoursesByLevel($allCourses, "Beginner");
$courseSummaries = getCourseSummaries($allCourses);
$totalWeeks = getTotalWeeks($allCourses);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LearnHub - Student Resources</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <header>
        <h1>LearnHub</h1>
        <p>Student learning resource platform</p>
        <nav>
            <a href="#home">Home</a>
            <a href="#courses">Courses</a>
            <a href="add.php">Add Course</a>
            <a href="#resources">Resources</a>
            <a href="#media">Media</a>
            <a href="#about">About</a>
        </nav>
    </header>

    <main id="home">

        <section class="welcome">
            <h2>Welcome to LearnHub</h2>
            <p>
                Explore learning materials, tutorials and useful
                resources to improve your knowledge and skills.
            </p>
        </section>

        <div class="layout">

            <img src="logo.jpg" alt="LearnHub Logo">

            <div class="content">

                <section>
                    <h2 id="courses">Popular Courses</h2>

                    <form method="get" action="index.php#courses">
                        <input type="search" name="q" placeholder="Search courses"
                               value="<?= htmlspecialchars($search) ?>">
                        <select name="filter">
                            <option value="">All levels</option>
                            <?php foreach ($levels as $level): ?>
                                <option <?= $filter === $level ? 'selected' : '' ?>><?= $level ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit">Search</button>
                        <a href="index.php#courses">Reset</a>
                    </form>

                    <?php if (!$featuredCourses): ?>
                        <p>No records found.</p>
                    <?php endif; ?>

                    <div class="cards">
                        <?php foreach ($featuredCourses as $course): ?>
                            <article class="card">
                                <img
                                    src="<?= htmlspecialchars($course["image"]) ?>"
                                    alt="<?= htmlspecialchars($course["alt"]) ?>">
                                <h3><?= htmlspecialchars($course["title"]) ?></h3>
                                <p><?= htmlspecialchars($course["description"]) ?></p>
                                <p>Level: <?= htmlspecialchars($course["category"]["Level"]) ?></p>
                                <p>Duration: <?= formatDuration((int) $course["category"]["Length"]) ?></p>
                                <p>
                                    <a href="edit.php?id=<?= (int) $course["id"] ?>">Edit</a>
                                    <a href="delete.php?id=<?= (int) $course["id"] ?>">Delete</a>
                                </p>
                            </article>
                        <?php endforeach; ?>
                    </div>

                    <div class="pagination">
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <?php
                            $link = ['page' => $i];
                            if ($search !== '') $link['q'] = $search;
                            if ($filter !== '') $link['filter'] = $filter;
                            $url = 'index.php?' . http_build_query($link) . '#courses';
                            ?>
                            <a href="<?= htmlspecialchars($url) ?>"><?= $i ?></a>
                        <?php endfor; ?>
                    </div>
                </section>

                <section>
                    <h2>Beginner Courses</h2>
                                        <div class="cards">
                        <?php foreach ($beginnerCourses as $course): ?>
                            <article class="card">
                                <h3><?= htmlspecialchars($course["title"]) ?></h3>
                                <p><?= htmlspecialchars($course["description"]) ?></p>
                                <p>Duration: <?= formatDuration((int) $course["category"]["Length"]) ?></p>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>

                <section>
                    <h2>Course at a Glance</h2>
                    <ul>
                        <?php foreach ($courseSummaries as $summary): ?>
                            <li><?= htmlspecialchars($summary) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <p><strong>Total study time:</strong> <?= (int) $totalWeeks ?> weeks</p>
                </section>

                <section id="resources">
                    <h2>Learning Resources</h2>
                    <ul>
                        <li><a href="https://www.w3schools.com/html/">HTML Tutorials</a></li>
                        <li><a href="https://www.w3schools.com/css/">CSS Tutorials</a></li>
                        <li><a href="https://www.w3schools.com/sql/">SQL Tutorials</a></li>
                    </ul>
                </section>

                <section id="media">
                    <h2>Learning Media</h2>
                    <figure>
                        <img src="https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=800"
                             alt="Student learning programming">
                        <figcaption>Learning programming and technology</figcaption>
                    </figure>

                    <h3>Video Learning</h3>
                    <video controls width="100%">
                        <source src="hotairballoons.mp4" type="video/mp4">
                        Your browser does not support video.
                    </video>

                    <h3>Audio Learning</h3>
                    <audio controls>
                        <source src="audio.mp3" type="audio/mpeg">
                        Your browser does not support audio.
                    </audio>
                </section>

            </div>

            <aside>
                <h2>Study Tips</h2>
                <ul>
                    <li>Make a daily study schedule.</li>
                    <li>Take short breaks.</li>
                    <li>Practice coding regularly.</li>
                    <li>Review your notes.</li>
                </ul>

                <h2>Announcements</h2>
                <p>Keep learning and practice your skills every day!</p>
            </aside>

        </div>
    </main>

    <footer id="about">
        <p>&copy; 2026 LearnHub Student Resources</p>
        <p>Created for Full Stack Web Development Workshop</p>
    </footer>

</body>
</html>