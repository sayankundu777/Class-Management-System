<?php
session_start();
require_once "../teacher_db.php";
function semester_num($value) { return preg_replace('/\D+/', '', (string)$value); }
function sql_sem($column) { return "CAST(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(LOWER(TRIM(COALESCE($column,''))),'semester',''),'st',''),'nd',''),'rd',''),'th','') AS UNSIGNED)"; }

if (!isset($_SESSION["teacher_id"])) { header("Location: teacher_login.html"); exit(); }
$sourceTeacherId=(int)$_SESSION['teacher_id'];
$studentConn=new mysqli("localhost","root","","class_management");
$gradeConn=new mysqli("localhost","root","","teacher_classs_management");
if($studentConn->connect_error || $gradeConn->connect_error) die("Database connection failed. Please check WAMP databases.");
$studentConn->set_charset("utf8mb4"); $gradeConn->set_charset("utf8mb4");
$col=$studentConn->query("SHOW COLUMNS FROM students LIKE 'stream'");
if($col && $col->num_rows===0) $studentConn->query("ALTER TABLE students ADD COLUMN stream VARCHAR(50) NULL AFTER password");
// Admin-created classes and grade records are centralized in teacher_classs_management.
$employeeId=''; $sourceStmt=$conn->prepare("SELECT employee_id FROM teachers WHERE id=? LIMIT 1");
if($sourceStmt){$sourceStmt->bind_param("i",$sourceTeacherId);$sourceStmt->execute();$sr=$sourceStmt->get_result()->fetch_assoc();$employeeId=trim((string)($sr['employee_id']??''));$sourceStmt->close();}
$teacherId=$sourceTeacherId;
$teacherStmt=$conn->prepare("SELECT full_name,email,employee_id,department,profile_picture FROM teachers WHERE id=? LIMIT 1");
$teacher=[]; $teacherName="Teacher";
if($teacherStmt){$teacherStmt->bind_param("i",$sourceTeacherId);$teacherStmt->execute();$teacher=$teacherStmt->get_result()->fetch_assoc() ?: []; $teacherStmt->close();}
$teacherName=$teacher['full_name'] ?? "Teacher";
if($employeeId!==''){$map=$gradeConn->prepare("SELECT id FROM teachers WHERE employee_id=? LIMIT 1");if($map){$map->bind_param("s",$employeeId);$map->execute();$mr=$map->get_result()->fetch_assoc();if($mr)$teacherId=(int)$mr['id'];$map->close();}}
$assignedGroups=[];$groupStmt=$gradeConn->prepare("SELECT DISTINCT TRIM(stream) stream,TRIM(semester) semester,TRIM(section) section FROM classes WHERE teacher_id=? AND TRIM(COALESCE(stream,''))<>'' AND TRIM(COALESCE(semester,''))<>'' AND TRIM(COALESCE(section,''))<>''");
if($groupStmt){$groupStmt->bind_param("i",$teacherId);$groupStmt->execute();$gr=$groupStmt->get_result();while($r=$gr->fetch_assoc())$assignedGroups[]=$r;$groupStmt->close();}
$semesters=[];$streams=[];$sections=[];
foreach($assignedGroups as $g){if(!in_array($g['semester'],$semesters,true))$semesters[]=$g['semester'];if(!in_array($g['stream'],$streams,true))$streams[]=$g['stream'];if(!in_array($g['section'],$sections,true))$sections[]=$g['section'];}
sort($semesters);sort($streams);sort($sections);
$selected_semester=trim($_GET['semester']??'');$selected_stream=trim($_GET['stream']??'');$selected_section=trim($_GET['section']??'');
$subject_name=trim($_GET['subject_name']??'');$exam_type=$_GET['exam_type']??'Internal';
if(!in_array($selected_semester,$semesters,true))$selected_semester='';
if(!in_array($selected_stream,$streams,true))$selected_stream='';
if(!in_array($selected_section,$sections,true))$selected_section='';
if(!in_array($exam_type,['Internal','External'],true))$exam_type='Internal';
$total_marks=($exam_type==='External')?100:50;
$subjects=[];
if($selected_stream!=='' && $selected_semester!==''){
    $subSql = "SELECT DISTINCT subject_name FROM subjects WHERE LOWER(TRIM(stream))=LOWER(?) AND ".sql_sem("semester")."=? AND (status='active' OR status IS NULL) ORDER BY subject_name";
    $sub=$gradeConn->prepare($subSql);
    $semNo=(int)semester_num($selected_semester);
    if($sub){$sub->bind_param("si",$selected_stream,$semNo);$sub->execute();$sr=$sub->get_result();while($r=$sr->fetch_assoc())$subjects[]=$r['subject_name'];$sub->close();}
    if($subject_name!=='' && !in_array($subject_name,$subjects,true))$subject_name='';
}
$can_generate=($selected_semester!=='' && $selected_stream!=='' && $selected_section!=='' && $subject_name!=='' && in_array(['stream'=>$selected_stream,'semester'=>$selected_semester,'section'=>$selected_section],array_map(function($g){return ['stream'=>$g['stream'],'semester'=>$g['semester'],'section'=>$g['section']];},$assignedGroups),true));
$students=null;
if($can_generate){
    $gradeSemExpr = sql_sem("g.semester");
    $studentSemExpr = sql_sem("s.semester");
    $stmt=$studentConn->prepare("SELECT s.id,s.student_name,s.roll_no,g.obtained_marks,g.grade FROM students s LEFT JOIN teacher_classs_management.grades g ON g.student_id=s.id AND $gradeSemExpr=? AND LOWER(TRIM(g.stream))=LOWER(TRIM(?)) AND LOWER(TRIM(g.section))=LOWER(TRIM(?)) AND g.subject_name=? AND g.exam_type=? WHERE $studentSemExpr=? AND LOWER(TRIM(COALESCE(s.stream,'')))=LOWER(TRIM(?)) AND LOWER(TRIM(COALESCE(s.section,'')))=LOWER(TRIM(?)) ORDER BY s.roll_no ASC");
    if($stmt){$semNo=(int)semester_num($selected_semester);$stmt->bind_param("issssiss",$semNo,$selected_stream,$selected_section,$subject_name,$exam_type,$semNo,$selected_stream,$selected_section);$stmt->execute();$students=$stmt->get_result();$stmt->close();}
}

