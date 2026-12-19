
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit;
}

require_once __DIR__ . '/admin_db.php';

$adminId = (int) $_SESSION['admin_id'];
$adminName = $_SESSION['admin_name'] ?? 'Admin';

function setEscape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function setRedirect($message, $type = 'success') {
    $_SESSION['settings_flash'] = [
        'message' => $message,
        'type' => $type
    ];
    header("Location: settings.php");
    exit;
}

function saveSetting($conn, $key, $value) {
    $stmt = $conn->prepare(
        "INSERT INTO system_settings (setting_key, setting_value)
         VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)"
    );

    if (!$stmt) {
        return false;
    }

    $stmt->bind_param("ss", $key, $value);
    $ok = $stmt->execute();
    $stmt->close();

    return $ok;
}

function getSetting($conn, $key, $default = '') {
    $stmt = $conn->prepare(
        "SELECT setting_value FROM system_settings WHERE setting_key = ? LIMIT 1"
    );

    if (!$stmt) {
        return $default;
    }

    $stmt->bind_param("s", $key);
    $stmt->execute();
    $stmt->bind_result($value);

    $result = $stmt->fetch() ? $value : $default;
    $stmt->close();

    return $result;
}

/* CSRF TOKEN */
if (empty($_SESSION['settings_csrf'])) {
    $_SESSION['settings_csrf'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['settings_csrf'];

/* HANDLE FORM SUBMISSIONS */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($csrfToken, $_POST['csrf_token'])
    ) {
        setRedirect('Security validation failed. Please try again.', 'error');
    }

    $action = $_POST['action'] ?? '';

    /* SCHOOL / INSTITUTE INFORMATION */
    if ($action === 'save_institute') {

        $fields = [
            'school_name' => trim($_POST['school_name'] ?? ''),
            'school_email' => trim($_POST['school_email'] ?? ''),
            'school_phone' => trim($_POST['school_phone'] ?? ''),
            'school_address' => trim($_POST['school_address'] ?? ''),
            'school_website' => trim($_POST['school_website'] ?? ''),
            'school_affiliation' => trim($_POST['school_affiliation'] ?? '')
        ];

        if ($fields['school_name'] === '') {
            setRedirect('Institute name is required.', 'error');
        }

        if (
            $fields['school_email'] !== '' &&
            !filter_var($fields['school_email'], FILTER_VALIDATE_EMAIL)
        ) {
            setRedirect('Please enter a valid institute email.', 'error');
        }

        foreach ($fields as $key => $value) {
            if (!saveSetting($adminConn, $key, $value)) {
                setRedirect('Unable to save institute information.', 'error');
            }
        }

        setRedirect('Institute information updated successfully.');
    }

    /* ADMIN PROFILE */
    if ($action === 'save_profile') {

        $name = trim($_POST['admin_name'] ?? '');
        $email = trim($_POST['admin_email'] ?? '');
        $phone = trim($_POST['admin_phone'] ?? '');

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            setRedirect('Please enter a valid name and email.', 'error');
        }

        $stmt = $adminConn->prepare(
            "UPDATE users
             SET name = ?, email = ?, phone = ?
             WHERE id = ? AND role_id = 1"
        );

        if (!$stmt) {
            setRedirect('Unable to update admin profile.', 'error');
        }

        $stmt->bind_param("sssi", $name, $email, $phone, $adminId);
        $ok = $stmt->execute();
        $stmt->close();

        if (!$ok) {
            setRedirect('Profile update failed. Email may already exist.', 'error');
        }

        $_SESSION['admin_name'] = $name;

        setRedirect('Admin profile updated successfully.');
    }

    /* CHANGE PASSWORD */
    if ($action === 'change_password') {

        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (strlen($newPassword) < 8) {
            setRedirect('New password must contain at least 8 characters.', 'error');
        }

        if ($newPassword !== $confirmPassword) {
            setRedirect('New password and confirmation do not match.', 'error');
        }

        $stmt = $adminConn->prepare(
            "SELECT password FROM users WHERE id = ? AND role_id = 1 LIMIT 1"
        );

        if (!$stmt) {
            setRedirect('Unable to verify admin account.', 'error');
        }

        $stmt->bind_param("i", $adminId);
        $stmt->execute();
        $stmt->bind_result($storedPassword);

        $found = $stmt->fetch();
        $stmt->close();

        if (!$found || !password_verify($currentPassword, $storedPassword)) {
            setRedirect('Current password is incorrect.', 'error');
        }

        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);

        $stmt = $adminConn->prepare(
            "UPDATE users SET password = ? WHERE id = ? AND role_id = 1"
        );

        if (!$stmt) {
            setRedirect('Unable to update password.', 'error');
        }

        $stmt->bind_param("si", $newHash, $adminId);
        $ok = $stmt->execute();
        $stmt->close();

        setRedirect(
            $ok ? 'Password changed successfully.' : 'Password change failed.',
            $ok ? 'success' : 'error'
        );
    }

    /* ACADEMIC YEAR */
    if ($action === 'save_academic') {

        $year = trim($_POST['academic_year'] ?? '');
        $startDate = trim($_POST['academic_start'] ?? '');
        $endDate = trim($_POST['academic_end'] ?? '');

        if ($year === '') {
            setRedirect('Academic year is required.', 'error');
        }

        if (
            ($startDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) ||
            ($endDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate))
        ) {
            setRedirect('Please enter valid academic dates.', 'error');
        }

        if ($startDate !== '' && $endDate !== '' && $startDate > $endDate) {
            setRedirect('Academic end date must be after the start date.', 'error');
        }

        saveSetting($adminConn, 'academic_year', $year);
        saveSetting($adminConn, 'academic_start', $startDate);
        saveSetting($adminConn, 'academic_end', $endDate);

        setRedirect('Academic year settings saved.');
    }

    /* ADD CLASS / SECTION */
    if ($action === 'add_class') {

        $className = trim($_POST['class_name'] ?? '');
        $section = trim($_POST['section'] ?? '');

        if ($className === '') {
            setRedirect('Class name is required.', 'error');
        }

        $stmt = $adminConn->prepare(
            "SELECT id FROM classes
             WHERE class_name = ? AND COALESCE(section, '') = ?
             LIMIT 1"
        );

        if (!$stmt) {
            setRedirect('Unable to check class information.', 'error');
        }

        $stmt->bind_param("ss", $className, $section);
        $stmt->execute();
        $exists = $stmt->get_result()->num_rows > 0;
        $stmt->close();

        if ($exists) {
            setRedirect('This class and section already exist.', 'error');
        }

        $stmt = $adminConn->prepare(
            "INSERT INTO classes (class_name, section, status)
             VALUES (?, ?, 'active')"
        );

        if (!$stmt) {
            setRedirect('Unable to add class.', 'error');
        }

        $stmt->bind_param("ss", $className, $section);
        $ok = $stmt->execute();
        $stmt->close();

        setRedirect(
            $ok ? 'Class / section added successfully.' : 'Unable to add class / section.',
            $ok ? 'success' : 'error'
        );
    }

    /* DELETE CLASS / SECTION */
    if ($action === 'delete_class') {

        $classId = (int)($_POST['class_id'] ?? 0);

        if ($classId < 1) {
            setRedirect('Invalid class selected.', 'error');
        }

        $stmt = $adminConn->prepare(
            "DELETE FROM classes WHERE id = ?"
        );

        if (!$stmt) {
            setRedirect('Unable to delete class.', 'error');
        }

        $stmt->bind_param("i", $classId);
        $ok = $stmt->execute();
        $stmt->close();

        setRedirect(
            $ok ? 'Class / section deleted.' : 'Unable to delete class / section.',
            $ok ? 'success' : 'error'
        );
    }

    /* GENERAL SETTINGS */
    if ($action === 'save_general') {

        $fields = [
            'timezone' => trim($_POST['timezone'] ?? 'Asia/Kolkata'),
            'date_format' => trim($_POST['date_format'] ?? 'd-m-Y'),
            'default_language' => trim($_POST['default_language'] ?? 'en'),
            'maintenance_mode' => isset($_POST['maintenance_mode']) ? '1' : '0'
        ];

        $allowedTimezones = ['Asia/Kolkata', 'UTC', 'Asia/Dhaka', 'Asia/Kathmandu'];
        $allowedFormats = ['d-m-Y', 'Y-m-d', 'm/d/Y'];
        $allowedLanguages = ['en', 'bn', 'hi'];

        if (
            !in_array($fields['timezone'], $allowedTimezones, true) ||
            !in_array($fields['date_format'], $allowedFormats, true) ||
            !in_array($fields['default_language'], $allowedLanguages, true)
        ) {
            setRedirect('Invalid general settings selected.', 'error');
        }

        foreach ($fields as $key => $value) {
            saveSetting($adminConn, $key, $value);
        }

        setRedirect('General settings saved successfully.');
    }

    /* LOGO / FAVICON UPLOAD */
    if ($action === 'upload_branding') {

        $uploadDir = dirname(__DIR__) . '/uploads/settings/';

        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
            setRedirect('Unable to create upload directory.', 'error');
        }

        $uploadFields = [
            'site_logo' => 'logo',
            'site_favicon' => 'favicon'
        ];

        $allowedMime = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/x-icon' => 'ico',
            'image/vnd.microsoft.icon' => 'ico'
        ];

        foreach ($uploadFields as $field => $prefix) {

            if (
                !isset($_FILES[$field]) ||
                $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE
            ) {
                continue;
            }

            if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
                setRedirect('An image upload failed.', 'error');
            }

            if ($_FILES[$field]['size'] > 3 * 1024 * 1024) {
                setRedirect('Each image must be smaller than 3 MB.', 'error');
            }

            $mime = mime_content_type($_FILES[$field]['tmp_name']);

            if (!isset($allowedMime[$mime])) {
                setRedirect('Only valid image files are allowed.', 'error');
            }

            $extension = $allowedMime[$mime];
            $fileName = $prefix . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
            $destination = $uploadDir . $fileName;

            if (!move_uploaded_file($_FILES[$field]['tmp_name'], $destination)) {
                setRedirect('Unable to save uploaded image.', 'error');
            }

            saveSetting(
                $adminConn,
                $field,
                'uploads/settings/' . $fileName
            );
        }

        setRedirect('Logo and favicon updated successfully.');
    }
}

