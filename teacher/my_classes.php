<?php
session_start();

if (!isset($_SESSION["teacher_id"])) {
    header("Location: teacher_login.html");
    exit;
}

require_once "../teacher_db.php";
$catalogConn = new mysqli("localhost", "root", "", "admin_class_management");
if ($catalogConn->connect_error) { die("Subject catalog connection failed."); }
$catalogConn->set_charset("utf8mb4");
$subjectCatalog = [];
$catalogResult = $catalogConn->query("SELECT subject_name, subject_code, stream, semester FROM subjects WHERE status='active' ORDER BY stream, semester, subject_name");
if ($catalogResult) { while ($catalogRow = $catalogResult->fetch_assoc()) { $subjectCatalog[] = $catalogRow; } }

$studentConn = new mysqli("localhost", "root", "", "class_management");
if ($studentConn->connect_error) { die("Student database connection failed."); }
$studentConn->set_charset("utf8mb4");
$teacher_id = (int) $_SESSION["teacher_id"];
$teacherName = $_SESSION["teacher_name"] ?? "Teacher";

$success = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $class_name = trim($_POST["class_name"] ?? "");
    $subject_name = trim($_POST["subject_name"] ?? "");
    $stream = trim($_POST["stream"] ?? "");
    $class_code = trim($_POST["class_code"] ?? "");
    $semester = trim($_POST["semester"] ?? "");
    $section = trim($_POST["section"] ?? "");
    $academic_year = trim($_POST["academic_year"] ?? "");
    $schedule_day = trim($_POST["schedule_day"] ?? "");
    $start_time = trim($_POST["start_time"] ?? "");
    $room_number = trim($_POST["room_number"] ?? "");

    if (
        $class_name === "" ||
        $subject_name === "" ||
        $stream === "" ||
        $class_code === "" ||
        $semester === "" ||
        $section === "" ||
        $academic_year === "" ||
        $schedule_day === "" ||
        $start_time === ""
    ) {
        $error = "Please fill in all required fields.";

    } else {

        $stmt = $conn->prepare(
            "INSERT INTO classes (
                teacher_id,
                class_name,
                subject_name,
                class_code,
                semester,
                stream,
                section,
                academic_year,
                schedule_day,
                start_time,
                room_number
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );

        if (!$stmt) {

            $error = "Unable to prepare the database query.";

        } else {

            $stmt->bind_param(
                "issssssssss",
                $teacher_id,
                $class_name,
                $subject_name,
                $class_code,
                $semester,
                $stream,
                $section,
                $academic_year,
                $schedule_day,
                $start_time,
                $room_number
            );

            if ($stmt->execute()) {

                $stmt->close();

                header("Location: my_classes.php?created=1");
                exit;

            } elseif ($stmt->errno == 1062) {

                $error = "This class code already exists. Please use another code.";

            } else {

                $error = "Unable to create class. Please try again.";

            }

            $stmt->close();
        }
    }
}

if (isset($_GET["created"]) && $_GET["created"] == "1") {
    $success = "Class created successfully!";
}


/* =====================================
   FETCH TEACHER'S CLASSES
===================================== */

$allClasses = [];
$subjects = [];
$totalStudents = 0;

$stmt = $conn->prepare(
    "SELECT *
     FROM classes
     WHERE teacher_id = ?
     ORDER BY id DESC"
);

if ($stmt) {

    $stmt->bind_param("i", $teacher_id);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {

        $allClasses[] = $row;

        $subjects[$row["subject_name"]] = true;
    }

    $stmt->close();
}

$totalClasses = count($allClasses);
$totalSubjects = count($subjects);
// Count students using class metadata already fetched from the teacher database.
// Do not JOIN the students database's classes table: its legacy schema does not
// contain stream (and may use a different subject/class structure).
$totalStudents = 0;
$countStudentsStmt = $studentConn->prepare(
    "SELECT COUNT(*) FROM students
     WHERE TRIM(stream) = ?
       AND TRIM(semester) = ?
       AND TRIM(section) = ?"
);
if ($countStudentsStmt) {
    foreach ($allClasses as $classRow) {
        $classStream = trim((string)($classRow["stream"] ?? ""));
        $classSemester = trim((string)($classRow["semester"] ?? ""));
        $classSection = trim((string)($classRow["section"] ?? ""));
        if ($classStream === "" || $classSemester === "" || $classSection === "") {
            continue;
        }
        $countStudentsStmt->bind_param("sss", $classStream, $classSemester, $classSection);
        if ($countStudentsStmt->execute()) {
            $countResult = $countStudentsStmt->get_result();
            if ($countResult && ($countRow = $countResult->fetch_row())) {
                $totalStudents += (int)$countRow[0];
            }
        }
    }
    $countStudentsStmt->close();
}


