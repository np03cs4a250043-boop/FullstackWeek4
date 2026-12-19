    <?php

        // function formatDuration($weeks) {
        //   return $weeks === 1 ? "1 week" : $weeks . " weeks";
        // }

        // function getCoursesByLevel($courses, $level) {
        //   return array_filter($courses, fn($course) => $course["category"]["level"] === $level);
        // }

        // function getCourseSummaries($courses) {
        //   return array_map(
        //     fn($course) => $course["title"] . " (" . formatDuration($course["category"]["length"]) . ")",
        //     $courses
        //   );
        // }

        // function getTotalWeeks($courses) {
        //   return array_reduce(
        //     $courses,
        //     fn($total, $course) => $total + (int) $course["category"]["length"],
        //     0
        //   );
        // }

        require_once 'functions.php';
        require_once 'functions.php';

        // NEW: prepared SELECT replaces the hard-coded array
        require __DIR__ . '/connect.php';

        /* OLD SELECT (replaced by search/filter/pagination below)
        $stmt = $pdo->prepare(
            'SELECT r.ResourceID, r.CourseID, r.Title, r.ResourceType, r.URL, r.MainImage,
                    c.Title AS CourseName
             FROM Resource r
             JOIN Course c ON c.CourseID = r.CourseID
             ORDER BY r.ResourceID DESC'
        );
        $stmt->execute();
        $rows = $stmt->fetchAll();
        */

        // NEW: search, filter and pagination
        $search = trim($_GET['q'] ?? '');
        $filter = trim($_GET['filter'] ?? '');
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 10;

        $where = [];
        $params = [];

        if ($search !== '') {
            $where[] = 'r.Title LIKE :search';
            $params['search'] = '%' . $search . '%';
        }
        if ($filter !== '') {
            $where[] = 'r.ResourceType = :filter';
            $params['filter'] = $filter;
        }

        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $fromSql = ' FROM Resource r JOIN Course c ON c.CourseID = r.CourseID';

        $count = $pdo->prepare('SELECT COUNT(*)' . $fromSql . $whereSql);
        $count->execute($params);
        $totalRecords = (int) $count->fetchColumn();

        $totalPages = max(1, (int) ceil($totalRecords / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $sql = 'SELECT r.ResourceID, r.CourseID, r.Title, r.ResourceType, r.URL, r.MainImage,
                       c.Title AS CourseName'
             . $fromSql . $whereSql
             . ' ORDER BY r.ResourceID DESC LIMIT :limit OFFSET :offset';

        $stmt = $pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();

        // options for the filter dropdown
        $types = $pdo->query(
            "SELECT DISTINCT ResourceType FROM Resource
             WHERE ResourceType IS NOT NULL AND ResourceType <> ''
             ORDER BY ResourceType"
        )->fetchAll(PDO::FETCH_COLUMN);

        /* OLD ARRAY (replaced by SELECT above)
        $resources = [
            [
                "title" => "Study Materials",
                "description" => "Access useful notes, textbooks and learning guides.",
                "image" => "https://images.pexels.com/photos/256541/pexels-photo-256541.jpeg",
                "alt" => "materials",
                "category" => ["level" => "Beginner",
                "length" => 4],

            ],
            [
                "title" => "Online Courses",
                "description" => "Learn new skills through online educational courses.",
                "image" => "https://images.pexels.com/photos/4145190/pexels-photo-4145190.jpeg",
                "alt" =>"online course",
                "category" =>["level" => "Intermidate",
                "length" => 6],
            ],
            [
                "title" => "Programming",
                "description" => "Improve your coding skills and explore technology.",
                "image" => "https://images.pexels.com/photos/1181675/pexels-photo-1181675.jpeg",
                "alt" =>"coding",
                "category" =>["level" => "Advanced",
                "length" => 8],
            ]
            ];

            // $beginnerCourses = array_filter(
            //     $resources,
            //     fn($course) => $course["category"]["level"] === "Beginner"
            // );

            // $intermeddiate_Courses = array_filter(
            //     $resources,
            //     fn($course) => $course["category"]["level"] === "Intermidate"
            // );


            // $courseSummaries = array_map(
            //   fn($course) => $course["title"] . " (" . $course["category"]["length"] . " Weeks" . ")",
            //   $resources
            // );

            // $totalWeeks = array_reduce(
            //   $resources,
            //   fn($total, $course) => $total + (int) $course["category"]["length"],
            //   0
            // );

            $beginnerCourses = getCoursesByLevel($resources, "Beginner");
            $intermeddiate_Courses = getCoursesByLevel($resources, "Intermidate");
            $courseSummaries = getCourseSummaries($resources);
            $totalWeeks = getTotalWeeks($resources);
        */

    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
        <link rel="stylesheet" type="text/css" href="index.css">
        <title>Student learning Platform</title>
    </head>
    <body>
        <header>
            <h1>5AM StudyHub Group</h1>
        </header>

        <nav class="nav">
            <div class="nav-logo">
                <img src="https://images.pexels.com/photos/38941226/pexels-photo-38941226.jpeg" alt="logo" height="100px" >
            </div>
            <div class = "nav-bar">
                <a href="#Home">Home</a>
                <a href="#Course">Course</a>
                <a href="#Contacts">Contacts</a>
                <a href="#About">About</a>
                <a href="add.php">Add Resource</a>
            </div>
        </nav>

        <main>
            <section id="Home">
                <article class="hero-main">
                    <h2>
                    Hello Everyone,<br>This is 5AM StudyHub
                    </h2>
                    <article class="hero-text">
                        and in this study group all we do is study. <br>
                        While they're are out partying btw <br>
                        Huss Huss Huss
                    </article>
                    <button class="apply-online-button">Apply Online</button>
                </article>
                <div class="Img-Hero">
                    <img src="https://images.pexels.com/photos/11792276/pexels-photo-11792276.jpeg" height="200px">
                </div>
            </section>

            <section id="Course">
                <img src="https://images.pexels.com/photos/5912280/pexels-photo-5912280.jpeg" alt="Course"
                height="100px">
                <div class="course-text">
                    <article class="course-title">Course</article>
                    <div class="course-list">
                        <ul>
                            <li>Science</li>
                            <li>Maths</li>
                            <li>Management</li>
                        </ul>
                    </div>
                </div>
            </section>

            <section id="Contacts">
            <h2>Contacts</h2>
            <p>Get in touch with 5AM StudyHub.</p>
            <p>Email: 5amstudyhub@gmail.com</p>
            <p>Phone: +977-0147690</p>
        </section>

        <section id="About">
            <h2>About Us</h2>
            <p>
                Welcome to 5AM StudyHub Group!
                We are a student learning community where
                students come together to learn, share knowledge
                and help each other grow.
            </p>
            <p>Study together, grow together!</p>
        </section>

<section id="Resources" class="resources-section">

    <h2>Learning Resources</h2>
    <p>Explore useful materials to improve your knowledge and skills.</p>

    <!-- NEW: search + filter form -->
    <form method="get" action="index.php#Resources">
        <input type="search" name="q" placeholder="Search"
               value="<?= htmlspecialchars($search) ?>">

        <select name="filter">
            <option value="">All</option>
            <?php foreach ($types as $t): ?>
                <option value="<?= htmlspecialchars($t) ?>"
                    <?= $filter === $t ? 'selected' : '' ?>>
                    <?= htmlspecialchars($t) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit">Search</button>
        <a href="index.php#Resources">Reset</a>
    </form>

    <div class="learning-layout">

        <div class="resource-main">

            <div class="resource-grid">

                <?php /* OLD LOOP (replaced by SELECT data)
                <?php foreach ($beginnerCourses as $resource): ?>
                      <article class="resource-card">
                        <img src="<?= $resource["image"] ?>" alt="<?= $resource["alt"] ?>">
                        <h3><?= $resource["title"] ?></h3>
                        <p><?= $resource["description"] ?></p>
                      </article>
                    <?php endforeach; ?>

                    <?php foreach ($intermeddiate_Courses as $resource): ?>
                      <article class="resource-card">
                        <img src="<?= $resource["image"] ?>" alt="<?= $resource["alt"] ?>">
                        <h3><?= $resource["title"] ?></h3>
                        <p><?= $resource["description"] ?></p>
                      </article>
                    <?php endforeach; ?>
                */ ?>

                <!-- NEW: cards from database -->
                <?php if (!$rows): ?>
                    <p>No records found.</p>
                <?php endif; ?>

                <?php foreach ($rows as $row): ?>
                    <article class="resource-card">
                        <?php if (!empty($row['MainImage'])): ?>
                            <img src="uploads/<?= rawurlencode($row['MainImage']) ?>" alt="<?= htmlspecialchars($row['Title']) ?>">
                        <?php endif; ?>
                        <h3><?= htmlspecialchars($row['Title']) ?></h3>
                        <p>Course: <?= htmlspecialchars($row['CourseName']) ?></p>
                        <p><?= htmlspecialchars($row['ResourceType'] ?? '') ?></p>
                        <?php if (!empty($row['URL'])): ?>
                            <a href="<?= htmlspecialchars($row['URL']) ?>" target="_blank" rel="noopener">Open resource</a>
                        <?php endif; ?>
                        <a href="edit.php?id=<?= (int) $row['ResourceID'] ?>">Edit</a>
                        <a href="delete.php?id=<?= (int) $row['ResourceID'] ?>">Delete</a>
                    </article>
                <?php endforeach; ?>

                <!-- NEW: page links -->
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
                    $url = 'index.php?' . http_build_query($linkParams) . '#Resources';
                    echo '<a href="' . htmlspecialchars($url) . '">' . $i . '</a> ';
                }
                ?>
                </div>

                    <!-- 3.2 -->

                    <?php /* OLD (depended on the array)
                    <h2>Course at a Glance</h2>
                        <ul>
                            <?php foreach ($courseSummaries as $summary): ?>
                                <li><?= $summary ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <h2>Total Study Time</h2>

                    <!-- 3.3 -->
                        <p>Total study time: <?= $totalWeeks ?> weeks</p>
                    */ ?>

                    <!-- NEW: glance + total from database -->
                    <h2>Resources at a Glance</h2>
                        <ul>
                            <?php foreach ($rows as $row): ?>
                                <li><?= htmlspecialchars($row['Title']) ?> (<?= htmlspecialchars($row['ResourceType'] ?? 'N/A') ?>)</li>
                            <?php endforeach; ?>
                        </ul>
                        <p>Total resources: <?= $totalRecords ?></p>
            </div>

        </div>

        <aside class="study-sidebar">

            <h3>Study Tips</h3>

            <ul>
                <li>Wake up early.</li>
                <li>Make a daily study plan.</li>
                <li>Avoid distractions.</li>
                <li>Take regular breaks.</li>
                <li>Practice every day.</li>
            </ul>

            <h3>Announcements</h3>
            <p>Welcome to our 5AM StudyHub learning community!</p>

            <h3>Useful Websites</h3>
            <ul>
                <li><a>W3Schools</a></li>
                <li><a>GeeksforGeeks</a></li>
                <li><a>Khan Academy</a></li>
            </ul>

        </aside>

    </div>

</section>

<section id="Multimedia" class="multimedia-section">

    <h2>Multimedia Learning</h2>
    <p>Learn through videos and audio resources.</p>

    <div class="media-container">

        <article class="media-card">

            <h3>Learning Video</h3>

            <video controls width="100%">
                <source src="Videos/study-video.mp4" type="video/mp4">
                Your browser does not support HTML5 video.
            </video>

            <p>Watch educational videos to improve your understanding.</p>

        </article>


        <article class="media-card">

            <h3>Learning Audio</h3>

            <audio controls>
                <source src="Audio/study-audio.mp3" type="audio/mpeg">
                Your browser does not support HTML5 audio.
            </audio>

            <p>Listen to educational audio while studying.</p>

        </article>

    </div>

</section>

        </main>

        <footer>
            5AM STUDY GROUP
        </footer>
    </body>
    </html>