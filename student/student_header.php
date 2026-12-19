<?php
// Student common header
if (!isset($student) || !is_array($student)) {
    $studentId = (int) ($_SESSION["student_id"] ?? 0);

    $stmt = $conn->prepare(
        "SELECT student_name, profile_picture
         FROM students
         WHERE id = ?"
    );

    $stmt->bind_param("i", $studentId);
    $stmt->execute();

    $result = $stmt->get_result();
    $student = $result->fetch_assoc();
    $stmt->close();
}

$studentName = $student["student_name"] ?? "Student";
?>

<header class="dashboard-header">

    <div class="dashboard-brand">
        <i class="fa-solid fa-graduation-cap"></i>
        <span>Class Management System</span>
    </div>

    <div class="dashboard-page-title">
        <?= htmlspecialchars($pageTitle ?? "Student Dashboard") ?>
    </div>

    <div class="dashboard-header-right">

        <button class="dashboard-icon-button" id="notificationButton" type="button" aria-label="Notifications">
            <i class="fa-regular fa-bell"></i>
            <span class="notification-dot"></span>
        </button>

        <button class="teacher-profile-button" id="studentProfileButton" type="button">

            <span class="teacher-avatar">
                <?php if (!empty($student["profile_picture"])): ?>
                    <img src="../<?= htmlspecialchars($student["profile_picture"], ENT_QUOTES, 'UTF-8') ?>"
                        alt="Student Profile" class="header-student-picture">
                <?php else: ?>
                    <i class="fa-solid fa-user"></i>
                <?php endif; ?>
            </span>

            <span class="teacher-profile-text">
                <strong><?= htmlspecialchars($studentName) ?></strong>
                <small>Student</small>
            </span>

            <i class="fa-solid fa-chevron-down profile-chevron"></i>
        </button>

        <div class="teacher-profile-dropdown" id="studentProfileDropdown">

            <a href="student_profile.php">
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