/* =========================================
   CSRF TOKEN
========================================= */

if (empty($_SESSION['grades_csrf'])) {
    $_SESSION['grades_csrf'] = bin2hex(random_bytes(32));
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Grades Management | Class Management System</title>

    <link rel="stylesheet" href="../css/style.css">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>

/* =========================================
   GRADES PAGE
========================================= */

* {
    box-sizing: border-box;
}

.grades-content {
    width: 100%;
    max-width: 1250px;
    margin: 0 auto;
    padding: 25px;
}

/* Remove dashboard layout spacing */

.dashboard-layout {
    display: block !important;
    width: 100%;
}

.dashboard-main {
    width: 100% !important;
    max-width: 100% !important;
    margin: 0 !important;
    padding: 0 !important;
}

.dashboard-illustration {
    display: none !important;
}

/* =========================================
   BACK BUTTON
========================================= */

.grades-back-btn {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    padding: 10px 17px;
    margin-bottom: 22px;
    background: #2563eb;
    color: #ffffff;
    text-decoration: none;
    border-radius: 9px;
    font-size: 14px;
    font-weight: 600;
    transition: 0.3s;
}

.grades-back-btn:hover {
    background: #1d4ed8;
    color: #ffffff;
    transform: translateY(-2px);
}

/* =========================================
   PAGE HEADING
========================================= */

.grades-page-heading {
    margin-bottom: 25px;
}

.grades-page-heading h1 {
    font-size: 27px;
    color: #1e293b;
    margin-bottom: 7px;
}

.grades-page-heading p {
    color: #64748b;
    font-size: 14px;
}

/* =========================================
   MESSAGES
========================================= */

.grades-message {
    padding: 13px 17px;
    border-radius: 10px;
    margin-bottom: 18px;
    font-size: 14px;
    font-weight: 600;
}

.grades-message.success {
    background: #dcfce7;
    color: #166534;
    border: 1px solid #bbf7d0;
}

.grades-message.error {
    background: #fee2e2;
    color: #991b1b;
    border: 1px solid #fecaca;
}

/* =========================================
   FILTER CARD
========================================= */

.grades-filter-card {
    background: #ffffff;
    padding: 25px;
    border-radius: 15px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 4px 15px rgba(15, 23, 42, 0.05);
    margin-bottom: 25px;
}

.grades-filter-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 20px;
}

