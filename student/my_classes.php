<?php
session_start();
require_once "../db.php";

if (!isset($_SESSION["student_id"])) {
    header("Location: student_login.html");
    exit();
}

$studentId = (int) $_SESSION["student_id"];
require_once __DIR__ . "/academic_db.php";

$studentStmt = $conn->prepare(
    "SELECT student_name, roll_no, semester, section, stream
     FROM students WHERE id = ? LIMIT 1"
);
$studentStmt->bind_param("i", $studentId);
$studentStmt->execute();
$student = $studentStmt->get_result()->fetch_assoc();
$studentStmt->close();

if (!$student) {
    session_destroy();
    header("Location: student_login.html");
    exit();
}

$stream = trim((string)($student["stream"] ?? ""));
$semesterRaw = trim((string)($student["semester"] ?? ""));
$semesterNumber = (int)preg_replace('/\\D+/', '', $semesterRaw);
$section = trim((string)($student["section"] ?? ""));
$semesterExpr = "CAST(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(LOWER(TRIM(semester)),'semester',''),'st',''),'nd',''),'rd',''),'th','') AS UNSIGNED)";

$classes = [];
$subjects = [];
if ($stream !== "" && $semesterNumber > 0 && $section !== "") {
    $sql = "SELECT c.id, c.class_name, c.subject_name AS subject, c.semester, c.section,
                   COALESCE(t.full_name, 'Assigned Teacher') AS teacher_name,
                   c.created_at AS enrolled_at
            FROM classes c
            LEFT JOIN teachers t ON t.id = c.teacher_id
            WHERE LOWER(TRIM(c.stream)) = LOWER(?)
              AND $semesterExpr = ?
              AND LOWER(TRIM(c.section)) = LOWER(?)
            ORDER BY c.subject_name ASC, c.class_name ASC";
    $classStmt = $academicConn->prepare($sql);
    $classStmt->bind_param("sis", $stream, $semesterNumber, $section);
    $classStmt->execute();
    $classResult = $classStmt->get_result();
    while ($row = $classResult->fetch_assoc()) {
        $classes[] = $row;
        $subjectName = trim($row["subject"] ?? "");
        if ($subjectName !== "") $subjects[$subjectName] = true;
    }
    $classStmt->close();
}
$totalClasses = count($classes);
$totalSubjects = count($subjects);

