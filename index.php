<?php
    require_once 'functions.php';
    require __DIR__ . '/connect.php';

    $search  = trim($_GET['q'] ?? '');
    $filter  = trim($_GET['filter'] ?? '');
    $page    = max(1, (int) ($_GET['page'] ?? 1));
    $perPage = 10; // set to 2 while testing pagination, then back to 10

    // Levels for the filter dropdown
    $stmt = $pdo->prepare('SELECT LevelID, LevelName FROM Level ORDER BY LevelID');
    $stmt->execute();
    $levels = $stmt->fetchAll();
    $validLevelIds = array_map('intval', array_column($levels, 'LevelID'));

    // Filter: only accept a real level id
    $filterId = filter_var($filter, FILTER_VALIDATE_INT);
    if ($filterId === false || !in_array($filterId, $validLevelIds, true)) {
        $filter = '';
    }

    $where  = [];
    $params = [];
    if ($search !== '') {
        $where[] = 'c.Title LIKE :search';
        $params['search'] = '%' . $search . '%';
    }
    if ($filter !== '') {
        $where[] = 'c.LevelID = :filter';
        $params['filter'] = $filterId;
    }
    $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    $fromSql  = ' FROM Course c LEFT JOIN Level l ON c.LevelID = l.LevelID';

    // Count the matching records
    $count = $pdo->prepare('SELECT COUNT(*)' . $fromSql . $whereSql);
    $count->execute($params);
    $totalRecords = (int) $count->fetchColumn();
    $totalPages   = max(1, (int) ceil($totalRecords / $perPage));
    $page         = min($page, $totalPages);
    $offset       = ($page - 1) * $perPage;

    // Read one page of courses
    $sql = 'SELECT c.CourseID, c.Title, c.Description, c.ImageURL, c.ImageAlt,
                   c.Link, c.DurationWeeks, l.LevelName'
         . $fromSql . $whereSql
         . ' ORDER BY c.CourseID DESC LIMIT :limit OFFSET :offset';

    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $value) {
        $stmt->bindValue(':' . $key, $value);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll();

    // Rebuild the same array shape the old code used, so functions.php still works
    $featuredCourses = [];
    foreach ($rows as $row) {
        $image = $row['ImageURL'] ?? '';
        // Full URLs are used as they are. Plain filenames come from uploads/
        if ($image !== '' && !preg_match('#^https?://#i', $image)) {
            $image = 'uploads/' . rawurlencode($image);
        }

        $featuredCourses[] = [
            "id"          => $row['CourseID'],
            "title"       => $row['Title'],
            "description" => $row['Description'] ?? '',
            "image"       => $image,
            "alt"         => !empty($row['ImageAlt']) ? $row['ImageAlt'] : $row['Title'],
            "link"        => !empty($row['Link']) ? $row['Link'] : '#',
            "category"    => [
                "Level"  => $row['LevelName'] ?? '',
                "Length" => $row['DurationWeeks'] . ' weeks'
            ]
        ];
    }

    $beginnerCourses = getCoursesByLevel($featuredCourses, "Beginner");
    $courseSummaries = getCourseSummaries($featuredCourses);
    $totalWeeks = getTotalWeeks($featuredCourses);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LearnHub - Online Learning Platform</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <header class="header">
        <div class="logo">Learn<span>Hub</span></div>

        <nav>
            <ul class="nav-links">
                <li><a href="#home">Home</a></li>
                <li><a href="#courses">Courses</a></li>
                <li><a href="#resources">Resources</a></li>
                <li><a href="#multimedia">Media</a></li>
                <li><a href="#about">About</a></li>
                <li><a href="add.php">Add Course</a></li>
            </ul>
        </nav>
    </header>

    <main id="home">

        <section class="hero">
            <div class="hero-content">
                <h1>Learn Something New Every Day</h1>
                <p>
                    Welcome to LearnHub, your online learning platform.
                    Explore courses, improve your skills, and achieve
                    your academic goals.
                </p>
                <a href="#courses" class="btn">Explore Courses</a>
            </div>

            <figure>
                <img src="https://images.unsplash.com/photo-1522202176988-66273c2fd55f"
                     alt="Students studying and working together">
                <figcaption>Learn, Grow and Succeed Together</figcaption>
            </figure>
        </section>

        <!-- Popular Courses: search, filter, pagination -->
        <section id="courses" class="courses section">
            <h2>Popular Courses</h2>
            <p class="subtitle">Choose a course and start learning today.</p>

            <form method="get" action="index.php#courses" class="search-form">
                <input type="search" name="q" placeholder="Search courses"
                       value="<?= htmlspecialchars($search) ?>">
                <select name="filter">
                    <option value="">All levels</option>
                    <?php foreach ($levels as $level): ?>
                        <option value="<?= (int) $level['LevelID'] ?>"
                            <?= ((string) $level['LevelID'] === $filter) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($level['LevelName']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit">Search</button>
                <a href="index.php#courses">Reset</a>
            </form>

            <div class="course-container">
                <?php if (!$featuredCourses): ?>
                    <p>No records found.</p>
                <?php endif; ?>

                <?php foreach ($featuredCourses as $course): ?>
                    <article class="course-card">
                        <?php if (!empty($course["image"])): ?>
                            <img src="<?= htmlspecialchars($course["image"]) ?>"
                                 alt="<?= htmlspecialchars($course["alt"]) ?>">
                        <?php endif; ?>
                        <h3><?= htmlspecialchars($course["title"]) ?></h3>
                        <p><?= htmlspecialchars($course["description"]) ?></p>
                        <a href="<?= htmlspecialchars($course["link"]) ?>" target="_blank">Learn More</a>
                        <a href="edit.php?id=<?= (int) $course['id'] ?>">Edit</a>
                        <a href="delete.php?id=<?= (int) $course['id'] ?>">Delete</a>
                    </article>
                <?php endforeach; ?>
            </div>

            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php
                    for ($i = 1; $i <= $totalPages; $i++) {
                        $linkParams = ['page' => $i];
                        if ($search !== '') {
                            $linkParams['q'] = $search;
                        }
                        if ($filter !== '') {
                            $linkParams['filter'] = $filter;
                        }
                        $url = 'index.php?' . http_build_query($linkParams) . '#courses';
                        echo '<a href="' . htmlspecialchars($url) . '">' . $i . '</a> ';
                    }
                    ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- Beginner Courses: array_filter (courses on the current page) -->
        <section id="beginner" class="courses section">
            <h2>Beginner Courses</h2>
            <p class="subtitle">New to learning? Start with these courses.</p>

            <div class="course-container">
                <?php if (!$beginnerCourses): ?>
                    <p>No records found.</p>
                <?php endif; ?>

                <?php foreach ($beginnerCourses as $course): ?>
                    <article class="course-card">
                        <?php if (!empty($course["image"])): ?>
                            <img src="<?= htmlspecialchars($course["image"]) ?>"
                                 alt="<?= htmlspecialchars($course["alt"]) ?>">
                        <?php endif; ?>
                        <h3><?= htmlspecialchars($course["title"]) ?></h3>
                        <p><?= htmlspecialchars($course["description"]) ?></p>
                        <a href="<?= htmlspecialchars($course["link"]) ?>" target="_blank">Learn More</a>
                        <a href="edit.php?id=<?= (int) $course['id'] ?>">Edit</a>
                        <a href="delete.php?id=<?= (int) $course['id'] ?>">Delete</a>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Course at a Glance: array_map, Total: array_reduce -->
        <section id="overview" class="about section">
            <h2>Course at a Glance</h2>

            <ul>
                <?php foreach ($courseSummaries as $summary): ?>
                    <li><?= htmlspecialchars($summary) ?></li>
                <?php endforeach; ?>
            </ul>

            <p>Total study time: <?= (int) $totalWeeks ?> weeks</p>
        </section>

        <section id="resources" class="learning-layout section">

            <div class="resources">
                <h2>Learning Resources</h2>

                <article class="resource-item">
                    <h3>1. Study Materials</h3>
                    <p>
                        Access useful notes, PDFs, books and study guides
                        to improve your knowledge.
                    </p>
                    <ul>
                        <li>Programming Notes</li>
                        <li>Computer Science Books</li>
                        <li>Practice Questions</li>
                    </ul>
                </article>

                <article class="resource-item">
                    <h3>2. Online Tutorials</h3>
                    <p>
                        Learn new concepts through step-by-step tutorials
                        and practical examples.
                    </p>
                    <ul>
                        <li>HTML and CSS Tutorials</li>
                        <li>Python Programming</li>
                        <li>Database Management</li>
                    </ul>
                </article>

                <article class="resource-item">
                    <h3>3. Useful Websites</h3>
                    <p>Explore additional educational websites.</p>
                    <ul>
                        <li><a href="https://www.w3schools.com/" target="_blank">W3Schools</a></li>
                        <li><a href="https://www.freecodecamp.org/" target="_blank">freeCodeCamp</a></li>
                        <li><a href="https://www.coursera.org/" target="_blank">Coursera</a></li>
                    </ul>
                </article>
            </div>

            <aside class="sidebar">
                <h2>Announcements</h2>

                <article>
                    <h3>New Courses Available!</h3>
                    <p>Explore our latest programming courses.</p>
                </article>

                <article>
                    <h3>Study Tips</h3>
                    <p>Study regularly and practice what you learn.</p>
                </article>

                <article>
                    <h3>Daily Learning Goal</h3>
                    <p>Spend at least one hour learning something new.</p>
                </article>
            </aside>

        </section>

        <section id="multimedia" class="multimedia section">
            <h2>Multimedia Learning</h2>
            <p class="subtitle">
                Learn through educational videos and audio lessons.
            </p>

            <div class="media-container">

                <article class="media-card">
                    <h3>Educational Video</h3>

                    <video controls width="100%">
                        <source src="https://interactive-examples.mdn.mozilla.net/media/cc0-videos/flower.mp4"
                                type="video/mp4">
                        Your browser does not support video.
                    </video>

                    <p>Watch this sample video as part of your multimedia learning experience.</p>
                </article>

                <article class="media-card">
                    <h3>Audio Learning</h3>

                    <audio controls>
                        <source src="audio/tanweraman-motorcycle-engine-rev-2-337870.mp3"
                                type="audio/mpeg">
                        Your browser does not support audio.
                    </audio>

                    <p>Listen to an audio sample and explore audio-based learning.</p>
                </article>

            </div>
        </section>

        <section id="about" class="about section">
            <h2>About LearnHub</h2>

            <p>
                LearnHub is an educational platform designed to help students
                access learning materials, explore different subjects and
                develop useful skills. Our goal is to make education simple,
                accessible and enjoyable for everyone.
            </p>
        </section>

    </main>

    <footer class="footer">
        <h2>LearnHub</h2>
        <p>Making Learning Simple and Accessible.</p>

        <div class="footer-links">
            <a href="#home">Home</a>
            <a href="#courses">Courses</a>
            <a href="#resources">Resources</a>
            <a href="#about">About</a>
        </div>

        <p class="copyright">
            &copy; 2026 LearnHub. All Rights Reserved.
        </p>
    </footer>

</body>
</html>