/* LOAD ADMIN PROFILE */
$adminProfile = [
    'name' => $adminName,
    'email' => '',
    'phone' => ''
];

$stmt = $adminConn->prepare(
    "SELECT name, email, phone FROM users WHERE id = ? AND role_id = 1 LIMIT 1"
);

if ($stmt) {
    $stmt->bind_param("i", $adminId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        $adminProfile = $row;
    }

    $stmt->close();
}

/* LOAD INSTITUTE AND GENERAL SETTINGS */
$settingKeys = [
    'school_name', 'school_email', 'school_phone',
    'school_address', 'school_website', 'school_affiliation',
    'academic_year', 'academic_start', 'academic_end',
    'timezone', 'date_format', 'default_language',
    'maintenance_mode', 'site_logo', 'site_favicon'
];

$settings = [];

foreach ($settingKeys as $key) {
    $settings[$key] = getSetting($adminConn, $key);
}

/* LOAD CLASSES */
$classRows = [];

$classResult = $adminConn->query(
    "SELECT id, class_name, section, status
     FROM classes
     ORDER BY class_name ASC, section ASC"
);

if ($classResult) {
    while ($row = $classResult->fetch_assoc()) {
        $classRows[] = $row;
    }
    $classResult->free();
}

$flash = $_SESSION['settings_flash'] ?? null;
unset($_SESSION['settings_flash']);

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Settings | EduKernel</title>

