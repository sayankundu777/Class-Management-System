<?php
session_start();
require_once "../teacher_db.php";
function semester_num($value) { return preg_replace('/\D+/', '', (string)$value); }
function sql_sem($column) { return "CAST(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(LOWER(TRIM(COALESCE($column,''))),'semester',''),'st',''),'nd',''),'rd',''),'th','') AS UNSIGNED)"; }

if (!isset($_SESSION['teacher_id'])) { header("Location: teacher_login.html"); exit(); }
$sourceTeacherId = (int)$_SESSION['teacher_id'];
$studentConn = new mysqli("localhost", "root", "", "class_management");
$classConn = new mysqli("localhost", "root", "", "teacher_classs_management");
if ($studentConn->connect_error || $classConn->connect_error) { die("Database connection failed. Please check WAMP databases."); }
$studentConn->set_charset("utf8mb4"); $classConn->set_charset("utf8mb4");
// Ensure Stream exists in the central Admin-managed student table; additive only.
$col = $studentConn->query("SHOW COLUMNS FROM students LIKE 'stream'");
if ($col && $col->num_rows === 0) { $studentConn->query("ALTER TABLE students ADD COLUMN stream VARCHAR(50) NULL AFTER password"); }
// Resolve the same teacher in the central class database using the employee ID.
$employeeId = '';
$sourceStmt = $conn->prepare("SELECT employee_id FROM teachers WHERE id=? LIMIT 1");
if ($sourceStmt) { $sourceStmt->bind_param("i", $sourceTeacherId); $sourceStmt->execute(); $sourceRow=$sourceStmt->get_result()->fetch_assoc(); $employeeId=trim((string)($sourceRow['employee_id'] ?? '')); $sourceStmt->close(); }
$centralTeacherId = $sourceTeacherId;
if ($employeeId !== '') {
    $mapStmt=$classConn->prepare("SELECT id FROM teachers WHERE employee_id=? LIMIT 1");
    if ($mapStmt) { $mapStmt->bind_param("s",$employeeId); $mapStmt->execute(); $mapRow=$mapStmt->get_result()->fetch_assoc(); if ($mapRow) $centralTeacherId=(int)$mapRow['id']; $mapStmt->close(); }
}
$allowedGroups=[];
$groupStmt=$classConn->prepare("SELECT DISTINCT TRIM(stream) AS stream, TRIM(semester) AS semester, TRIM(section) AS section FROM classes WHERE teacher_id=? AND TRIM(COALESCE(semester,''))<>'' AND TRIM(COALESCE(section,''))<>''");
if ($groupStmt) { $groupStmt->bind_param("i",$centralTeacherId); $groupStmt->execute(); $res=$groupStmt->get_result(); while($r=$res->fetch_assoc()) $allowedGroups[]=$r; $groupStmt->close(); }
$students=[];
if ($allowedGroups) {
    $conditions=[]; $types=''; $params=[];
    foreach($allowedGroups as $g) {
        $sem=trim((string)$g['semester']); $sec=trim((string)$g['section']); $str=trim((string)$g['stream']);
        $semNo = semester_num($sem);
        if ($semNo === '') continue;
        $semExpr = sql_sem('semester');
        if ($str!=='') { $conditions[]="(LOWER(TRIM(COALESCE(stream,'')))=LOWER(?) AND $semExpr=? AND LOWER(TRIM(COALESCE(section,'')))=LOWER(?))"; $types.='sis'; array_push($params,$str,(int)$semNo,$sec); }
        else { $conditions[]="($semExpr=? AND LOWER(TRIM(COALESCE(section,'')))=LOWER(?))"; $types.='is'; array_push($params,(int)$semNo,$sec); }
    }
    if ($conditions) {
        $sql="SELECT id,student_name,roll_no,email,semester,stream,section,created_at FROM students WHERE (".implode(' OR ',$conditions).") ORDER BY student_name ASC";
        $st=$studentConn->prepare($sql); if($st){ $st->bind_param($types,...$params); $st->execute(); $rs=$st->get_result(); while($r=$rs->fetch_assoc()) $students[]=$r; $st->close(); }
    }
}
$total_students=count($students);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Students | Teacher Dashboard</title>

    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>

