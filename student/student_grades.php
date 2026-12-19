
<?php
session_start();
require_once "../db.php";

if (!isset($_SESSION["student_id"])) {
    header("Location: student_login.html");
    exit;
}

$studentId = (int) $_SESSION["student_id"];
require_once __DIR__ . "/academic_db.php";

$stmt = $conn->prepare(
    "SELECT student_name, email, roll_no, semester, section, stream, profile_picture
     FROM students WHERE id = ? LIMIT 1"
);
$stmt->bind_param("i", $studentId);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$student) { session_destroy(); header("Location: student_login.html"); exit; }

$stream = trim((string)($student["stream"] ?? ""));
$semesterNumber = (int)preg_replace('/\\D+/', '', (string)($student["semester"] ?? ""));
$section = trim((string)($student["section"] ?? ""));
$grades = [];
$pendingClasses = [];
$upcomingAssignments = [];
$totalObtained = 0;
$totalFullMarks = 0;
$subjectTotals = [];

if ($stream !== "" && $semesterNumber > 0 && $section !== "") {
    $semExpr = "CAST(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(LOWER(TRIM(semester)),'semester',''),'st',''),'nd',''),'rd',''),'th','') AS UNSIGNED)";
    $stmt = $academicConn->prepare(
        "SELECT id, subject_name AS subject, semester, section,
                obtained_marks AS marks, total_marks, grade AS remarks,
                subject_name AS class_name
         FROM grades
         WHERE student_id=? AND LOWER(TRIM(stream))=LOWER(?)
           AND $semExpr=? AND LOWER(TRIM(section))=LOWER(?)
         ORDER BY subject_name, exam_type"
    );
    $stmt->bind_param("isis", $studentId, $stream, $semesterNumber, $section);
    $stmt->execute();
    $gradeResult = $stmt->get_result();
    while ($row = $gradeResult->fetch_assoc()) {
        $grades[] = $row;
        if ($row["marks"] !== null && (float)$row["total_marks"] > 0) {
            $totalObtained += (float)$row["marks"];
            $totalFullMarks += (float)$row["total_marks"];
            $sub = $row["subject"] ?: "Subject not specified";
            if (!isset($subjectTotals[$sub])) $subjectTotals[$sub] = ["marks"=>0,"total"=>0];
            $subjectTotals[$sub]["marks"] += (float)$row["marks"];
            $subjectTotals[$sub]["total"] += (float)$row["total_marks"];
        }
    }
    $stmt->close();

    $stmt = $academicConn->prepare(
        "SELECT c.class_name, c.subject_name AS subject, c.semester, c.section
         FROM classes c
         WHERE LOWER(TRIM(c.stream))=LOWER(?) AND CAST(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(LOWER(TRIM(c.semester)),'semester',''),'st',''),'nd',''),'rd',''),'th','') AS UNSIGNED)=? 
           AND LOWER(TRIM(c.section))=LOWER(?)
           AND NOT EXISTS (
             SELECT 1 FROM grades g
             WHERE g.student_id=? AND LOWER(TRIM(g.stream))=LOWER(c.stream)
               AND LOWER(TRIM(g.section))=LOWER(c.section)
               AND CAST(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(LOWER(TRIM(g.semester)),'semester',''),'st',''),'nd',''),'rd',''),'th','') AS UNSIGNED)=CAST(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(LOWER(TRIM(c.semester)),'semester',''),'st',''),'nd',''),'rd',''),'th','') AS UNSIGNED)
               AND LOWER(TRIM(g.subject_name))=LOWER(TRIM(c.subject_name))
           )
         ORDER BY c.subject_name"
    );
    $stmt->bind_param("isis", $stream, $semesterNumber, $section, $studentId);
    $stmt->execute();
    $pendingClasses = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $stmt = $academicConn->prepare(
        "SELECT a.title, a.due_date AS deadline, c.subject_name AS subject, c.class_name
         FROM assignments a
         INNER JOIN classes c ON c.id=a.class_id
         WHERE LOWER(TRIM(c.stream))=LOWER(?) AND CAST(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(LOWER(TRIM(c.semester)),'semester',''),'st',''),'nd',''),'rd',''),'th','') AS UNSIGNED)=?
           AND LOWER(TRIM(c.section))=LOWER(?)
           AND a.status='Active' AND a.due_date IS NOT NULL AND a.due_date>=CURDATE()
         ORDER BY a.due_date ASC LIMIT 10"
    );
    $stmt->bind_param("sis", $stream, $semesterNumber, $section);
    $stmt->execute();
    $upcomingAssignments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