<link rel="stylesheet" href="../css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

</head>

<body class="admin-portal teacher-dashboard-page settings-page">

<div class="teacher-dashboard">

    <!-- SAME ADMIN HEADER -->
    <header class="dashboard-header">

        <div class="dashboard-brand">
            <i class="fa-solid fa-graduation-cap"></i>
            <span>Class Management System</span>
        </div>

        <div class="dashboard-page-title">Settings</div>

        <div class="dashboard-header-right">

            <button class="dashboard-icon-button"
                    id="notificationButton"
                    type="button">
                <i class="fa-regular fa-bell"></i>
                <span class="notification-dot"></span>
            </button>

            <button class="teacher-profile-button"
                    id="teacherProfileButton"
                    type="button">

                <span class="teacher-avatar">
                    <i class="fa-solid fa-user-shield"></i>
                </span>

                <span class="teacher-profile-text">
                    <strong><?= setEscape($adminProfile['name']) ?></strong>
                    <small>Administrator</small>
                </span>

                <i class="fa-solid fa-chevron-down profile-chevron"></i>
            </button>

            <div class="teacher-profile-dropdown" id="teacherProfileDropdown">
                <a href="profile.php">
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


    <div class="dashboard-layout">

        <!-- SAME ADMIN SIDEBAR -->
        <aside class="dashboard-sidebar">

            <nav class="dashboard-navigation">

                <a href="admin_dashboard.php" class="dashboard-nav-link">
                    <i class="fa-solid fa-house"></i>
                    <span>Dashboard</span>
                </a>

                <a href="manage_students.php" class="dashboard-nav-link">
                    <i class="fa-solid fa-users"></i>
                    <span>Students</span>
                </a>

                <a href="manage_teachers.php" class="dashboard-nav-link">
                    <i class="fa-solid fa-chalkboard-teacher"></i>
                    <span>Teachers</span>
                </a>

                <a href="manage_classes.php" class="dashboard-nav-link">
                    <i class="fa-solid fa-book-open"></i>
                    <span>Classes</span>
                </a>

                <a href="manage_subjects.php" class="dashboard-nav-link">
                    <i class="fa-solid fa-book"></i>
                    <span>Subjects</span>
                </a>

                <a href="manage_attendance.php" class="dashboard-nav-link">
                    <i class="fa-regular fa-calendar-check"></i>
                    <span>Attendance</span>
                </a>