function e($value): string
{
    return htmlspecialchars((string) ($value ?? ""), ENT_QUOTES, "UTF-8");
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Classes | Class Management System</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        .mc-content {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto
        }

        .mc-heading {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 18px;
            margin-bottom: 24px
        }

        .mc-heading h1 {
            margin: 0 0 7px;
            font-size: 28px;
            color: #252525
        }

        .mc-heading p {
            margin: 0;
            color: #777
        }

        .mc-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #fff3e9;
            color: #d96b18;
            border: 1px solid #ffdfc5;
            border-radius: 30px;
            padding: 10px 15px;
            font-size: 13px;
            font-weight: 700
        }

        .mc-stats {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 25px
        }

        .mc-stat {
            background: #fff;
            border: 1px solid #f0ece8;
            border-radius: 15px;
            padding: 20px;
            display: flex;
            align-items: center;
            gap: 16px;
            box-shadow: 0 5px 18px rgba(30, 20, 10, .04)
        }

        .mc-stat-icon {
            width: 49px;
            height: 49px;
            border-radius: 13px;
            display: grid;
            place-items: center;
            background: #fff0e4;
            color: #e87520;
            font-size: 20px
        }

        .mc-stat strong {
            display: block;
            font-size: 25px;
            color: #222;
            line-height: 1.2
        }

        .mc-stat span:last-child {
            font-size: 13px;
            color: #777
        }

        .mc-toolbar {
            background: #fff;
            border: 1px solid #f0ece8;
            border-radius: 14px;
            padding: 16px;
            display: grid;
            grid-template-columns: minmax(200px, 1fr) minmax(160px, 220px) minmax(150px, 190px);
            gap: 12px;
            margin-bottom: 20px
        }

        .mc-control {
            position: relative
        }

        .mc-control i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #999
        }

        .mc-control input,
        .mc-control select {
            width: 100%;
            height: 44px;
            border: 1px solid #e8e4df;
            border-radius: 9px;
            padding: 0 12px;
            background: #fff;
            color: #333;
            outline: none;
            font: inherit;
            font-size: 14px
        }

        .mc-control input {
            padding-left: 39px
        }

        .mc-control input:focus,
        .mc-control select:focus {
            border-color: #ed8a43;
            box-shadow: 0 0 0 3px rgba(237, 138, 67, .12)
        }

        .mc-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px
        }

        .mc-card {
            background: #fff;
            border: 1px solid #eee9e4;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 5px 18px rgba(30, 20, 10, .04);
            transition: transform .2s, box-shadow .2s
        }

        .mc-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(30, 20, 10, .08)
        }

        .mc-card-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            margin-bottom: 17px
        }

        .mc-subject-icon {
            width: 45px;
            height: 45px;
            border-radius: 12px;
            background: linear-gradient(145deg, #ffb16d, #e87520);
            display: grid;
            place-items: center;
            color: #fff;
            font-size: 19px;
            box-shadow: 0 5px 10px rgba(232, 117, 32, .2)
        }

        .mc-subject-tag {
            font-size: 11px;
            letter-spacing: .5px;
            text-transform: uppercase;
            color: #d96b18;
            font-weight: 800;
            background: #fff3e9;
            padding: 7px 10px;
            border-radius: 20px
        }

        .mc-card h3 {
            margin: 0 0 6px;
            color: #252525;
            font-size: 19px
        }

        .mc-class-name {
            margin: 0;
            color: #888;
            font-size: 13px
        }

        .mc-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 13px;
            padding: 16px 0;
            border-top: 1px solid #f1eeeb;
            border-bottom: 1px solid #f1eeeb
        }

        .mc-info small {
            display: block;
            color: #999;
            font-size: 11px;
            margin-bottom: 5px
        }

        .mc-info strong {
            font-size: 13px;
            color: #444;
            font-weight: 600;
            overflow-wrap: anywhere
        }

        .mc-teacher {
            display: flex;
            align-items: center;
            gap: 9px;
            margin-top: 15px;
            color: #555;
            font-size: 13px
        }

        .mc-teacher i {
            color: #e87520
        }

        .mc-card-bottom {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-top: 17px
        }

        .mc-enrolled {
            font-size: 11px;
            color: #999
        }

        .mc-details {
            border: 0;
            border-radius: 8px;
            padding: 9px 13px;
            background: #fff0e4;
            color: #d96b18;
            font-weight: 700;
            font-size: 12px;
            cursor: pointer
        }

        .mc-details:hover {
            background: #e87520;
            color: #fff
        }

        .mc-extra {
            display: none;
            margin-top: 14px;
            padding: 13px;
            background: #fffaf6;
            border-radius: 9px;
            color: #666;
            font-size: 13px;
            line-height: 1.6
        }

        .mc-extra.open {
            display: block
        }

        .mc-empty {
            grid-column: 1/-1;
            text-align: center;
            padding: 48px 20px;
            background: #fff;
            border: 1px dashed #e5d8cd;
            border-radius: 14px;
            color: #888
        }

        .mc-empty i {
            font-size: 35px;
            color: #e9a16d;
            margin-bottom: 12px
        }

        .mc-empty h3 {
            color: #444;
            margin: 8px 0
        }

        .mc-count {
            font-size: 12px;
            color: #888;
            margin: 0 0 12px
        }

        @media(max-width:850px) {
            .mc-grid {
                grid-template-columns: 1fr
            }

            .mc-toolbar {
                grid-template-columns: 1fr 1fr
            }

            .mc-control:first-child {
                grid-column: 1/-1
            }
        }

        @media(max-width:560px) {
            .mc-stats {
                gap: 10px
            }

            .mc-stat {
                padding: 14px;
                gap: 10px
            }

            .mc-stat-icon {
                width: 40px;
                height: 40px
            }

            .mc-stat strong {
                font-size: 21px
            }

            .mc-toolbar {
                grid-template-columns: 1fr
            }

            .mc-control:first-child {
                grid-column: auto
            }

            .mc-heading {
                display: block
            }

            .mc-pill {
                margin-top: 14px
            }

            .mc-info {
                gap: 9px
            }
        }
    </style>
</head>