.grades-field {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.grades-field label {
    font-size: 13px;
    font-weight: 600;
    color: #334155;
}

.grades-field select,
.grades-field input {
    width: 100%;
    height: 44px;
    padding: 0 13px;
    border: 1px solid #cbd5e1;
    border-radius: 9px;
    outline: none;
    background: #ffffff;
    color: #334155;
    font-size: 14px;
    transition: 0.2s;
}

.grades-field select:focus,
.grades-field input:focus {
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.10);
}

.grades-field select:disabled {
    background: #f1f5f9;
    cursor: not-allowed;
}

.grades-subject-hint {
    color: #dc2626;
    font-size: 12px;
}

/* =========================================
   BUTTON
========================================= */

.grades-primary-btn {
    border: none;
    background: #2563eb;
    color: #ffffff;
    padding: 12px 22px;
    border-radius: 9px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: 0.2s;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    margin-top: 22px;
}

.grades-primary-btn:hover {
    background: #1d4ed8;
    transform: translateY(-1px);
}

/* =========================================
   CLASS INFORMATION
========================================= */

.grades-class-info {
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    border-radius: 13px;
    padding: 19px 22px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
}

.grades-class-info h2 {
    color: #1e40af;
    font-size: 19px;
    margin-bottom: 7px;
}

.grades-class-info p {
    color: #475569;
    font-size: 13px;
    line-height: 1.7;
}

.grades-class-info > span {
    background: #2563eb;
    color: white;
    padding: 8px 15px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    white-space: nowrap;
}

/* =========================================
   STUDENT TABLE
========================================= */

.grades-table-container {
    width: 100%;
    overflow-x: auto;
    background: #ffffff;
    border-radius: 15px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 4px 15px rgba(15, 23, 42, 0.05);
}

.grades-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 720px;
}

.grades-table thead {
    background: #eff6ff;
}

.grades-table th {
    padding: 16px 15px;
    text-align: left;
    font-size: 12px;
    color: #1e40af;
    font-weight: 700;
    white-space: nowrap;
    border-bottom: 1px solid #dbeafe;
}

.grades-table td {
    padding: 14px 15px;
    border-bottom: 1px solid #f1f5f9;
    color: #334155;
    font-size: 13px;
}

.grades-table tbody tr:hover {
    background: #f8fafc;
}

.grades-table tbody tr:last-child td {
    border-bottom: none;
}

.grades-table input.obtained-marks {
    width: 125px;
    height: 38px;
    padding: 7px 10px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    outline: none;
    font-size: 13px;
}

.grades-table input.obtained-marks:focus {
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.10);
}

.grade-result {
    font-weight: 700;
    color: #2563eb;
}

/* =========================================
   SAVE BUTTON
========================================= */

.grades-save-area {
    display: flex;
    justify-content: flex-end;
    margin-top: 20px;
}

.grades-save-area .grades-primary-btn {
    margin-top: 0;
}

/* =========================================
   EMPTY STATE
========================================= */

.grades-empty {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 15px;
    padding: 45px 20px;
    text-align: center;
    box-shadow: 0 4px 15px rgba(15, 23, 42, 0.05);
}

.grades-empty i {
    font-size: 38px;
    color: #94a3b8;
    margin-bottom: 15px;
}

.grades-empty h3 {
    color: #334155;
    font-size: 18px;
    margin-bottom: 8px;
}

.grades-empty p {
    color: #64748b;
    font-size: 13px;
}

/* =========================================
   RESPONSIVE
========================================= */

@media (max-width: 1000px) {
    .grades-filter-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 600px) {
    .grades-content {
        padding: 15px;
    }

    .grades-filter-grid {
        grid-template-columns: 1fr;
    }

    .grades-filter-card {
        padding: 17px;
    }

    .grades-class-info {
        align-items: flex-start;
        flex-direction: column;
    }

    .grades-page-heading h1 {
        font-size: 22px;
    }

    .grades-primary-btn {
        width: 100%;
    }

    .grades-save-area {
        justify-content: stretch;
    }
}

    </style>

</head>


<body class="teacher-dashboard-page">
    