function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>My Classes | Class Management System</title>

    <link rel="stylesheet" href="../css/style.css">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

</head>

<body class="teacher-dashboard-page my-classes-page">
<div class="my-classes-page">

    <!-- PAGE HEADER -->

<header class="classes-header">

    <div class="classes-header-left">

        <h1>My Classes</h1>

        <p>Welcome back, <?= e($teacherName) ?>!</p>

        <p>Manage your classes, subjects and schedules.</p>

    </div>

    <a href="teacher_dashboard.php" class="back-dashboard-btn">

        <i class="fa-solid fa-arrow-left"></i>

        Back to Dashboard

    </a>

</header>

    <!-- SUCCESS AND ERROR MESSAGES -->

    <?php if ($success !== ""): ?>

        <div class="message success">
            <?= e($success) ?>
        </div>

    <?php endif; ?>


    <?php if ($error !== ""): ?>

        <div class="message error">
            <?= e($error) ?>
        </div>

    <?php endif; ?>


    <!-- SUMMARY CARDS -->

    <section class="class-summary">

        <div class="summary-card">

            <div class="summary-icon">
                <i class="fa-solid fa-chalkboard"></i>
            </div>

            <div>
                <p>Total Classes</p>
                <h2 id="totalClasses">
                    <?= $totalClasses ?>
                </h2>
            </div>

        </div>


        <div class="summary-card">

            <div class="summary-icon">
                <i class="fa-solid fa-book-open"></i>
            </div>

            <div>
                <p>Total Subjects</p>
                <h2 id="totalSubjects">
                    <?= $totalSubjects ?>
                </h2>
            </div>

        </div>


        <div class="summary-card">

            <div class="summary-icon">
                <i class="fa-solid fa-user-graduate"></i>
            </div>

            <div>
                <p>Total Students</p>
                <h2 id="totalStudents">
                    <?= (int) $totalStudents ?>
                </h2>
            </div>

        </div>

    </section>


    <!-- SEARCH AND FILTERS -->

    <section class="class-filters">

        <div class="class-search">

            <i class="fa-solid fa-magnifying-glass"></i>

            <input
                type="text"
                id="searchClass"
                placeholder="Search by class or subject..."
            >

        </div>


        <select id="semesterFilter">

            <option value="">All Semesters</option>

            <option value="1st Semester">1st Semester</option>

            <option value="2nd Semester">2nd Semester</option>

            <option value="3rd Semester">3rd Semester</option>

            <option value="4th Semester">4th Semester</option>

            <option value="5th Semester">5th Semester</option>

            <option value="6th Semester">6th Semester</option>

        </select>


        <select id="sectionFilter">
            <option value="">All Sections</option>
            <?php
            $availableSections = [];
            foreach ($allClasses as $classRow) {
                $sec = trim((string)($classRow["section"] ?? ""));
                if ($sec !== "") $availableSections[$sec] = true;
            }
            foreach (array_keys($availableSections) as $sec):
            ?>
                <option value="<?= e($sec) ?>"><?= e($sec) ?></option>
            <?php endforeach; ?>
        </select>

    </section>


    <!-- CLASSES LIST -->

    <section class="classes-list-section">

        <div class="classes-list-heading">

            <div>
                <h2>Your Classes</h2>

                <p>View and manage your assigned classes.</p>
            </div>

            <span id="classCount">
                <?= $totalClasses ?>
                <?= $totalClasses === 1 ? "class" : "classes" ?>
            </span>

        </div>


        <!-- CLASS CARDS -->

        <div class="classes-grid" id="classesGrid">

            <?php foreach ($allClasses as $class): ?>

                <article
                    class="class-card"
                    data-class-name="<?= e(strtolower($class["class_name"])) ?>"
                    data-subject-name="<?= e(strtolower($class["subject_name"])) ?>"
                    data-semester="<?= e($class["semester"]) ?>"
                    data-section="<?= e($class["section"]) ?>"
                >

                    <div class="class-card-header">

                        <div class="class-card-icon">
                            <i class="fa-solid fa-chalkboard"></i>
                        </div>

                        <span class="class-code">
                            <?= e($class["class_code"]) ?>
                        </span>

                    </div>


                    <h3>
                        <?= e($class["class_name"]) ?>
                    </h3>


                    <p class="class-subject">
                        <i class="fa-solid fa-book"></i>

                        <?= e($class["subject_name"]) ?>
                    </p>


                    <div class="class-card-details">

                        <p>
                            <i class="fa-solid fa-graduation-cap"></i>

                            <strong>Semester:</strong>

                            <?= e($class["semester"]) ?>
                        </p>


                        <p>
                            <i class="fa-solid fa-users"></i>

                            <strong>Section:</strong>

                            <?= e($class["section"]) ?>
                        </p>


                        <p>
                            <i class="fa-solid fa-calendar"></i>

                            <strong>Academic Year:</strong>

                            <?= e($class["academic_year"]) ?>
                        </p>


                        <p>
                            <i class="fa-solid fa-calendar-day"></i>

                            <strong>Day:</strong>

                            <?= e($class["schedule_day"]) ?>
                        </p>


                        <p>
                            <i class="fa-solid fa-clock"></i>

                            <strong>Time:</strong>

                            <?= e(date("h:i A", strtotime($class["start_time"]))) ?>
                        </p>


                        <?php if (!empty($class["room_number"])): ?>

                            <p>
                                <i class="fa-solid fa-location-dot"></i>

                                <strong>Room:</strong>

                                <?= e($class["room_number"]) ?>
                            </p>

                        <?php endif; ?>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>


        <!-- EMPTY MESSAGE -->

        <div
            class="no-classes"
            id="noClasses"
            style="<?= $totalClasses > 0 ? "display:none;" : "" ?>"
        >

            <i class="fa-solid fa-chalkboard-user"></i>

            <h3>No Classes Found</h3>

            <p>Create a new class or change your search filters.</p>

        </div>

    </section>