<body class="student-portal teacher-dashboard-page">
    <div class="teacher-dashboard">
        <header class="dashboard-header">
            <div class="dashboard-brand"><i class="fa-solid fa-graduation-cap"></i><span>Class Management System</span>
            </div>
            <div class="dashboard-page-title">My Classes</div>
            <div class="dashboard-header-right">
                <button class="teacher-profile-button" id="studentProfileButton" type="button">
                    <span class="teacher-avatar"><i class="fa-solid fa-user"></i></span>
                    <span
                        class="teacher-profile-text"><strong><?= e($student["student_name"]) ?></strong><small>Student</small></span>
                    <i class="fa-solid fa-chevron-down profile-chevron"></i>
                </button>
                <div class="teacher-profile-dropdown" id="studentProfileDropdown">
                    <a href="student_profile.php"><i class="fa-regular fa-user"></i> My Profile</a>
                    <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
                </div>
            </div>
        </header>

        <div class="dashboard-layout">
            <aside class="dashboard-sidebar">
                <nav class="dashboard-navigation">
                    <a href="student_dashboard.php" class="dashboard-nav-link"><i
                            class="fa-solid fa-house"></i><span>Dashboard</span></a>
                    <a href="my_classes.php" class="dashboard-nav-link active"><i
                            class="fa-solid fa-book-open"></i><span>My Classes</span></a>
                    <a href="student_attendance.php" class="dashboard-nav-link"><i
                            class="fa-regular fa-calendar-check"></i><span>Attendance</span></a>
                    <a href="assignments.php" class="dashboard-nav-link"><i
                            class="fa-solid fa-file-lines"></i><span>Assignments</span></a>
                    <a href="student_grades.php" class="dashboard-nav-link"><i
                            class="fa-solid fa-chart-column"></i><span>Grades</span></a>
                    <a href="student_notices.php" class="dashboard-nav-link"><i
                            class="fa-regular fa-bell"></i><span>Notice</span></a>
                    <a href="student_profile.php" class="dashboard-nav-link"><i
                            class="fa-regular fa-user"></i><span>Profile</span></a>
                </nav>
                <a href="logout.php" class="dashboard-nav-link dashboard-logout"><i
                        class="fa-solid fa-right-from-bracket"></i><span>Logout</span></a>
            </aside>

            <main class="dashboard-main">
                <div class="mc-content">
                    <section class="mc-heading">
                        <div>
                            <h1>My Classes</h1>
                            <p>View the classes you are enrolled in and the teachers who guide you.</p>
                        </div>
                        <span class="mc-pill"><i
                                class="fa-solid fa-user-graduate"></i><?= e($student["student_name"]) ?></span>
                    </section>

                    <section class="mc-stats">
                        <div class="mc-stat">
                            <div class="mc-stat-icon"><i class="fa-solid fa-book-open"></i></div>
                            <div><strong><?= $totalClasses ?></strong><span>Enrolled Classes</span></div>
                        </div>
                        <div class="mc-stat">
                            <div class="mc-stat-icon"><i class="fa-solid fa-bookmark"></i></div>
                            <div><strong><?= $totalSubjects ?></strong><span>Different Subjects</span></div>
                        </div>
                    </section>

                    <section class="mc-toolbar" aria-label="Class filters">
                        <div class="mc-control">
                            <i class="fa-solid fa-magnifying-glass"></i>
                            <input type="search" id="classSearch" placeholder="Search class, subject or teacher..."
                                aria-label="Search classes">
                        </div>
                        <div class="mc-control">
                            <select id="subjectFilter" aria-label="Filter by subject">
                                <option value="">All Subjects</option>
                                <?php foreach (array_keys($subjects) as $subject): ?>
                                    <option value="<?= e(mb_strtolower($subject, "UTF-8")) ?>"><?= e($subject) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mc-control">
                            <select id="classSort" aria-label="Sort classes">
                                <option value="subject-asc">Subject: A to Z</option>
                                <option value="subject-desc">Subject: Z to A</option>
                                <option value="class-asc">Class: A to Z</option>
                                <option value="class-desc">Class: Z to A</option>
                            </select>
                        </div>
                    </section>

                    <p class="mc-count" id="classCount">Showing <?= $totalClasses ?>
                        class<?= $totalClasses === 1 ? "" : "es" ?></p>

                    <section class="mc-grid" id="classGrid">
                        <?php if ($totalClasses === 0): ?>
                            <div class="mc-empty" id="noClasses">
                                <i class="fa-solid fa-book-open"></i>
                                <h3>No classes enrolled yet</h3>
                                <p>Your enrolled classes will appear here once your teacher adds you to a class.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($classes as $class): ?>
                                <article class="mc-card"
                                    data-subject="<?= e(mb_strtolower($class["subject"] ?? "", "UTF-8")) ?>"
                                    data-class="<?= e(mb_strtolower($class["class_name"] ?? "", "UTF-8")) ?>"
                                    data-teacher="<?= e(mb_strtolower($class["teacher_name"] ?? "", "UTF-8")) ?>">
                                    <div class="mc-card-top">
                                        <div class="mc-subject-icon"><i class="fa-solid fa-book"></i></div>
                                        <span class="mc-subject-tag"><?= e($class["subject"] ?: "Subject") ?></span>
                                    </div>
                                    <h3><?= e($class["subject"] ?: "Unnamed Subject") ?></h3>
                                    <p class="mc-class-name"><?= e($class["class_name"]) ?></p>
                                    <div class="mc-info">
                                        <div>
                                            <small>SEMESTER</small><strong><?= e($class["semester"] ?: "Not specified") ?></strong>
                                        </div>
                                        <div>
                                            <small>SECTION</small><strong><?= e($class["section"] ?: "Not specified") ?></strong>
                                        </div>
                                    </div>
                                    <div class="mc-teacher"><i
                                            class="fa-solid fa-chalkboard-user"></i><span><?= e($class["teacher_name"] ?: "Teacher not assigned") ?></span>
                                    </div>
                                    <div class="mc-card-bottom">
                                        <span class="mc-enrolled">
                                            <?php if (!empty($class["enrolled_at"])): ?>
                                                Enrolled: <?= e(date("d M Y", strtotime($class["enrolled_at"]))) ?>
                                            <?php else: ?>
                                                Enrolled class
                                            <?php endif; ?>
                                        </span>
                                        <button class="mc-details" type="button" aria-expanded="false"><i
                                                class="fa-regular fa-eye"></i> Class Details</button>
                                    </div>
                                    <div class="mc-extra">
                                        <strong>Class information</strong><br>
                                        Subject: <?= e($class["subject"] ?: "Not specified") ?><br>
                                        Class: <?= e($class["class_name"]) ?><br>
                                        Teacher: <?= e($class["teacher_name"] ?: "Not assigned") ?><br>
                                        Semester: <?= e($class["semester"] ?: "Not specified") ?> ·
                                        Section: <?= e($class["section"] ?: "Not specified") ?>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        <div class="mc-empty" id="noFilterResults" style="display:none">
                            <i class="fa-solid fa-magnifying-glass"></i>
                            <h3>No matching classes</h3>
                            <p>Try another search word or choose a different subject.</p>
                        </div>
                    </section>
                </div>
            </main>
        </div>
    </div>
    <script src="../js/script.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            const grid = document.getElementById("classGrid");
            const search = document.getElementById("classSearch");
            const subject = document.getElementById("subjectFilter");
            const sort = document.getElementById("classSort");
            const count = document.getElementById("classCount");
            const noResults = document.getElementById("noFilterResults");
            if (!grid) return;

            const cards = Array.from(grid.querySelectorAll(".mc-card"));

            function updateClasses() {
                const term = (search.value || "").trim().toLocaleLowerCase();
                const selectedSubject = (subject.value || "").toLocaleLowerCase();
                let visible = 0;

                cards.forEach(card => {
                    const matchesText = [card.dataset.subject, card.dataset.class, card.dataset.teacher]
                        .some(value => (value || "").includes(term));
                    const matchesSubject = !selectedSubject || card.dataset.subject === selectedSubject;
                    const show = matchesText && matchesSubject;
                    card.style.display = show ? "" : "none";
                    if (show) visible++;
                });

                const mode = sort.value;
                cards.sort((a, b) => {
                    let first = mode.startsWith("subject") ? a.dataset.subject : a.dataset.class;
                    let second = mode.startsWith("subject") ? b.dataset.subject : b.dataset.class;
                    return mode.endsWith("desc")
                        ? second.localeCompare(first)
                        : first.localeCompare(second);
                }).forEach(card => grid.insertBefore(card, noResults));

                count.textContent = `Showing ${visible} class${visible === 1 ? "" : "es"}`;
                noResults.style.display = cards.length > 0 && visible === 0 ? "" : "none";
            }

            search.addEventListener("input", updateClasses);
            subject.addEventListener("change", updateClasses);
            sort.addEventListener("change", updateClasses);

            grid.addEventListener("click", function (event) {
                const button = event.target.closest(".mc-details");
                if (!button) return;
                const extra = button.closest(".mc-card").querySelector(".mc-extra");
                const isOpen = extra.classList.toggle("open");
                button.setAttribute("aria-expanded", String(isOpen));
                button.innerHTML = isOpen
                    ? '<i class="fa-solid fa-eye-slash"></i> Hide Details'
                    : '<i class="fa-regular fa-eye"></i> Class Details';
            });
        });
    </script>
</body>

</html>