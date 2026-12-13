<?php
    require_once 'functions.php';

    $featuredCourses = [
        [
            "title" => "Web Development",
            "description" => "Learn HTML, CSS, JavaScript and build modern websites.",
            "image" => "https://images.unsplash.com/photo-1516321318423-f06f85e504b3?auto=format&fit=crop&w=800&q=80",
            "alt" => "Computer programming on a laptop",
            "link" => "https://developer.mozilla.org/",
            "category" => [
                "Level" => "Beginner",
                "Length" => "6 weeks"
            ]
        ],
        [
            "title" => "Data Analytics",
            "description" => "Learn Excel, SQL, Python and data visualization.",
            "image" => "https://images.unsplash.com/photo-1551288049-bebda4e38f71?auto=format&fit=crop&w=800&q=80",
            "alt" => "Data analytics charts and graphs",
            "link" => "https://www.kaggle.com/learn",
            "category" => [
                "Level" => "Intermediate",
                "Length" => "8 weeks"
            ]
        ],
        [
            "title" => "Computer Science",
            "description" => "Understand programming, algorithms and computer systems.",
            "image" => "https://images.unsplash.com/photo-1516321497487-e288fb19713f?auto=format&fit=crop&w=800&q=80",
            "alt" => "Student learning through an online computer course",
            "link" => "https://www.geeksforgeeks.org/",
            "category" => [
                "Level" => "Advanced",
                "Length" => "10 weeks"
            ]
        ],
        [
            "title" => "Python Basics",
            "description" => "Start programming with Python through simple, practical exercises.",
            "image" => "https://images.unsplash.com/photo-1526379879527-8559ecfcaec0?auto=format&fit=crop&w=800&q=80",
            "alt" => "Python code displayed on a monitor",
            "link" => "https://www.freecodecamp.org/",
            "category" => [
                "Level" => "Beginner",
                "Length" => "4 weeks"
            ]
        ]
    ];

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

        <!-- Popular Courses: foreach loop -->
        <section id="courses" class="courses section">
            <h2>Popular Courses</h2>
            <p class="subtitle">Choose a course and start learning today.</p>

            <div class="course-container">
                <?php foreach ($featuredCourses as $course): ?>
                    <article class="course-card">
                        <img src="<?= $course["image"] ?>" alt="<?= $course["alt"] ?>">
                        <h3><?= $course["title"] ?></h3>
                        <p><?= $course["description"] ?></p>
                        <a href="<?= $course["link"] ?>" target="_blank">Learn More</a>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Beginner Courses: array_filter -->
        <section id="beginner" class="courses section">
            <h2>Beginner Courses</h2>
            <p class="subtitle">New to learning? Start with these courses.</p>

            <div class="course-container">
                <?php foreach ($beginnerCourses as $course): ?>
                    <article class="course-card">
                        <img src="<?= $course["image"] ?>" alt="<?= $course["alt"] ?>">
                        <h3><?= $course["title"] ?></h3>
                        <p><?= $course["description"] ?></p>
                        <a href="<?= $course["link"] ?>" target="_blank">Learn More</a>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Course at a Glance: array_map, Total: array_reduce -->
        <section id="overview" class="about section">
            <h2>Course at a Glance</h2>

            <ul>
                <?php foreach ($courseSummaries as $summary): ?>
                    <li><?= $summary ?></li>
                <?php endforeach; ?>
            </ul>

            <?php echo "<p>Total study time: " . $totalWeeks . " weeks</p>"; ?>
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