$overallPercentage = $totalFullMarks > 0 ? round(($totalObtained / $totalFullMarks) * 100, 2) : null;
$totalResults = count($grades);

$pageTitle = "My Grades";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Grades | Student Panel</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body class="student-portal teacher-dashboard-page">
<div class="teacher-dashboard">

    <?php include "student_header.php"; ?>

    <div class="dashboard-layout">
        <aside class="dashboard-sidebar">
            <nav class="dashboard-navigation">
                <a href="student_dashboard.php">
                    <i class="fa-solid fa-house"></i><span>Dashboard</span>
                </a>
                <a href="my_classes.php">
                    <i class="fa-solid fa-book-open"></i><span>My Classes</span>
                </a>
                <a href="student_attendance.php">
                    <i class="fa-solid fa-calendar-check"></i><span>Attendance</span>
                </a>
                <a href="assignments.php">
                    <i class="fa-solid fa-file-lines"></i><span>Assignments</span>
                </a>
                <a href="student_grades.php" class="active">
                    <i class="fa-solid fa-chart-column"></i><span>My Grades</span>
                </a>
                <a href="student_notices.php">
                    <i class="fa-solid fa-bullhorn"></i><span>Notices</span>
                </a>
                <a href="student_profile.php">
                    <i class="fa-solid fa-user"></i><span>My Profile</span>
                </a>
            </nav>
            <a href="logout.php" class="dashboard-logout">
                <i class="fa-solid fa-right-from-bracket"></i><span>Logout</span>
            </a>
        </aside>

        <main class="dashboard-main grade-page">

            <section class="grade-welcome">
                <div>
                    <span class="grade-eyebrow">STUDENT ACADEMIC RECORD</span>
                    <h1>My Grades</h1>
                    <p>View your recorded marks, subject performance and academic progress.</p>
                </div>
                <div class="grade-welcome-icon">
                    <i class="fa-solid fa-graduation-cap"></i>
                </div>
            </section>

            <section class="grade-summary-grid">
                <article class="grade-summary-card">
                    <span class="grade-summary-icon purple"><i class="fa-solid fa-file-circle-check"></i></span>
                    <div>
                        <p>Published Grade Records</p>
                        <h2><?= $totalResults ?></h2>
                    </div>
                </article>
                <article class="grade-summary-card">
                    <span class="grade-summary-icon blue"><i class="fa-solid fa-percent"></i></span>
                    <div>
                        <p>Overall Percentage</p>
                        <h2><?= $overallPercentage !== null ? number_format($overallPercentage, 2) . "%" : "N/A" ?></h2>
                    </div>
                </article>
                <article class="grade-summary-card">
                    <span class="grade-summary-icon orange"><i class="fa-solid fa-hourglass-half"></i></span>
                    <div>
                        <p>Results Pending</p>
                        <h2><?= count($pendingClasses) ?></h2>
                    </div>
                </article>
                <article class="grade-summary-card">
                    <span class="grade-summary-icon green"><i class="fa-solid fa-book"></i></span>
                    <div>
                        <p>Subjects With Marks</p>
                        <h2><?= count($subjectTotals) ?></h2>
                    </div>
                </article>
            </section>

            <section class="grade-panel" id="my-grades">
                <div class="grade-panel-heading">
                    <div>
                        <h2><i class="fa-solid fa-table-list"></i> My Grade Records</h2>
                        <p>Marks saved in your student record.</p>
                    </div>
                    <div class="grade-report-actions">
    <button type="button" class="grade-button" id="gradePreviewButton">
        <i class="fa-regular fa-eye"></i> Show Report Card
    </button>
    <button type="button" class="grade-button grade-button-primary" id="gradePrintButton">
        <i class="fa-solid fa-print"></i> Print
    </button>
