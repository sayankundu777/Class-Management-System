<?php
session_start();
require_once "../db.php";

// Student login check
if (!isset($_SESSION["student_id"])) {
    header("Location: student_login.html");
    exit();
}

$studentId = (int) $_SESSION["student_id"];
require_once __DIR__ . "/academic_db.php";

$stmt = $conn->prepare(
    "SELECT student_name, email, roll_no, semester, section, stream
     FROM students WHERE id = ? LIMIT 1"
);
$stmt->bind_param("i", $studentId);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$student) { session_destroy(); header("Location: student_login.html"); exit(); }

$stream = trim((string)($student["stream"] ?? ""));
$semesterNumber = (int)preg_replace('/\\D+/', '', (string)($student["semester"] ?? ""));
$section = trim((string)($student["section"] ?? ""));
$semesterExpr = "CAST(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(LOWER(TRIM(semester)),'semester',''),'st',''),'nd',''),'rd',''),'th','') AS UNSIGNED)";
$filterAttendance = $stream !== "" && $semesterNumber > 0 && $section !== "";

$total = $present = $absent = 0;
$subjects = [];
$history = [];
if ($filterAttendance) {
    $stmt = $academicConn->prepare(
        "SELECT COUNT(*) total_classes,
                SUM(CASE WHEN LOWER(status)='present' THEN 1 ELSE 0 END) present_count,
                SUM(CASE WHEN LOWER(status)='absent' THEN 1 ELSE 0 END) absent_count
         FROM attendance
         WHERE student_id=? AND LOWER(TRIM(stream))=LOWER(?)
           AND $semesterExpr=? AND LOWER(TRIM(section))=LOWER(?)"
    );
    $stmt->bind_param("isis", $studentId, $stream, $semesterNumber, $section);
    $stmt->execute();
    $overall = $stmt->get_result()->fetch_assoc() ?: [];
    $stmt->close();
    $total = (int)($overall["total_classes"] ?? 0);
    $present = (int)($overall["present_count"] ?? 0);
    $absent = (int)($overall["absent_count"] ?? 0);

    $stmt = $academicConn->prepare(
        "SELECT COALESCE(sb.subject_name, 'General Attendance') subject,
                COALESCE(sb.subject_name, 'Academic Class') class_name,
                COUNT(a.id) total_classes,
                SUM(CASE WHEN LOWER(a.status)='present' THEN 1 ELSE 0 END) present_count,
                SUM(CASE WHEN LOWER(a.status)='absent' THEN 1 ELSE 0 END) absent_count
         FROM attendance a
         LEFT JOIN subjects sb ON sb.id=a.subject_id
         WHERE a.student_id=? AND LOWER(TRIM(a.stream))=LOWER(?)
           AND CAST(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(LOWER(TRIM(a.semester)),'semester',''),'st',''),'nd',''),'rd',''),'th','') AS UNSIGNED)=?
           AND LOWER(TRIM(a.section))=LOWER(?)
         GROUP BY a.subject_id, sb.subject_name
         ORDER BY subject"
    );
    $stmt->bind_param("isis", $studentId, $stream, $semesterNumber, $section);
    $stmt->execute();
    $subjects = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $stmt = $academicConn->prepare(
        "SELECT a.attendance_date, a.status,
                COALESCE(sb.subject_name, 'General Attendance') subject,
                COALESCE(sb.subject_name, 'Academic Class') class_name
         FROM attendance a
         LEFT JOIN subjects sb ON sb.id=a.subject_id
         WHERE a.student_id=? AND LOWER(TRIM(a.stream))=LOWER(?)
           AND CAST(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(LOWER(TRIM(a.semester)),'semester',''),'st',''),'nd',''),'rd',''),'th','') AS UNSIGNED)=?
           AND LOWER(TRIM(a.section))=LOWER(?)
         ORDER BY a.attendance_date DESC, a.id DESC"
    );
    $stmt->bind_param("isis", $studentId, $stream, $semesterNumber, $section);
    $stmt->execute();
    $history = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}