</div>


<!-- CREATE CLASS MODAL -->

<div class="class-modal-overlay" id="classModal">

    <div class="class-modal">

        <div class="class-modal-header">

            <div>
                <h2>Create New Class</h2>

                <p>Enter the class details below.</p>
            </div>

            <button
                type="button"
                class="modal-close-btn"
                onclick="closeClassModal()"
                aria-label="Close"
            >
                <i class="fa-solid fa-xmark"></i>
            </button>

        </div>


        <!-- NORMAL PHP FORM: NO JSON, NO AJAX -->

        <form
            id="createClassForm"
            method="POST"
            action="my_classes.php"
        >

            <div class="class-form-grid">


                <div class="class-form-group">

                    <label for="className">Class Name</label>

                    <input
                        type="text"
                        id="className"
                        name="class_name"
                        placeholder="e.g. BCA 3rd Year"
                        required
                    >

                </div>


                <div class="class-form-group">

                    <label for="subjectName">Subject Name</label>

                    <select id="subjectName" name="subject_name" class="stream-subject-select" required>
                        <option value="">Select Stream and Semester first</option>
                        <?php foreach ($subjectCatalog as $sub): ?>
                            <option value="<?= htmlspecialchars($sub['subject_name']) ?>" data-stream="<?= htmlspecialchars($sub['stream']) ?>" data-semester="<?= htmlspecialchars($sub['semester']) ?>"><?= htmlspecialchars($sub['subject_name']) ?><?= $sub['subject_code'] ? ' ('.htmlspecialchars($sub['subject_code']).')' : '' ?></option>
                        <?php endforeach; ?>
                    </select>

                </div>


                <div class="class-form-group">

                    <label for="classCode">Class Code</label>

                    <input
                        type="text"
                        id="classCode"
                        name="class_code"
                        placeholder="e.g. JAVA501"
                        required
                    >

                </div>


                <div class="class-form-group">
                    <label for="stream">Stream</label>
                    <select id="stream" name="stream" required>
                        <option value="">Select Stream</option><option>BCA</option><option>BBA</option><option>B.Tech</option><option>MCA</option>
                    </select>
                </div>

                <div class="class-form-group">

                    <label for="semester">Semester</label>

                    <select id="semester" name="semester" required>

                        <option value="">Select Semester</option>

                        <option value="1st Semester">1st Semester</option>

                        <option value="2nd Semester">2nd Semester</option>

                        <option value="3rd Semester">3rd Semester</option>

                        <option value="4th Semester">4th Semester</option>

                        <option value="5th Semester">5th Semester</option>

                        <option value="6th Semester">6th Semester</option>

                    </select>

                </div>


                <div class="class-form-group">

                    <label for="section">Section</label>

                    <select id="section" name="section" required>

                        <option value="">Select Section</option>

                        <option value="K1">K1</option>

                        <option value="K2">K2</option>

                        <option value="K3">K3</option>

                    </select>

                </div>


                <div class="class-form-group">

                    <label for="academicYear">Academic Year</label>

                    <input
                        type="text"
                        id="academicYear"
                        name="academic_year"
                        placeholder="e.g. 2026-2027"
                        required
                    >

                </div>


                <div class="class-form-group">

                    <label for="scheduleDay">Class Day</label>

                    <select id="scheduleDay" name="schedule_day" required>

                        <option value="">Select Day</option>

                        <option value="Monday">Monday</option>

                        <option value="Tuesday">Tuesday</option>

                        <option value="Wednesday">Wednesday</option>

                        <option value="Thursday">Thursday</option>

                        <option value="Friday">Friday</option>

                        <option value="Saturday">Saturday</option>

                    </select>

                </div>


                <div class="class-form-group">

                    <label for="startTime">Class Time</label>

                    <input
                        type="time"
                        id="startTime"
                        name="start_time"
                        required
                    >

                </div>


                <div class="class-form-group">

                    <label for="roomNumber">Room Number</label>

                    <input
                        type="text"
                        id="roomNumber"
                        name="room_number"
                        placeholder="e.g. Room 204"
                    >

                </div>

            </div>


            <div class="class-modal-actions">

                <button
                    type="button"
                    class="cancel-class-btn"
                    onclick="closeClassModal()"
                >
                    Cancel
                </button>


                <button type="submit" class="save-class-btn">

                    <i class="fa-solid fa-plus"></i>

                    Create Class

                </button>

            </div>

        </form>

    </div>