</div>
                </div>

                <div class="grade-toolbar">
                    <div class="grade-search">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="search" id="gradeSearch" placeholder="Search subject or class...">
                    </div>
                    <select id="gradeSort" aria-label="Sort grade records">
                        <option value="default">Default order</option>
                        <option value="high">Highest percentage</option>
                        <option value="low">Lowest percentage</option>
                        <option value="subject">Subject A-Z</option>
                    </select>
                </div>

                <div class="grade-table-wrap">
                    <table class="grade-table" id="gradeTable">
                        <thead>
                        <tr>
                            <th>Subject</th>
                            <th>Class</th>
                            <th>Semester</th>
                            <th>Marks</th>
                            <th>Percentage</th>
                            <th>Remarks</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if ($grades): ?>
                            <?php foreach ($grades as $grade): ?>
                                <?php
                                $validMarks = $grade["marks"] !== null
                                    && $grade["total_marks"] !== null
                                    && (float)$grade["total_marks"] > 0;
                                $percentage = $validMarks
                                    ? ((float)$grade["marks"] / (float)$grade["total_marks"]) * 100
                                    : null;
                                ?>
                                <tr data-subject="<?= htmlspecialchars(strtolower($grade["subject"] ?? "")) ?>"
                                    data-class="<?= htmlspecialchars(strtolower($grade["class_name"] ?? "")) ?>"
                                    data-percentage="<?= $percentage !== null ? $percentage : -1 ?>">
                                    <td><strong><?= htmlspecialchars($grade["subject"] ?: "Not specified") ?></strong></td>
                                    <td><?= htmlspecialchars($grade["class_name"] ?: "—") ?></td>
                                    <td><?= htmlspecialchars($grade["semester"] ?: "—") ?></td>
                                    <td><?= $validMarks
                                        ? number_format((float)$grade["marks"], 2) . " / " . number_format((float)$grade["total_marks"], 2)
                                        : "Not recorded" ?></td>
                                    <td>
                                        <?php if ($percentage !== null): ?>
                                            <span class="grade-percentage"><?= number_format($percentage, 2) ?>%</span>
                                        <?php else: ?>
                                            <span class="grade-muted">Unavailable</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($grade["remarks"] ?: "No remarks recorded") ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="6" class="grade-empty">No grade records have been added yet.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <p class="grade-table-note">Only marks currently saved in the database are displayed. Assessment names and result dates are not stored in the current grade table.</p>
            </section>

            <section class="grade-two-column">
                <article class="grade-panel">
                    <div class="grade-panel-heading">
                        <div>
                            <h2><i class="fa-solid fa-chart-pie"></i> Subject Performance</h2>
                            <p>Calculated from available marks.</p>
                        </div>
                    </div>
                    <?php if ($subjectTotals): ?>
                        <div class="grade-subject-list">
                            <?php foreach ($subjectTotals as $subject => $values): ?>
                                <?php $subjectPercent = $values["total"] > 0 ? ($values["marks"] / $values["total"]) * 100 : 0; ?>
                                <div class="grade-subject-item">
                                    <div class="grade-subject-label">
                                        <strong><?= htmlspecialchars($subject) ?></strong>
                                        <span><?= number_format($subjectPercent, 2) ?>%</span>
                                    </div>
                                    <div class="grade-progress-track">
                                        <div class="grade-progress-fill" style="width: <?= min(100, max(0, $subjectPercent)) ?>%"></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="grade-empty">Subject performance will appear when marks are available.</p>
                    <?php endif; ?>
                </article>

                <article class="grade-panel">
                    <div class="grade-panel-heading">
                        <div>
                            <h2><i class="fa-solid fa-calculator"></i> Required Marks Calculator</h2>
                            <p>Calculate the marks needed for a target percentage.</p>
                        </div>
                    </div>
                    <div class="grade-calculator">
                        <label for="gradeTarget">Target percentage</label>
                        <input type="number" id="gradeTarget" min="0" max="100" step="0.01" value="80">
                        <label for="gradeFullMarks">Total full marks</label>
                        <input type="number" id="gradeFullMarks" min="1" step="0.01" value="100">
                        <button type="button" class="grade-button grade-button-primary" id="gradeCalculateButton">Calculate</button>
                        <p class="grade-calculator-result" id="gradeCalculatorResult" aria-live="polite">Enter values and calculate your target marks.</p>
                    </div>
                </article>
            </section>

            <section class="grade-panel">
                <div class="grade-panel-heading">
                    <div>
                        <h2><i class="fa-solid fa-cube"></i> Semester Performance Graph</h2>
                        <p>3D-style view of recorded semester results.</p>
                    </div>
                </div>
                <?php if ($overallPercentage !== null): ?>
                    <div class="grade-graph-area">
                        <div class="grade-graph-bar">
                            <div class="grade-graph-value"><?= number_format($overallPercentage, 2) ?>%</div>
                            <div class="grade-graph-column" style="--bar-height: <?= min(100, max(0, $overallPercentage)) ?>%"></div>
                            <strong><?= htmlspecialchars($student["semester"] ?: "Recorded semester") ?></strong>
                            <small>Current student semester</small>
                        </div>
                    </div>
                    <p class="grade-table-note">Only one semester has recorded marks at present. Semester-to-semester growth and improvement cannot be calculated until more semester results are entered.</p>
                <?php else: ?>
                    <p class="grade-empty">The graph will appear after grade records are added.</p>
                <?php endif; ?>
            </section>

            <section class="grade-two-column">
                <article class="grade-panel">
                    <div class="grade-panel-heading">
                        <div>
                            <h2><i class="fa-solid fa-clock"></i> Pending Results</h2>
                            <p>Enrolled classes without a grade record.</p>
                        </div>
                    </div>
                    <?php if ($pendingClasses): ?>
                        <ul class="grade-simple-list">
                            <?php foreach ($pendingClasses as $pending): ?>
                                <li>
                                    <div>
                                        <strong><?= htmlspecialchars($pending["subject"] ?: "Subject not specified") ?></strong>
                                        <small><?= htmlspecialchars($pending["class_name"]) ?></small>
                                    </div>
                                    <span class="grade-status-pending">Pending</span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p class="grade-empty">No enrolled class is currently missing a grade record.</p>
                    <?php endif; ?>
                </article>

                <article class="grade-panel">
                    <div class="grade-panel-heading">
                        <div>
                            <h2><i class="fa-solid fa-calendar-days"></i> Upcoming Assessments</h2>
                            <p>Based on assignment deadlines.</p>
                        </div>
                    </div>
                    <?php if ($upcomingAssignments): ?>
                        <ul class="grade-simple-list">
                            <?php foreach ($upcomingAssignments as $assignment): ?>
                                <li>
                                    <div>
                                        <strong><?= htmlspecialchars($assignment["title"]) ?></strong>
                                        <small><?= htmlspecialchars($assignment["subject"] ?: $assignment["class_name"]) ?></small>
                                    </div>
                                    <span class="grade-date"><?= date("d M Y", strtotime($assignment["deadline"])) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p class="grade-empty">No upcoming assignment deadlines found.</p>
                    <?php endif; ?>
                </article>
            </section>

            <section class="grade-panel grade-information">
                <div class="grade-panel-heading">
                    <div>
                        <h2><i class="fa-solid fa-circle-info"></i> Result Information</h2>
                        <p>Other academic details and services.</p>
                    </div>
                </div>
                <div class="grade-info-grid">
                    <div><strong>Pass / Fail status</strong><span>Not available — pass marks are not defined in the current database.</span></div>
                    <div><strong>Grading scale</strong><span>Not configured in the current system.</span></div>
                    <div><strong>Assessment and result dates</strong><span>Not stored in the current grades table.</span></div>
                    <div><strong>Teacher feedback</strong><span> <?= $totalResults ? "Remarks shown in the grade table when recorded." : "No feedback recorded yet." ?></span></div>
                    <div><strong>Result verification</strong><span>Verification request service is not connected yet.</span></div>
                    <div><strong>Grade prediction and targets</strong><span>Predictions require more assessment records.</span></div>
                </div>
            </section>

        
            <!-- REPORT CARD PREVIEW -->
            <div class="grade-report-overlay" id="gradeReportOverlay">
                <div class="grade-report-modal">

                    <div class="grade-report-toolbar">
                        <div>
                            <strong>Report Card Preview</strong>
                            <small>Student Academic Record</small>
                        </div>
                        <button type="button" id="gradeReportClose" class="grade-report-close" aria-label="Close">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>

                    <div class="grade-report-paper" id="gradeReportPaper">

                        <div class="report-school-heading">
                            <div class="report-school-logo">
                                <i class="fa-solid fa-graduation-cap"></i>
                            </div>
                            <div>
                                <h1>CLASS MANAGEMENT SYSTEM</h1>
                                <p>STUDENT ACADEMIC RECORD</p>
                            </div>
                        </div>

                        <div class="report-title">
                            <span>ACADEMIC DOCUMENT</span>
                            <h2>STUDENT REPORT CARD</h2>
                        </div>

                        <div class="report-student-info">
                            <div>
                                <strong>Student Name:</strong>
                                <?= htmlspecialchars($student["student_name"] ?? "") ?>
                            </div>
                            <div>
                                <strong>Roll Number:</strong>
                                <?= htmlspecialchars($student["roll_no"] ?? "N/A") ?>
                            </div>
                            <div>
                                <strong>Email:</strong>
                                <?= htmlspecialchars($student["email"] ?? "N/A") ?>
                            </div>
                            <div>
                                <strong>Semester:</strong>
                                <?= htmlspecialchars($student["semester"] ?? "N/A") ?>
                            </div>
                            <div>
                                <strong>Section:</strong>
                                <?= htmlspecialchars($student["section"] ?? "N/A") ?>
                            </div>
                        </div>

                        <div class="report-table-wrapper">
                            <table class="report-marks-table" id="reportMarksTable">
                                <thead>
                                    <tr>
                                        <th>No.</th>
                                        <th>Subject</th>
                                        <th>Class</th>
                                        <th>Obtained</th>
                                        <th>Full Marks</th>
                                        <th>Remarks</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($grades)): ?>
                                        <?php foreach ($grades as $index => $grade): ?>
                                            <tr>
                                                <td><?= $index + 1 ?></td>
                                                <td contenteditable="true"><?= htmlspecialchars($grade["subject"] ?: "Not specified") ?></td>
                                                <td contenteditable="true"><?= htmlspecialchars($grade["class_name"] ?? "N/A") ?></td>
                                                <td contenteditable="true"><?= $grade["marks"] !== null ? htmlspecialchars((string)$grade["marks"]) : "N/A" ?></td>
                                                <td contenteditable="true"><?= $grade["total_marks"] !== null ? htmlspecialchars((string)$grade["total_marks"]) : "N/A" ?></td>
                                                <td contenteditable="true"><?= htmlspecialchars($grade["remarks"] ?? "") ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6">No grade records available.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="report-add-row no-print">
                            <button type="button" id="reportAddSubject">
                                <i class="fa-solid fa-plus"></i> Add Subject
                            </button>
                        </div>

                        <div class="report-total">
                            <div>
                                <span>Total Obtained</span>
                                <strong><?= number_format($totalObtained, 2) ?></strong>
                            </div>
                            <div>
                                <span>Total Full Marks</span>
                                <strong><?= number_format($totalFullMarks, 2) ?></strong>
                            </div>
                            <div>
                                <span>Overall Percentage</span>
                                <strong><?= $overallPercentage !== null ? number_format($overallPercentage, 2) . "%" : "N/A" ?></strong>
                            </div>
                        </div>

                        <div class="report-bottom-grid">
                            <div class="report-grade-scale">
                                <h3>Result Information</h3>
                                <p>Published Grade Records: <?= $totalResults ?></p>
                                <p>Pending Results: <?= count($pendingClasses) ?></p>
                            </div>
                            <div class="report-comment">
                                <h3>Teacher Remarks</h3>
                                <div class="report-editable-comment" contenteditable="true">
                                    Please refer to the remarks recorded for each subject.
                                </div>
                            </div>
                        </div>

                        <div class="report-signatures">
                            <div>
                                <span>________________________</span>
                                <strong>Class Teacher</strong>
                            </div>
                            <div>
                                <span>________________________</span>
                                <strong>Authorized Signature</strong>
                            </div>
                        </div>

                        <div class="report-footer">
                            Generated from the Class Management System
                        </div>

                    </div>

                    <div class="grade-report-bottom-actions no-print">
                        <button type="button" class="grade-button" id="gradeReportCloseBottom">
                            Close Preview
                        </button>
                        <button type="button" class="grade-button grade-button-primary" id="gradeReportPrintNow">
                            <i class="fa-solid fa-print"></i> Print Report Card
                        </button>
                    </div>

                </div>
            </div>
            <!-- END REPORT CARD PREVIEW -->

        </main>
    </div>
</div>
<script src="../js/script.js"></script>
</body>
</html>