<div class="teacher-dashboard">


    <!-- =====================================
         HEADER
    ====================================== -->

    <header class="dashboard-header">

        <div class="dashboard-brand">
            <i class="fa-solid fa-graduation-cap"></i>
            <span>Class Management System</span>
        </div>

        <div class="dashboard-page-title">
            Grades Management
        </div>

        <div class="dashboard-header-right">

            <button class="dashboard-icon-button"
                    id="notificationButton"
                    type="button"
                    aria-label="Notifications">

                <i class="fa-regular fa-bell"></i>
                <span class="notification-dot"></span>

            </button>


            <button class="teacher-profile-button"
                    id="teacherProfileButton"
                    type="button">

                <span class="teacher-avatar">

                    <?php if (!empty($teacher["profile_picture"])): ?>

                        <img
                            src="../<?= htmlspecialchars($teacher["profile_picture"]) ?>"
                            alt="Teacher Profile"
                            class="header-student-picture">

                    <?php else: ?>

                        <i class="fa-solid fa-user"></i>

                    <?php endif; ?>

                </span>


                <span class="teacher-profile-text">

                    <strong>
                        <?= htmlspecialchars($teacherName) ?>
                    </strong>

                    <small>Teacher</small>

                </span>

                <i class="fa-solid fa-chevron-down profile-chevron"></i>

            </button>


            <div class="teacher-profile-dropdown"
                 id="teacherProfileDropdown">

                <a href="teacher_profile.php">
                    <i class="fa-regular fa-user"></i>
                    My Profile
                </a>

                <a href="logout.php">
                    <i class="fa-solid fa-right-from-bracket"></i>
                    Logout
                </a>

            </div>

        </div>

    </header>



    <!-- =====================================
         MAIN LAYOUT
    ====================================== -->

    <div class="dashboard-layout">


        <!-- SIDEBAR -->

        <!--<aside class="dashboard-sidebar">

            <nav class="dashboard-navigation">

                <a href="teacher_dashboard.php"
                   class="dashboard-nav-link">

                    <i class="fa-solid fa-house"></i>
                    <span>Dashboard</span>

                </a>


                <a href="my_classes.php"
                   class="dashboard-nav-link">

                    <i class="fa-solid fa-book-open"></i>
                    <span>My Classes</span>

                </a>


                <a href="students.php"
                   class="dashboard-nav-link">

                    <i class="fa-solid fa-users"></i>
                    <span>Students</span>

                </a>


                <a href="assignments_notes.php"
                   class="dashboard-nav-link">

                    <i class="fa-solid fa-file-lines"></i>
                    <span>Assignments & Notes</span>

                </a>


                <a href="attendance.php"
                   class="dashboard-nav-link">

                    <i class="fa-regular fa-calendar-check"></i>
                    <span>Attendance</span>

                </a>


                <a href="grades.php"
                   class="dashboard-nav-link active">

                    <i class="fa-solid fa-chart-column"></i>
                    <span>Grades</span>

                </a>


                <a href="notice.php"
                   class="dashboard-nav-link">

                    <i class="fa-regular fa-bell"></i>
                    <span>Notice</span>

                </a>


                <a href="teacher_profile.php"
                   class="dashboard-nav-link">

                    <i class="fa-regular fa-user"></i>
                    <span>Profile</span>

                </a>

            </nav>


            <a href="logout.php"
               class="dashboard-nav-link dashboard-logout">

                <i class="fa-solid fa-right-from-bracket"></i>
                <span>Logout</span>

            </a>

        </aside>-->



        <!-- =====================================
             GRADES CONTENT
        ====================================== -->

        <main class="dashboard-main">

            <div class="grades-content">
                        <a href="teacher_dashboard.php" class="grades-back-btn">
    <i class="fa-solid fa-arrow-left"></i>
    Back to Dashboard