</div>


<script>

const classModal = document.getElementById("classModal");

function openClassModal() {
    classModal.classList.add("active");
}

function closeClassModal() {
    classModal.classList.remove("active");
}


/* Close modal when clicking outside */

classModal.addEventListener("click", function(event) {

    if (event.target === classModal) {
        closeClassModal();
    }

});

const searchClass = document.getElementById("searchClass");

const semesterFilter = document.getElementById("semesterFilter");

const sectionFilter = document.getElementById("sectionFilter");

const classesGrid = document.getElementById("classesGrid");

const noClasses = document.getElementById("noClasses");

const classCount = document.getElementById("classCount");


function filterClasses() {

    const searchValue = searchClass.value.toLowerCase().trim();

    const selectedSemester = semesterFilter.value;

    const selectedSection = sectionFilter.value;

    const cards = classesGrid.querySelectorAll(".class-card");

    let visibleCount = 0;


    cards.forEach(function(card) {

        const className = card.dataset.className || "";

        const subjectName = card.dataset.subjectName || "";

        const semester = card.dataset.semester || "";

        const section = card.dataset.section || "";


        const matchesSearch =
            className.includes(searchValue) ||
            subjectName.includes(searchValue);


        const matchesSemester =
            selectedSemester === "" ||
            semester === selectedSemester;


        const matchesSection =
            selectedSection === "" ||
            section === selectedSection;


        if (
            matchesSearch &&
            matchesSemester &&
            matchesSection
        ) {

            card.style.display = "";

            visibleCount++;

        } else {

            card.style.display = "none";

        }

    });


    noClasses.style.display = visibleCount === 0 ? "block" : "none";

    classCount.textContent =
        visibleCount + (visibleCount === 1 ? " class" : " classes");

}


searchClass.addEventListener("input", filterClasses);

semesterFilter.addEventListener("change", filterClasses);

sectionFilter.addEventListener("change", filterClasses);


<?php if ($error !== ""): ?>

    openClassModal();

<?php endif; ?>
</script>

<script>
document.addEventListener('DOMContentLoaded',function(){
 const form=document.querySelector('form');if(!form)return;
 const stream=form.querySelector('select[name="stream"]'), semester=form.querySelector('select[name="semester"]'), subject=form.querySelector('.stream-subject-select');
 if(!stream||!semester||!subject)return;
 const opts=Array.from(subject.options).slice(1).map(o=>({v:o.value,t:o.textContent,s:o.dataset.stream,m:o.dataset.semester}));
 function norm(v){return String(v||'').toLowerCase().replace(/\s+/g,' ').trim();}
 function update(){const st=norm(stream.value),sem=norm(semester.value),old=subject.value;subject.innerHTML='<option value="">Select Subject</option>';let n=0;opts.forEach(o=>{const a=norm(o.m),b=sem.replace(/\D/g,''),c=a.replace(/\D/g,'');if(st&&sem&&norm(o.s)===st&&(a===sem||(b&&b===c))){const x=document.createElement('option');x.value=o.v;x.textContent=o.t;subject.appendChild(x);n++;}});if(!n){const x=document.createElement('option');x.value='';x.textContent=st&&sem?'No subjects for this Stream/Semester':'Select Stream and Semester first';subject.appendChild(x);}if(Array.from(subject.options).some(o=>o.value===old))subject.value=old;}
 stream.addEventListener('change',update);semester.addEventListener('change',update);update();
});
</script>
</body>
</html>