$percentage = $total > 0 ? ($present / $total) * 100 : 0;
$chartLabels = [];
$chartPercentages = [];
foreach ($subjects as $subject) {
    $subjectTotal = (int)$subject["total_classes"];
    $chartLabels[] = (string)$subject["subject"];
    $chartPercentages[] = $subjectTotal > 0 ? round(((int)$subject["present_count"] / $subjectTotal) * 100, 2) : 0;
}
$requiredPercentage = 75;
$classesNeeded = 0;
if ($total === 0) { $risk = "No Records"; $riskClass = "risk-no-records"; }
elseif ($percentage >= $requiredPercentage) { $risk = "Safe"; $riskClass = "risk-safe"; }
elseif ($percentage >= 60) {
    $risk = "At Risk"; $riskClass = "risk-warning";
    $classesNeeded = (int)ceil((($requiredPercentage * $total) - (100 * $present)) / (100 - $requiredPercentage));
} else {
    $risk = "Critical"; $riskClass = "risk-critical";
    $classesNeeded = (int)ceil((($requiredPercentage * $total) - (100 * $present)) / (100 - $requiredPercentage));
}
$classesNeeded = max(0, $classesNeeded);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Attendance | Class Management System</title>

    <link rel="stylesheet" href="../css/style.css?v=5">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        .attendance-chart-wrap {
            position: relative;
            width: 100%;
            height: 330px;
            padding: 12px 8px 4px;
        }

        @media (max-width: 600px) {
            .attendance-chart-wrap {
                height: 270px;
                padding: 8px 0;
            }
        }

        .attendance-chart-empty {
            min-height: 170px;
            display: grid;
            place-items: center;
            text-align: center;
            color: #888;
            padding: 25px;
        }
    </style>
</head>