</a>

                <!-- PAGE HEADING -->

                <section class="grades-page-heading">

                    <h1>
                        <i class="fa-solid fa-chart-column"></i>
                        Grades Management
                    </h1>

                    <p>
                        Manage student marks and academic performance.
                    </p>

                </section>



                <!-- SUCCESS MESSAGE -->

                <?php if (isset($_GET['saved'])): ?>

                    <div class="grades-message success">

                        <i class="fa-solid fa-circle-check"></i>
                        Grades saved successfully!

                    </div>

                <?php endif; ?>



                <!-- SUBJECT RENAMED MESSAGE -->

                <?php if (isset($_GET['renamed'])): ?>

                    <div class="grades-message success">

                        <i class="fa-solid fa-circle-check"></i>
                        Subject name updated successfully!

                    </div>

                <?php endif; ?>



                <!-- ERROR MESSAGE -->

                <?php if (isset($_GET['error'])): ?>

                    <div class="grades-message error">

                        <i class="fa-solid fa-circle-exclamation"></i>
                        Unable to complete the operation. Please check your entries.

                    </div>

                <?php endif; ?>



                <!-- =================================
                     FILTER FORM
                ================================== -->

                <div class="grades-filter-card">

                    <form method="GET"
                          action="grades.php"
                          id="gradesFilterForm">


                        <div class="grades-filter-grid">


                            <!-- SEMESTER -->

                            <div class="grades-field">

                                <label>
                                    <i class="fa-solid fa-graduation-cap"></i>
                                    Choose Semester
                                </label>

                                <select name="semester" required>

                                    <option value="">
                                        Select Semester
                                    </option>

                                    <?php foreach ($semesters as $sem): ?>

                                        <option
                                            value="<?= htmlspecialchars($sem) ?>"
                                            <?= ($selected_semester === $sem) ? 'selected' : '' ?>>

                                            <?= htmlspecialchars($sem) ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>



                            <!-- STREAM -->

                            <div class="grades-field">

                                <label>
                                    <i class="fa-solid fa-building-columns"></i>
                                    Choose Stream
                                </label>

                                <select name="stream" required>

                                    <option value="">
                                        Select Stream
                                    </option>

                                    <?php foreach ($streams as $stream): ?>

                                        <option
                                            value="<?= htmlspecialchars($stream) ?>"
                                            <?= ($selected_stream === $stream) ? 'selected' : '' ?>>

                                            <?= htmlspecialchars($stream) ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>



                            <!-- SECTION -->

                            <div class="grades-field">

                                <label>
                                    <i class="fa-solid fa-users"></i>
                                    Choose Section
                                </label>

                                <select name="section" required>

                                    <option value="">
                                        Select Section
                                    </option>

                                    <?php foreach ($sections as $section): ?>

                                        <option
                                            value="<?= htmlspecialchars($section) ?>"
                                            <?= ($selected_section === $section) ? 'selected' : '' ?>>

                                            <?= htmlspecialchars($section) ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>



                            <!-- SUBJECT -->

                            <div class="grades-field">

                                <label>
                                    <i class="fa-solid fa-book"></i>
                                    Subject Name
                                </label>

                                <select
                                    name="subject_name"
                                    id="gradeSubject"
                                    required
                                    <?= empty($subjects) ? 'disabled' : '' ?>>

                                    <option value="">
                                        Select Subject
                                    </option>

                                    <?php foreach ($subjects as $subject): ?>

                                        <option
                                            value="<?= htmlspecialchars($subject) ?>"
                                            <?= ($subject_name === $subject) ? 'selected' : '' ?>>

                                            <?= htmlspecialchars($subject) ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>


                                <?php if (
                                    $selected_stream !== "" &&
                                    $selected_semester !== "" &&
                                    empty($subjects)
                                ): ?>

                                    <small class="grades-subject-hint">
                                        No subjects found for this stream and semester.
                                    </small>

                                <?php endif; ?>

                            </div>



                            <!-- EXAM TYPE -->

                            <div class="grades-field">

                                <label>
                                    <i class="fa-solid fa-file-pen"></i>
                                    Exam Type
                                </label>

                                <select name="exam_type" id="examType">

                                    <option
                                        value="Internal"
                                        <?= ($exam_type === "Internal") ? 'selected' : '' ?>>

                                        Internal

                                    </option>

                                    <option
                                        value="External"
                                        <?= ($exam_type === "External") ? 'selected' : '' ?>>

                                        External

                                    </option>

                                </select>

                            </div>



                            <!-- TOTAL MARKS -->

                            <div class="grades-field">

                                <label>
                                    <i class="fa-solid fa-calculator"></i>
                                    Total Marks
                                </label>

                                <input
                                    type="number"
                                    id="totalMarks"
                                    value="<?= $total_marks ?>"
                                    readonly>

                            </div>


                        </div>



                        <button type="submit" class="grades-primary-btn">

                            <i class="fa-solid fa-list-check"></i>
                            Generate Student List

                        </button>


                    </form>

                </div>



                <!-- =================================
                     STUDENT LIST
                ================================== -->

                <?php if ($can_generate): ?>


                    <!-- CLASS INFORMATION -->

                    <div class="grades-class-info">

                        <div>

                            <h2>
                                <i class="fa-solid fa-book-open"></i>
                                <?= htmlspecialchars($subject_name) ?>
                            </h2>

                            <p>

                                Semester:
                                <?= htmlspecialchars($selected_semester) ?>

                                &nbsp; | &nbsp;

                                Stream:
                                <?= htmlspecialchars($selected_stream) ?>

                                &nbsp; | &nbsp;

                                Section:
                                <?= htmlspecialchars($selected_section) ?>

                            </p>

                        </div>


                        <span>
                            <?= htmlspecialchars($exam_type) ?> Exam
                        </span>

                    </div>



                    <!-- STUDENT TABLE -->

                    <?php if ($students && $students->num_rows > 0): ?>


                        <form method="POST" action="save_grades.php">

                            <input
                                type="hidden"
                                name="action"
                                value="save">


                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= htmlspecialchars($_SESSION['grades_csrf']) ?>">


                            <input
                                type="hidden"
                                name="semester"
                                value="<?= htmlspecialchars($selected_semester) ?>">


                            <input
                                type="hidden"
                                name="stream"
                                value="<?= htmlspecialchars($selected_stream) ?>">


                            <input
                                type="hidden"
                                name="section"
                                value="<?= htmlspecialchars($selected_section) ?>">


                            <input
                                type="hidden"
                                name="subject_name"
                                value="<?= htmlspecialchars($subject_name) ?>">


                            <input
                                type="hidden"
                                name="exam_type"
                                value="<?= htmlspecialchars($exam_type) ?>">



                            <div class="grades-table-container">

                                <table class="grades-table">

                                    <thead>

                                        <tr>

                                            <th>Roll No.</th>

                                            <th>Student Name</th>

                                            <th>Section</th>

                                            <th>Total Marks</th>

                                            <th>Obtained Marks</th>

                                            <th>Grade</th>

                                        </tr>

                                    </thead>


                                    <tbody>

                                        <?php while ($student = $students->fetch_assoc()): ?>

                                            <tr>

                                                <td>
                                                    <?= htmlspecialchars($student['roll_no']) ?>
                                                </td>


                                                <td>
                                                    <strong>
                                                        <?= htmlspecialchars($student['student_name']) ?>
                                                    </strong>
                                                </td>


                                                <td>
                                                    <?= htmlspecialchars($selected_section) ?>
                                                </td>


                                                <td>
                                                    <?= $total_marks ?>
                                                </td>


                                                <td>

                                                    <input
                                                        type="number"
                                                        class="obtained-marks"
                                                        name="marks[<?= (int)$student['id'] ?>]"
                                                        value="<?= htmlspecialchars((string)($student['obtained_marks'] ?? '')) ?>"
                                                        min="0"
                                                        max="<?= $total_marks ?>"
                                                        step="0.01"
                                                        placeholder="Enter Marks">

                                                </td>


                                                <td>

                                                    <span class="grade-result">

                                                        <?= htmlspecialchars($student['grade'] ?? '-') ?>

                                                    </span>

                                                </td>

                                            </tr>

                                        <?php endwhile; ?>

                                    </tbody>

                                </table>

                            </div>



                            <!-- SAVE GRADES BUTTON -->

                            <div class="grades-save-area">

                                <button type="submit" class="grades-primary-btn">

                                    <i class="fa-solid fa-floppy-disk"></i>
                                    Save Grades

                                </button>

                            </div>


                        </form>


                    <?php else: ?>


                        <!-- NO STUDENTS -->

                        <div class="grades-empty">

                            <i class="fa-solid fa-user-graduate"></i>

                            <h3>No Students Found</h3>

                            <p>
                                No students were found for the selected Semester,
                                Stream and Section.
                            </p>

                        </div>


                    <?php endif; ?>


                <?php endif; ?>


            </div>

        </main>



        <!-- =====================================
             TEACHER ILLUSTRATION
        ====================================== -->

        <aside class="dashboard-illustration">

            <div class="teacher-illustration-background"></div>

            <img
                src="https://cdn-icons-png.flaticon.com/512/1995/1995574.png"
                alt="Teacher illustration">

        </aside>


    </div>



    <!-- =====================================
         FOOTER
    ====================================== -->

    <footer class="dashboard-footer">

        <span>
            © <?= date("Y") ?> Class Management System
        </span>

        <span class="dashboard-online-status">

            <span class="online-dot"></span>
            Online

        </span>

    </footer>


</div>


<script src="../js/script.js"></script>

<script>

/* =========================================
   EXAM TYPE - TOTAL MARKS
========================================= */

document.addEventListener("DOMContentLoaded", function () {

    const examType = document.getElementById("examType");
    const totalMarks = document.getElementById("totalMarks");

    if (examType && totalMarks) {

        examType.addEventListener("change", function () {

            totalMarks.value =
                (this.value === "External") ? 100 : 50;

        });

    }

});

</script>

</body>
</html>