<body class="teacher-dashboard-page students-page">

<div class="teacher-dashboard">

    <!-- Header -->
    <header class="dashboard-header">

        <div class="dashboard-brand">
            <i class="fa-solid fa-graduation-cap"></i>
            <span>Class Management System</span>
        </div>

        <div class="students-header-title">
            <h1>Students</h1>
            <p>Manage student information</p>
        </div>

        <div class="dashboard-header-right">
            <a href="teacher_dashboard.php" class="students-back-btn">
                <i class="fa-solid fa-arrow-left"></i>
                Back to Dashboard
            </a>
        </div>

    </header>

    <!-- Main Content -->
    <main class="students-main">

        <!-- Page Heading -->
        <div class="students-page-heading">

            <div>
                <h2>Student Management</h2>
                <p>View students assigned to your classes. Student accounts are managed by Admin.</p>
            </div>

            <span class="students-readonly-note"><i class="fa-solid fa-lock"></i> Students are managed by Admin</span>

        </div>

        <!-- Summary -->
        <div class="students-summary">

            <div class="students-summary-card">

                <div class="students-summary-icon">
                    <i class="fa-solid fa-users"></i>
                </div>

                <div>
                    <p>Total Students</p>
                    <h2><?php echo $total_students; ?></h2>
                </div>

            </div>

        </div>

        <!-- Filters -->
        <section class="students-filter-section">

            <div class="students-section-heading">
                <h3>
                    <i class="fa-solid fa-filter"></i>
                    Search & Filter Students
                </h3>
            </div>

            <div class="students-filters">

                <div class="students-search-box">
                    <i class="fa-solid fa-magnifying-glass"></i>

                    <input
                        type="text"
                        id="studentSearch"
                        placeholder="Search by name, roll number or email..."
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

                <select id="streamFilter">
                    <option value="">All Streams</option>
                    <option value="BCA">BCA</option>
                    <option value="BBA">BBA</option>
                    <option value="B.Tech">B.Tech</option>
                </select>

                <select id="sectionFilter">
                    <option value="">All Sections</option>
                    <option value="K1">K1</option>
                    <option value="K2">K2</option>
                    <option value="K3">K3</option>
                </select>

            </div>

        </section>

        <!-- Student Table -->
        <section class="students-table-section">

            <div class="students-section-heading">
                <h3>
                    <i class="fa-solid fa-table-list"></i>
                    Student Records
                </h3>

                <span class="students-record-count">
                    <?php echo $total_students; ?> Students
                </span>
            </div>

            <div class="students-table-wrapper">

                <table class="students-table">

                    <thead>
                        <tr>
                            <th>Sl. No.</th>
                            <th>Student Name</th>
                            <th>Roll Number</th>
                            <th>Email</th>
                            <th>Semester</th>
                            <th>Stream</th>
                            <th>Section</th>
                                                    </tr>
                    </thead>

                    <tbody id="studentsTable">

                        <?php if ($total_students > 0): ?>

                            <?php $count = 1; ?>

                            <?php foreach ($students as $student): ?>

                                <tr
                                    data-semester="<?php echo htmlspecialchars($student['semester']); ?>"
                                    data-stream="<?php echo htmlspecialchars($student['stream']); ?>"
                                    data-section="<?php echo htmlspecialchars($student['section']); ?>"
                                >

                                    <td><?php echo $count++; ?></td>

                                    <td class="students-name-cell">
                                        <?php echo htmlspecialchars($student['student_name']); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($student['roll_no']); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($student['email'] ?? ''); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($student['semester']); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($student['stream']); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($student['section']); ?>
                                    </td>


                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="7" class="students-empty">
                                    <i class="fa-solid fa-user-group"></i>
                                    <p>No Admin-added students found in your assigned class sections.</p>
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

                <div id="noStudentsMessage" class="students-no-results" hidden>
                    No matching students found.
                </div>

            </div>

        </section>

    </main>

    <footer class="dashboard-footer">
        <p>© <?php echo date("Y"); ?> Class Management System</p>
    </footer>

</div>

<script src="../js/script.js"></script>


</body>
</html>