<a href="settings.php" class="dashboard-nav-link active">
                    <i class="fa-solid fa-gear"></i>
                    <span>Settings</span>
                </a>

            </nav>

            <a href="logout.php" class="dashboard-nav-link dashboard-logout">
                <i class="fa-solid fa-right-from-bracket"></i>
                <span>Logout</span>
            </a>

        </aside>


        <!-- SETTINGS MAIN -->
        <main class="dashboard-main settings-main">

            <section class="settings-heading">
                <div>
                    <span class="settings-eyebrow">EDUKERNEL / ADMINISTRATION</span>
                    <h1>Settings</h1>
                    <p>Manage your institute, admin account and system preferences.</p>
                </div>

                <div class="settings-heading-icon">
                    <i class="fa-solid fa-sliders"></i>
                </div>
            </section>


            <?php if ($flash): ?>
                <div class="settings-alert <?= setEscape($flash['type']) ?>">
                    <i class="fa-solid <?= $flash['type'] === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation' ?>"></i>
                    <?= setEscape($flash['message']) ?>
                </div>
            <?php endif; ?>


            <!-- SETTINGS NAVIGATION -->
            <div class="settings-tabs">
                <button type="button" class="settings-tab active" data-settings-tab="institute">
                    <i class="fa-solid fa-school"></i> Institute
                </button>

                <button type="button" class="settings-tab" data-settings-tab="profile">
                    <i class="fa-solid fa-user-shield"></i> Admin Profile
                </button>

                <button type="button" class="settings-tab" data-settings-tab="security">
                    <i class="fa-solid fa-lock"></i> Security
                </button>

                <button type="button" class="settings-tab" data-settings-tab="academic">
                    <i class="fa-solid fa-calendar-days"></i> Academic Year
                </button>

                <button type="button" class="settings-tab" data-settings-tab="classes">
                    <i class="fa-solid fa-layer-group"></i> Classes
                </button>

                <button type="button" class="settings-tab" data-settings-tab="branding">
                    <i class="fa-solid fa-image"></i> Branding
                </button>

                <button type="button" class="settings-tab" data-settings-tab="general">
                    <i class="fa-solid fa-gear"></i> General
                </button>
            </div>


            <!-- 1. INSTITUTE -->
            <section class="settings-section active" id="settings-institute">

                <div class="settings-card">

                    <div class="settings-card-heading">
                        <div class="settings-card-icon blue">
                            <i class="fa-solid fa-school"></i>
                        </div>
                        <div>
                            <h2>School / Institute Information</h2>
                            <p>Update your institute's basic information.</p>
                        </div>
                    </div>

                    <form method="POST" class="settings-form">
                        <input type="hidden" name="csrf_token" value="<?= setEscape($csrfToken) ?>">
                        <input type="hidden" name="action" value="save_institute">

                        <div class="settings-form-grid">

                            <label class="settings-field full">
                                <span>Institute Name *</span>
                                <input type="text" name="school_name" required
                                       value="<?= setEscape($settings['school_name']) ?>"
                                       placeholder="Enter institute name">
                            </label>

                            <label class="settings-field">
                                <span>Institute Email</span>
                                <input type="email" name="school_email"
                                       value="<?= setEscape($settings['school_email']) ?>"
                                       placeholder="institute@example.com">
                            </label>

                            <label class="settings-field">
                                <span>Phone Number</span>
                                <input type="tel" name="school_phone"
                                       value="<?= setEscape($settings['school_phone']) ?>"
                                       placeholder="Enter phone number">
                            </label>

                            <label class="settings-field">
                                <span>Website</span>
                                <input type="url" name="school_website"
                                       value="<?= setEscape($settings['school_website']) ?>"
                                       placeholder="https://example.com">
                            </label>

                            <label class="settings-field">
                                <span>Affiliation / Registration</span>
                                <input type="text" name="school_affiliation"
                                       value="<?= setEscape($settings['school_affiliation']) ?>"
                                       placeholder="Affiliation number">
                            </label>

                            <label class="settings-field full">
                                <span>Institute Address</span>
                                <textarea name="school_address" rows="3"
                                          placeholder="Enter full address"><?= setEscape($settings['school_address']) ?></textarea>
                            </label>

                        </div>

                        <div class="settings-form-actions">
                            <button type="submit" class="settings-save-btn">
                                <i class="fa-solid fa-floppy-disk"></i> Save Institute Information
                            </button>
                        </div>
                    </form>

                </div>
            </section>


            <!-- 2. ADMIN PROFILE -->
            <section class="settings-section" id="settings-profile">

                <div class="settings-card">

                    <div class="settings-card-heading">
                        <div class="settings-card-icon violet">
                            <i class="fa-solid fa-user-shield"></i>
                        </div>
                        <div>
                            <h2>Admin Profile Settings</h2>
                            <p>Update your administrator account information.</p>
                        </div>
                    </div>

                    <form method="POST" class="settings-form">
                        <input type="hidden" name="csrf_token" value="<?= setEscape($csrfToken) ?>">
                        <input type="hidden" name="action" value="save_profile">

                        <div class="settings-form-grid">

                            <label class="settings-field">
                                <span>Admin Name *</span>
                                <input type="text" name="admin_name" required
                                       value="<?= setEscape($adminProfile['name']) ?>">
                            </label>

                            <label class="settings-field">
                                <span>Email Address *</span>
                                <input type="email" name="admin_email" required
                                       value="<?= setEscape($adminProfile['email']) ?>">
                            </label>

                            <label class="settings-field">
                                <span>Phone Number</span>
                                <input type="tel" name="admin_phone"
                                       value="<?= setEscape($adminProfile['phone']) ?>">
                            </label>

                            <div class="settings-field">
                                <span>Account Role</span>
                                <input type="text" value="Administrator" disabled>
                            </div>

                        </div>

                        <div class="settings-form-actions">
                            <button type="submit" class="settings-save-btn">
                                <i class="fa-solid fa-floppy-disk"></i> Update Profile
                            </button>
                        </div>
                    </form>

                </div>
            </section>


            <!-- 3. SECURITY -->
            <section class="settings-section" id="settings-security">

                <div class="settings-card">

                    <div class="settings-card-heading">
                        <div class="settings-card-icon red">
                            <i class="fa-solid fa-shield-halved"></i>
                        </div>
                        <div>
                            <h2>Change Password</h2>
                            <p>Use your current password to set a new secure password.</p>
                        </div>
                    </div>

                    <form method="POST" class="settings-form" id="settingsPasswordForm">
                        <input type="hidden" name="csrf_token" value="<?= setEscape($csrfToken) ?>">
                        <input type="hidden" name="action" value="change_password">

                        <div class="settings-form-grid">

                            <label class="settings-field full">
                                <span>Current Password</span>
                                <div class="settings-password-wrap">
                                    <input type="password" name="current_password" required
                                           autocomplete="current-password">
                                    <button type="button" class="settings-password-toggle">
                                        <i class="fa-regular fa-eye"></i>
                                    </button>
                                </div>
                            </label>

                            <label class="settings-field">
                                <span>New Password</span>
                                <div class="settings-password-wrap">
                                    <input type="password" name="new_password" minlength="8"
                                           required autocomplete="new-password">
                                    <button type="button" class="settings-password-toggle">
                                        <i class="fa-regular fa-eye"></i>
                                    </button>
                                </div>
                            </label>

                            <label class="settings-field">
                                <span>Confirm New Password</span>
                                <div class="settings-password-wrap">
                                    <input type="password" name="confirm_password" minlength="8"
                                           required autocomplete="new-password">
                                    <button type="button" class="settings-password-toggle">
                                        <i class="fa-regular fa-eye"></i>
                                    </button>
                                </div>
                            </label>

                        </div>

                        <p class="settings-hint">
                            <i class="fa-solid fa-circle-info"></i>
                            Password must contain at least 8 characters.
                        </p>

                        <div class="settings-form-actions">
                            <button type="submit" class="settings-save-btn">
                                <i class="fa-solid fa-key"></i> Change Password
                            </button>
                        </div>
                    </form>

                </div>
            </section>


            <!-- 4. ACADEMIC YEAR -->
            <section class="settings-section" id="settings-academic">

                <div class="settings-card">

                    <div class="settings-card-heading">
                        <div class="settings-card-icon green">
                            <i class="fa-solid fa-calendar-days"></i>
                        </div>
                        <div>
                            <h2>Academic Year Settings</h2>
                            <p>Set the current academic session and its duration.</p>
                        </div>
                    </div>

                    <form method="POST" class="settings-form">
                        <input type="hidden" name="csrf_token" value="<?= setEscape($csrfToken) ?>">
                        <input type="hidden" name="action" value="save_academic">

                        <div class="settings-form-grid">

                            <label class="settings-field full">
                                <span>Academic Year *</span>
                                <input type="text" name="academic_year" required
                                       value="<?= setEscape($settings['academic_year']) ?>"
                                       placeholder="2026-2027">
                            </label>

                            <label class="settings-field">
                                <span>Start Date</span>
                                <input type="date" name="academic_start"
                                       value="<?= setEscape($settings['academic_start']) ?>">
                            </label>

                            <label class="settings-field">
                                <span>End Date</span>
                                <input type="date" name="academic_end"
                                       value="<?= setEscape($settings['academic_end']) ?>">
                            </label>

                        </div>

                        <div class="settings-form-actions">
                            <button type="submit" class="settings-save-btn">
                                <i class="fa-solid fa-floppy-disk"></i> Save Academic Year
                            </button>
                        </div>
                    </form>

                </div>
            </section>


            <!-- 5. CLASSES AND SECTIONS -->
            <section class="settings-section" id="settings-classes">

                <div class="settings-card">

                    <div class="settings-card-heading">
                        <div class="settings-card-icon amber">
                            <i class="fa-solid fa-layer-group"></i>
                        </div>
                        <div>
                            <h2>Class & Section Settings</h2>
                            <p>Add and view class / section entries in the admin database.</p>
                        </div>
                    </div>

                    <form method="POST" class="settings-form settings-class-form">
                        <input type="hidden" name="csrf_token" value="<?= setEscape($csrfToken) ?>">
                        <input type="hidden" name="action" value="add_class">

                        <div class="settings-form-grid">

                            <label class="settings-field">
                                <span>Class Name *</span>
                                <input type="text" name="class_name" required
                                       placeholder="e.g. Class 10">
                            </label>

                            <label class="settings-field">
                                <span>Section</span>
                                <input type="text" name="section"
                                       placeholder="e.g. A">
                            </label>

                        </div>

                        <div class="settings-form-actions">
                            <button type="submit" class="settings-save-btn">
                                <i class="fa-solid fa-plus"></i> Add Class / Section
                            </button>
                        </div>
                    </form>

                    <div class="settings-class-list-heading">
                        <h3>Existing Classes</h3>
                        <span><?= count($classRows) ?> entries</span>
                    </div>

                    <div class="settings-table-wrap">
                        <table class="settings-table">
                            <thead>
                                <tr>
                                    <th>Class Name</th>
                                    <th>Section</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>

                            <tbody>
                            <?php if ($classRows): ?>
                                <?php foreach ($classRows as $class): ?>
                                    <tr>
                                        <td><?= setEscape($class['class_name']) ?></td>
                                        <td><?= setEscape($class['section'] ?: '—') ?></td>
                                        <td>
                                            <span class="settings-status">
                                                <?= setEscape(ucfirst($class['status'])) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <form method="POST" class="settings-delete-form"
                                                  onsubmit="return confirm('Delete this class / section?')">
                                                <input type="hidden" name="csrf_token"
                                                       value="<?= setEscape($csrfToken) ?>">
                                                <input type="hidden" name="action" value="delete_class">
                                                <input type="hidden" name="class_id"
                                                       value="<?= (int)$class['id'] ?>">

                                                <button type="submit" class="settings-delete-btn">
                                                    <i class="fa-regular fa-trash-can"></i> Delete
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="settings-empty">
                                        No classes found.
                                    </td>
                                </tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <p class="settings-hint">
                        <i class="fa-solid fa-circle-info"></i>
                        This section uses the existing <code>admin_class_management.classes</code> table.
                    </p>

                </div>
            </section>


            <!-- 6. LOGO AND FAVICON -->
            <section class="settings-section" id="settings-branding">

                <div class="settings-card">

                    <div class="settings-card-heading">
                        <div class="settings-card-icon violet">
                            <i class="fa-solid fa-image"></i>
                        </div>
                        <div>
                            <h2>Website Logo & Favicon</h2>
                            <p>Upload your institute branding images.</p>
                        </div>
                    </div>

                    <form method="POST" enctype="multipart/form-data" class="settings-form">
                        <input type="hidden" name="csrf_token" value="<?= setEscape($csrfToken) ?>">
                        <input type="hidden" name="action" value="upload_branding">

                        <div class="settings-branding-grid">

                            <div class="settings-branding-item">
                                <div class="settings-image-preview">
                                    <?php if ($settings['site_logo']): ?>
                                        <img src="../<?= setEscape($settings['site_logo']) ?>" alt="Current logo">
                                    <?php else: ?>
                                        <i class="fa-solid fa-graduation-cap"></i>
                                    <?php endif; ?>
                                </div>

                                <h3>Website Logo</h3>
                                <p>PNG, JPG or WEBP · Maximum 3 MB</p>

                                <label class="settings-upload-btn">
                                    <i class="fa-solid fa-upload"></i> Choose Logo
                                    <input type="file" name="site_logo"
                                           accept=".jpg,.jpeg,.png,.webp">
                                </label>
                            </div>

                            <div class="settings-branding-item">
                                <div class="settings-image-preview favicon-preview">
                                    <?php if ($settings['site_favicon']): ?>
                                        <img src="../<?= setEscape($settings['site_favicon']) ?>" alt="Current favicon">
                                    <?php else: ?>
                                        <i class="fa-solid fa-icons"></i>
                                    <?php endif; ?>
                                </div>

                                <h3>Website Favicon</h3>
                                <p>ICO, PNG, JPG or WEBP · Maximum 3 MB</p>

                                <label class="settings-upload-btn">
                                    <i class="fa-solid fa-upload"></i> Choose Favicon
                                    <input type="file" name="site_favicon"
                                           accept=".ico,.jpg,.jpeg,.png,.webp">
                                </label>
                            </div>

                        </div>

                        <div class="settings-form-actions">
                            <button type="submit" class="settings-save-btn">
                                <i class="fa-solid fa-cloud-arrow-up"></i> Upload Branding
                            </button>
                        </div>
                    </form>

                </div>
            </section>


            <!-- 7. GENERAL SETTINGS -->
            <section class="settings-section" id="settings-general">

                <div class="settings-card">

                    <div class="settings-card-heading">
                        <div class="settings-card-icon blue">
                            <i class="fa-solid fa-gear"></i>
                        </div>
                        <div>
                            <h2>General Website Settings</h2>
                            <p>Configure timezone, date format and language preferences.</p>
                        </div>
                    </div>

                    <form method="POST" class="settings-form">
                        <input type="hidden" name="csrf_token" value="<?= setEscape($csrfToken) ?>">
                        <input type="hidden" name="action" value="save_general">

                        <div class="settings-form-grid">

                            <label class="settings-field">
                                <span>Timezone</span>
                                <select name="timezone">
                                    <option value="Asia/Kolkata" <?= $settings['timezone'] === 'Asia/Kolkata' ? 'selected' : '' ?>>Asia / Kolkata</option>
                                    <option value="UTC" <?= $settings['timezone'] === 'UTC' ? 'selected' : '' ?>>UTC</option>
                                    <option value="Asia/Dhaka" <?= $settings['timezone'] === 'Asia/Dhaka' ? 'selected' : '' ?>>Asia / Dhaka</option>
                                    <option value="Asia/Kathmandu" <?= $settings['timezone'] === 'Asia/Kathmandu' ? 'selected' : '' ?>>Asia / Kathmandu</option>
                                </select>
                            </label>

                            <label class="settings-field">
                                <span>Date Format</span>
                                <select name="date_format">
                                    <option value="d-m-Y" <?= $settings['date_format'] === 'd-m-Y' ? 'selected' : '' ?>>DD-MM-YYYY</option>
                                    <option value="Y-m-d" <?= $settings['date_format'] === 'Y-m-d' ? 'selected' : '' ?>>YYYY-MM-DD</option>
                                    <option value="m/d/Y" <?= $settings['date_format'] === 'm/d/Y' ? 'selected' : '' ?>>MM/DD/YYYY</option>
                                </select>
                            </label>

                            <label class="settings-field">
                                <span>Default Language</span>
                                <select name="default_language">
                                    <option value="en" <?= $settings['default_language'] === 'en' ? 'selected' : '' ?>>English</option>
                                    <option value="bn" <?= $settings['default_language'] === 'bn' ? 'selected' : '' ?>>বাংলা</option>
                                    <option value="hi" <?= $settings['default_language'] === 'hi' ? 'selected' : '' ?>>हिन्दी</option>
                                </select>
                            </label>

                            <div class="settings-maintenance">
                                <div>
                                    <strong>Maintenance Mode</strong>
                                    <small>Save the maintenance preference for the website.</small>
                                </div>

                                <label class="settings-switch">
                                    <input type="checkbox" name="maintenance_mode" value="1"
                                           <?= $settings['maintenance_mode'] === '1' ? 'checked' : '' ?>>
                                    <span></span>
                                </label>
                            </div>

                        </div>

                        <div class="settings-form-actions">
                            <button type="submit" class="settings-save-btn">
                                <i class="fa-solid fa-floppy-disk"></i> Save General Settings
                            </button>
                        </div>
                    </form>

                </div>
            </section>

            <footer class="settings-footer">
                <span>EduKernel</span>
                <span>Administration Settings</span>
            </footer>

        </main>
    </div>
</div>

<script src="../js/script.js"></script>

</body>
</html>