<body class="student-portal teacher-dashboard-page attendance-page">

    <div class="teacher-dashboard">

        <?php
        $pageTitle = "My Attendance";
        include "student_header.php";
        ?>

        <div class="dashboard-layout">

            <aside class="dashboard-sidebar">
                <nav class="dashboard-navigation">
                    <a href="student_dashboard.php" class="dashboard-nav-link">
                        <i class="fa-solid fa-house"></i>
                        <span>Dashboard</span>
                    </a>

                    <a href="my_classes.php" class="dashboard-nav-link">
                        <i class="fa-solid fa-book-open"></i>
                        <span>My Classes</span>
                    </a>

                    <a href="student_attendance.php" class="dashboard-nav-link active">
                        <i class="fa-regular fa-calendar-check"></i>
                        <span>Attendance</span>
                    </a>

                    <a href="assignments.php" class="dashboard-nav-link">
                        <i class="fa-solid fa-file-lines"></i>
                        <span>Assignments</span>
                    </a>

                    <a href="student_grades.php" class="dashboard-nav-link">
                        <i class="fa-solid fa-chart-column"></i>
                        <span>Grades</span>
                    </a>

                    <a href="student_notices.php" class="dashboard-nav-link">
                        <i class="fa-regular fa-bell"></i>
                        <span>Notice</span>
                    </a>

                    <a href="student_profile.php" class="dashboard-nav-link">
                        <i class="fa-regular fa-user"></i>
                        <span>Profile</span>
                    </a>
                </nav>

                <a href="logout.php" class="dashboard-nav-link dashboard-logout">
                    <i class="fa-solid fa-right-from-bracket"></i>
                    <span>Logout</span>
                </a>
            </aside>

            <main class="dashboard-main attendance-main">

                <section class="attendance-heading">
                    <div>
                        <h1>My Attendance</h1>
                        <p>Track your attendance and subject-wise progress.</p>
                        <small>
                            Roll: <?= htmlspecialchars($student["roll_no"]) ?>
                            &nbsp; | &nbsp;
                            Semester: <?= htmlspecialchars($student["semester"]) ?>
                            &nbsp; | &nbsp;
                            Section: <?= htmlspecialchars($student["section"]) ?>
                        </small>
                    </div>
                </section>

                <section class="attendance-summary">

                    <div class="attendance-stat-card">
                        <div class="attendance-stat-icon blue">
                            <i class="fa-solid fa-calendar-days"></i>
                        </div>
                        <div>
                            <span>Total Classes</span>
                            <h2><?= $total ?></h2>
                        </div>
                    </div>

                    <div class="attendance-stat-card">
                        <div class="attendance-stat-icon green">
                            <i class="fa-solid fa-circle-check"></i>
                        </div>
                        <div>
                            <span>Present</span>
                            <h2><?= $present ?></h2>
                        </div>
                    </div>

                    <div class="attendance-stat-card">
                        <div class="attendance-stat-icon red">
                            <i class="fa-solid fa-circle-xmark"></i>
                        </div>
                        <div>
                            <span>Absent</span>
                            <h2><?= $absent ?></h2>
                        </div>
                    </div>

                    <div class="attendance-stat-card">
                        <div class="attendance-stat-icon purple">
                            <i class="fa-solid fa-chart-pie"></i>
                        </div>
                        <div>
                            <span>Overall Attendance</span>
                            <h2><?= number_format($percentage, 2) ?>%</h2>
                        </div>
                    </div>

                </section>

                <section class="attendance-panel risk-panel">
                    <div class="attendance-panel-heading">
                        <div>
                            <h2><i class="fa-solid fa-shield-halved"></i> Attendance Risk Monitor</h2>
                            <p>Required attendance target: <?= $requiredPercentage ?>%</p>
                        </div>
                        <span class="risk-badge <?= $riskClass ?>">
                            <?= htmlspecialchars($risk) ?>
                        </span>
                    </div>

                    <?php if ($total === 0): ?>
                        <p>No attendance records available yet.</p>
                    <?php elseif ($risk === "Safe"): ?>
                        <p>Your attendance is meeting the required target. Keep it up!</p>
                    <?php else: ?>
                        <p>
                            You need to attend the next
                            <strong><?= $classesNeeded ?></strong>
                            consecutive classes to reach the <?= $requiredPercentage ?>% target,
                            assuming you are present in all of them.
                        </p>
                    <?php endif; ?>
                </section>

                <!-- Subject-wise attendance bar chart -->
                <section class="attendance-panel">
                    <div class="attendance-panel-heading">
                        <div>
                            <h2><i class="fa-solid fa-chart-column"></i> Subject-wise Attendance Graph</h2>
                            <p>Present attendance percentage for each enrolled subject.</p>
                        </div>
                    </div>

                    <?php if (empty($subjects)): ?>
                        <div class="attendance-chart-empty">
                            No enrolled subjects available to display in the graph.
                        </div>
                    <?php else: ?>
                        <div class="attendance-chart-wrap">
                            <canvas id="subjectAttendanceChart" role="img"
                                aria-label="Bar chart showing attendance percentage for each subject"></canvas>
                        </div>
                    <?php endif; ?>
                </section>

                <section class="attendance-panel">
                    <div class="attendance-panel-heading">
                        <div>
                            <h2>Subject-wise Attendance</h2>
                            <p>Your attendance record for each enrolled subject.</p>
                        </div>
                    </div>

                    <div class="attendance-table-wrapper">
                        <table class="attendance-table">
                            <thead>
                                <tr>
                                    <th>Subject</th>
                                    <th>Total Classes</th>
                                    <th>Present</th>
                                    <th>Absent</th>
                                    <th>Percentage</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($subjects)): ?>
                                    <tr>
                                        <td colspan="6" class="attendance-empty">
                                            You are not enrolled in any class yet.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($subjects as $subject): ?>
                                        <?php
                                        $subjectTotal = (int) $subject["total_classes"];
                                        $subjectPresent = (int) $subject["present_count"];
                                        $subjectAbsent = (int) $subject["absent_count"];
                                        $subjectPercentage = $subjectTotal > 0
                                            ? ($subjectPresent / $subjectTotal) * 100
                                            : 0;
                                        ?>
                                        <tr>
                                            <td>
                                                <strong><?= htmlspecialchars($subject["subject"]) ?></strong>
                                                <small><?= htmlspecialchars($subject["class_name"]) ?></small>
                                            </td>
                                            <td><?= $subjectTotal ?></td>
                                            <td class="present-text"><?= $subjectPresent ?></td>
                                            <td class="absent-text"><?= $subjectAbsent ?></td>
                                            <td>
                                                <strong><?= number_format($subjectPercentage, 2) ?>%</strong>
                                                <div class="attendance-progress">
                                                    <span style="width: <?= min(100, $subjectPercentage) ?>%"></span>
                                                </div>
                                            </td>
                                            <td>
                                                <?php if ($subjectTotal === 0): ?>
                                                    <span class="risk-badge risk-no-records">No Records</span>
                                                <?php elseif ($subjectPercentage >= 75): ?>
                                                    <span class="risk-badge risk-safe">Safe</span>
                                                <?php elseif ($subjectPercentage >= 60): ?>
                                                    <span class="risk-badge risk-warning">At Risk</span>
                                                <?php else: ?>
                                                    <span class="risk-badge risk-critical">Critical</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="attendance-panel">
                    <div class="attendance-panel-heading">
                        <div>
                            <h2>Attendance History</h2>
                            <p>Find your attendance records by date, subject or status.</p>
                        </div>
                        <strong id="attendanceRecordCount">
                            <?= count($history) ?> Records
                        </strong>
                    </div>

                    <div class="attendance-history-filters">
                        <div class="attendance-filter-group">
                            <label for="attendanceDate">Select Date</label>
                            <input type="date" id="attendanceDate">
                        </div>

                        <div class="attendance-filter-group">
                            <label for="attendanceSubject">Select Subject</label>
                            <select id="attendanceSubject">
                                <option value="all">All Subjects</option>
                                <?php foreach ($subjects as $subject): ?>
                                    <option value="<?= htmlspecialchars($subject["subject"], ENT_QUOTES) ?>">
                                        <?= htmlspecialchars($subject["subject"]) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="attendance-filter-group">
                            <label for="attendanceFilter">Select Status</label>
                            <select id="attendanceFilter">
                                <option value="all">All Status</option>
                                <option value="present">Present</option>
                                <option value="absent">Absent</option>
                            </select>
                        </div>

                        <button type="button" id="clearAttendanceFilters" class="attendance-clear-filter">
                            <i class="fa-solid fa-rotate-left"></i> Clear Filters
                        </button>
                    </div>

                    <div class="attendance-table-wrapper">
                        <table class="attendance-table" id="attendanceHistoryTable">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Subject</th>
                                    <th>Class</th>
                                    <th>Status</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php if (empty($history)): ?>
                                    <tr>
                                        <td colspan="4" class="attendance-empty">
                                            No attendance history available.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($history as $record): ?>
                                        <?php
                                        $recordStatus = strtolower(trim($record["status"]));
                                        $recordDate = date("Y-m-d", strtotime($record["attendance_date"]));
                                        ?>
                                        <tr data-date="<?= htmlspecialchars($recordDate) ?>"
                                            data-subject="<?= htmlspecialchars($record["subject"], ENT_QUOTES) ?>"
                                            data-status="<?= htmlspecialchars($recordStatus) ?>">
                                            <td><?= date("d M Y", strtotime($record["attendance_date"])) ?></td>
                                            <td><?= htmlspecialchars($record["subject"]) ?></td>
                                            <td><?= htmlspecialchars($record["class_name"]) ?></td>
                                            <td>
                                                <?php if ($recordStatus === "present"): ?>
                                                    <span class="risk-badge risk-safe">Present</span>
                                                <?php elseif ($recordStatus === "absent"): ?>
                                                    <span class="risk-badge risk-critical">Absent</span>
                                                <?php else: ?>
                                                    <span class="risk-badge risk-no-records">
                                                        <?= htmlspecialchars($record["status"]) ?>
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>

                                <tr id="noAttendanceMatch" style="display:none;">
                                    <td colspan="4" class="attendance-empty">
                                        No matching attendance records found.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

            </main>
        </div>

        <footer class="dashboard-footer">
            <span>© <?= date("Y") ?> Class Management System</span>
            <span class="dashboard-online-status">
                <span class="online-dot"></span> Online
            </span>
        </footer>

    </div>

    <!-- Chart.js library for the attendance bar chart -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="../js/script.js?v=5" defer></script>

    <script>
        document.addEventListener("DOMContentLoaded", function () {
            const canvas = document.getElementById("subjectAttendanceChart");
            if (!canvas || typeof Chart === "undefined") return;

            const labels = <?= json_encode($chartLabels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
            const values = <?= json_encode($chartPercentages, JSON_NUMERIC_CHECK) ?>;

            new Chart(canvas, {
                type: "bar",
                data: {
                    labels: labels,
                    datasets: [{
                        label: "Attendance",
                        data: values,
                        backgroundColor: "rgba(239, 132, 55, 0.78)",
                        borderColor: "rgba(220, 105, 28, 1)",
                        borderWidth: 1,
                        borderRadius: 7,
                        maxBarThickness: 58
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    indexAxis: "x",
                    plugins: {
                        legend: {
                            display: true,
                            labels: { usePointStyle: true, boxWidth: 9 }
                        },
                        tooltip: {
                            callbacks: {
                                label: function (context) {
                                    return " Attendance: " + Number(context.parsed.y).toFixed(2) + "%";
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 100,
                            title: { display: true, text: "Attendance Percentage (%)" },
                            ticks: {
                                callback: function (value) { return value + "%"; }
                            },
                            grid: { color: "rgba(0,0,0,0.06)" }
                        },
                        x: {
                            title: { display: true, text: "Subjects" },
                            grid: { display: false },
                            ticks: { autoSkip: false }
                        }
                    }
                }
            });
        });
    </script>

</body>

</html>