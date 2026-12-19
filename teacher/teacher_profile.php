
<?php
session_start();
require_once "../teacher_db.php";

if (!isset($_SESSION["teacher_id"])) {
    header("Location: teacher_login.html");
    exit();
}

$teacherId = (int) $_SESSION["teacher_id"];
$message = "";
$message_type = "";

function e($value)
{
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

function getTeacher($conn, $teacherId)
{
    $stmt = $conn->prepare(
        "SELECT id, full_name, email, employee_id, department,
                phone, date_of_birth, gender, address,
                profile_picture, signature_image, created_at
         FROM teachers
         WHERE id = ?
         LIMIT 1"
    );

    $stmt->bind_param("i", $teacherId);
    $stmt->execute();

    $teacher = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    return $teacher;
}

$teacher = getTeacher($conn, $teacherId);

if (!$teacher) {
    session_destroy();
    header("Location: teacher_login.html");
    exit();
}


/* UPDATE PROFILE */

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_profile"])) {

    $name = trim($_POST["full_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $department = trim($_POST["department"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $dob = trim($_POST["date_of_birth"] ?? "");
    $gender = trim($_POST["gender"] ?? "");
    $address = trim($_POST["address"] ?? "");

    if ($name === "" || $email === "" || $department === "") {

        $message = "Name, email and department are required.";
        $message_type = "error";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid email address.";
        $message_type = "error";

    } else {

        $check = $conn->prepare(
            "SELECT id FROM teachers WHERE email = ? AND id != ?"
        );

        $check->bind_param("si", $email, $teacherId);
        $check->execute();

        $duplicate = $check->get_result()->num_rows > 0;
        $check->close();

        if ($duplicate) {

            $message = "This email is already used by another teacher.";
            $message_type = "error";

        } else {

            $update = $conn->prepare(
                "UPDATE teachers
                 SET full_name = ?,
                     email = ?,
                     department = ?,
                     phone = ?,
                     date_of_birth = NULLIF(?, ''),
                     gender = ?,
                     address = ?
                 WHERE id = ?"
            );

            $update->bind_param(
                "sssssssi",
                $name,
                $email,
                $department,
                $phone,
                $dob,
                $gender,
                $address,
                $teacherId
            );

            if ($update->execute()) {
                $message = "Profile updated successfully!";
                $message_type = "success";
            } else {
                $message = "Unable to update profile.";
                $message_type = "error";
            }

            $update->close();

            $teacher = getTeacher($conn, $teacherId);
        }
    }
}


/* PROFILE PICTURE UPLOAD */

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["upload_picture"])) {

    if (
        isset($_FILES["profile_picture"]) &&
        $_FILES["profile_picture"]["error"] === UPLOAD_ERR_OK
    ) {

        $file = $_FILES["profile_picture"];

        if ($file["size"] > 2 * 1024 * 1024) {

            $message = "Image size must be less than 2 MB.";
            $message_type = "error";

        } else {

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file["tmp_name"]);

            $allowed = [
                "image/jpeg" => "jpg",
                "image/png" => "png",
                "image/webp" => "webp"
            ];

            if (!isset($allowed[$mime])) {

                $message = "Only JPG, PNG and WEBP images are allowed.";
                $message_type = "error";

            } else {

                $uploadDir = "../upload/teacher_profiles/";

                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                $fileName = "teacher_" . $teacherId . "_" .
                    bin2hex(random_bytes(8)) . "." . $allowed[$mime];

                $targetPath = $uploadDir . $fileName;

                if (move_uploaded_file($file["tmp_name"], $targetPath)) {

                    $oldPicture = $teacher["profile_picture"] ?? "";

                    if (strpos($oldPicture, "upload/teacher_profiles/") === 0) {

                        $oldFile = "../" . $oldPicture;

                        if (is_file($oldFile)) {
                            unlink($oldFile);
                        }
                    }

                    $dbPath = "upload/teacher_profiles/" . $fileName;

                    $stmt = $conn->prepare(
                        "UPDATE teachers SET profile_picture = ? WHERE id = ?"
                    );

                    $stmt->bind_param("si", $dbPath, $teacherId);
                    $stmt->execute();
                    $stmt->close();

                    $message = "Profile picture uploaded successfully!";
                    $message_type = "success";

                    $teacher = getTeacher($conn, $teacherId);

                } else {

                    $message = "Unable to upload image.";
                    $message_type = "error";
                }
            }
        }

    } elseif (
        isset($_FILES["profile_picture"]) &&
        $_FILES["profile_picture"]["error"] !== UPLOAD_ERR_NO_FILE
    ) {

        $message = "Image upload failed.";
        $message_type = "error";
    }
}


/* REMOVE PROFILE PICTURE */

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["remove_picture"])) {

    $oldPicture = $teacher["profile_picture"] ?? "";

    if (strpos($oldPicture, "upload/teacher_profiles/") === 0) {

        $oldFile = "../" . $oldPicture;

        if (is_file($oldFile)) {
            unlink($oldFile);
        }
    }

    $stmt = $conn->prepare(
        "UPDATE teachers SET profile_picture = NULL WHERE id = ?"
    );

    $stmt->bind_param("i", $teacherId);
    $stmt->execute();
    $stmt->close();

    $teacher = getTeacher($conn, $teacherId);

    $message = "Profile picture removed successfully.";
    $message_type = "success";
}


/* SIGNATURE UPLOAD */

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["upload_signature"])) {

    if (
        isset($_FILES["signature_image"]) &&
        $_FILES["signature_image"]["error"] === UPLOAD_ERR_OK
    ) {

        $file = $_FILES["signature_image"];

        if ($file["size"] > 2 * 1024 * 1024) {

            $message = "Signature must be below 2 MB.";
            $message_type = "error";

        } else {

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file["tmp_name"]);

            $allowed = [
                "image/jpeg" => "jpg",
                "image/png" => "png"
            ];

            if (!isset($allowed[$mime])) {

                $message = "Only JPG and PNG signatures are allowed.";
                $message_type = "error";

            } else {

                $uploadDir = "../upload/teacher_signatures/";

                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                $fileName = "signature_" . $teacherId . "_" .
                    bin2hex(random_bytes(8)) . "." . $allowed[$mime];

                $targetPath = $uploadDir . $fileName;

                if (move_uploaded_file($file["tmp_name"], $targetPath)) {

                    $oldSignature = $teacher["signature_image"] ?? "";

                    $dbPath = "upload/teacher_signatures/" . $fileName;

                    $stmt = $conn->prepare(
                        "UPDATE teachers SET signature_image = ? WHERE id = ?"
                    );

                    $stmt->bind_param("si", $dbPath, $teacherId);

                    if ($stmt->execute()) {

                        if (
                            strpos($oldSignature, "upload/teacher_signatures/") === 0
                        ) {
                            $oldFile = "../" . $oldSignature;

                            if (is_file($oldFile)) {
                                unlink($oldFile);
                            }
                        }

                        $message = "Signature uploaded successfully.";
                        $message_type = "success";

                    } else {

                        unlink($targetPath);

                        $message = "Unable to save signature.";
                        $message_type = "error";
                    }

                    $stmt->close();

                    $teacher = getTeacher($conn, $teacherId);

                } else {

                    $message = "Signature upload failed.";
                    $message_type = "error";
                }
            }
        }

    } else {

        $message = "Please select a signature image.";
        $message_type = "error";
    }
}


/* REMOVE SIGNATURE */

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["remove_signature"])) {

    $oldSignature = $teacher["signature_image"] ?? "";

    $stmt = $conn->prepare(
        "UPDATE teachers SET signature_image = NULL WHERE id = ?"
    );

    $stmt->bind_param("i", $teacherId);
    $stmt->execute();
    $stmt->close();

    if (strpos($oldSignature, "upload/teacher_signatures/") === 0) {

        $oldFile = "../" . $oldSignature;

        if (is_file($oldFile)) {
            unlink($oldFile);
        }
    }

    $teacher = getTeacher($conn, $teacherId);

    $message = "Signature removed successfully.";
    $message_type = "success";
}




/* PROFILE COMPLETION */

$fields = [
    $teacher["full_name"],
    $teacher["email"],
    $teacher["department"],
    $teacher["phone"],
    $teacher["date_of_birth"],
    $teacher["gender"],
    $teacher["address"]
];

$completed = 0;

foreach ($fields as $field) {
    if (trim((string)$field) !== "") {
        $completed++;
    }
}

$totalFields = count($fields);
$completion = (int) round(($completed / $totalFields) * 100);

$teacherName = $teacher["full_name"];
$initial = strtoupper(substr($teacherName, 0, 1));

?>


<!DOCTYPE html>
<html lang="en">

<head>
    <style>
/* PROFILE PAGE */
.teacher-profile-page .sp-page {
    width: 100%;
    max-width: 1250px;
    margin: 0 auto;
    padding: 25px;
    box-sizing: border-box;
}

/* BACK BUTTON */
.teacher-profile-page .sp-back-btn {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    padding: 10px 18px;
    margin-bottom: 22px;
    background: #eaf3ff;
    color: #2563eb;
    border: 1px solid #cfe0ff;
    border-radius: 9px;
    text-decoration: none;
    font-size: 14px;
    font-weight: 600;
    transition: 0.2s;
}

.teacher-profile-page .sp-back-btn:hover {
    background: #2563eb;
    color: #ffffff;
    transform: translateY(-2px);
}

/* PAGE HEADING */
.teacher-profile-page .sp-header {
    margin-bottom: 22px;
}

.teacher-profile-page .sp-header h1 {
    font-size: 27px;
    color: #1e293b;
    margin-bottom: 6px;
}

.teacher-profile-page .sp-header p {
    color: #64748b;
    font-size: 14px;
}

/* PROFILE CARDS */
.teacher-profile-page .sp-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 24px;
    margin-bottom: 22px;
    box-shadow: 0 3px 12px rgba(15, 23, 42, 0.04);
}

/* CARD HEADINGS */
.teacher-profile-page .sp-card-title,
.teacher-profile-page .sp-section-heading h3 {
    display: flex;
    align-items: center;
    gap: 10px;
    color: #1e40af;
    font-size: 18px;
    margin: 0 0 20px;
}

/* PROFILE TOP */
.teacher-profile-page .sp-profile-top {
    display: flex;
    align-items: center;
    gap: 25px;
    flex-wrap: wrap;
}

.teacher-profile-page .sp-avatar {
    width: 115px;
    height: 115px;
    border-radius: 50%;
    background: #eaf3ff;
    border: 4px solid #dbeafe;
    display: flex;
    justify-content: center;
    align-items: center;
    overflow: hidden;
    color: #2563eb;
    font-size: 38px;
    font-weight: 700;
    flex-shrink: 0;
}

.teacher-profile-page .sp-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.teacher-profile-page .sp-profile-info {
    flex: 1;
    min-width: 200px;
}

.teacher-profile-page .sp-profile-info h2 {
    color: #1e293b;
    font-size: 22px;
    margin: 0 0 12px;
}

.teacher-profile-page .sp-profile-info p {
    color: #64748b;
    margin: 7px 0;
    font-size: 14px;
}

.teacher-profile-page .sp-profile-info p i {
    width: 20px;
    color: #2563eb;
}

.teacher-profile-page .sp-tag {
    display: inline-block;
    margin-top: 10px;
    padding: 6px 12px;
    border-radius: 20px;
    background: #dbeafe;
    color: #1d4ed8;
    font-size: 11px;
    font-weight: 700;
}

/* BUTTONS */
.teacher-profile-page .sp-picture-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    align-items: center;
}

.teacher-profile-page .sp-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 10px 16px;
    background: #2563eb;
    color: #ffffff;
    border: none;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    transition: 0.2s;
}

.teacher-profile-page .sp-btn:hover {
    background: #1d4ed8;
}

.teacher-profile-page .sp-btn:disabled {
    background: #94a3b8;
    cursor: not-allowed;
}

.teacher-profile-page .sp-btn-secondary {
    background: #f1f5f9;
    color: #475569;
    border: 1px solid #cbd5e1;
}

.teacher-profile-page .sp-btn-secondary:hover {
    background: #e2e8f0;
}

/* SIGNATURE */
.teacher-profile-page .sp-signature-preview {
    width: 100%;
    max-width: 350px;
    min-height: 110px;
    margin-bottom: 18px;
    padding: 15px;
    border: 1px dashed #93c5fd;
    border-radius: 10px;
    background: #f8fbff;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #94a3b8;
}

.teacher-profile-page .sp-signature-preview img {
    max-width: 100%;
    max-height: 100px;
    object-fit: contain;
}

/* FORM GRID */
.teacher-profile-page .sp-form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
}

.teacher-profile-page .sp-form-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.teacher-profile-page .sp-form-group.full {
    grid-column: 1 / -1;
}

.teacher-profile-page .sp-form-group label {
    color: #334155;
    font-size: 13px;
    font-weight: 600;
}

.teacher-profile-page .sp-form-group input,
.teacher-profile-page .sp-form-group select,
.teacher-profile-page .sp-form-group textarea {
    width: 100%;
    box-sizing: border-box;
    padding: 11px 13px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    background: #ffffff;
    color: #1e293b;
    font-size: 14px;
    outline: none;
}

.teacher-profile-page .sp-form-group input:focus,
.teacher-profile-page .sp-form-group select:focus,
.teacher-profile-page .sp-form-group textarea:focus {
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.12);
}

.teacher-profile-page .sp-form-group textarea {
    min-height: 100px;
    resize: vertical;
}

.teacher-profile-page .sp-form-actions {
    margin-top: 20px;
}

/* PERSONAL INFORMATION */
.teacher-profile-page .sp-info-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
}

.teacher-profile-page .sp-info-item {
    padding: 15px;
    border: 1px solid #e2e8f0;
    border-radius: 9px;
    background: #f8fafc;
    min-width: 0;
}

.teacher-profile-page .sp-info-item span {
    display: block;
    color: #64748b;
    font-size: 12px;
    margin-bottom: 7px;
}

.teacher-profile-page .sp-info-item strong {
    display: block;
    color: #1e293b;
    font-size: 14px;
    overflow-wrap: anywhere;
}

/* PROFILE COMPLETION */
.teacher-profile-page .sp-progress-label {
    display: flex;
    justify-content: space-between;
    color: #475569;
    font-size: 14px;
    margin-bottom: 10px;
}

.teacher-profile-page .sp-progress-label strong {
    color: #2563eb;
}

.teacher-profile-page .sp-progress-track {
    width: 100%;
    height: 11px;
    background: #e2e8f0;
    border-radius: 20px;
    overflow: hidden;
}

.teacher-profile-page .sp-progress-fill {
    height: 100%;
    background: #3b82f6;
    border-radius: 20px;
}

.teacher-profile-page .sp-completion-note {
    display: block;
    margin-top: 10px;
    color: #64748b;
}

/* ALERTS */
.teacher-profile-page .sp-alert {
    padding: 13px 16px;
    margin-bottom: 20px;
    border-radius: 9px;
    font-size: 14px;
}

.teacher-profile-page .sp-alert-success {
    background: #dcfce7;
    color: #166534;
    border: 1px solid #bbf7d0;
}

.teacher-profile-page .sp-alert-error {
    background: #fee2e2;
    color: #991b1b;
    border: 1px solid #fecaca;
}

/* MOBILE RESPONSIVE */
@media (max-width: 768px) {
    .teacher-profile-page .sp-page {
        padding: 15px;
    }

    .teacher-profile-page .sp-form-grid,
    .teacher-profile-page .sp-info-grid {
        grid-template-columns: 1fr;
    }

    .teacher-profile-page .sp-profile-top {
        flex-direction: column;
        align-items: flex-start;
    }

    .teacher-profile-page .sp-card {
        padding: 17px;
    }

    .teacher-profile-page .sp-form-group.full {
        grid-column: auto;
    }
}
</style>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Profile | Class Management System</title>

    <link rel="stylesheet" href="../css/style.css">

    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>

<body class="teacher-dashboard-page teacher-profile-page">

<div class="teacher-dashboard">

    <header class="dashboard-header">

        <div class="dashboard-brand">
            <i class="fa-solid fa-graduation-cap"></i>
            <span>Class Management System</span>
        </div>

        <div class="dashboard-page-title">
            My Profile
        </div>

        <div class="dashboard-header-right">

            <button class="dashboard-icon-button" id="notificationButton"
                type="button" aria-label="Notifications">
                <i class="fa-regular fa-bell"></i>
                <span class="notification-dot"></span>
            </button>

            <button class="teacher-profile-button" id="teacherProfileButton" type="button">

                <span class="teacher-avatar">

                    <?php if (!empty($teacher["profile_picture"])): ?>

                        <img src="../<?= e($teacher["profile_picture"]) ?>"
                            alt="Teacher Profile" class="header-student-picture">

                    <?php else: ?>

                        <i class="fa-solid fa-user"></i>

                    <?php endif; ?>

                </span>

                <span class="teacher-profile-text">
                    <strong><?= e($teacherName) ?></strong>
                    <small>Teacher</small>
                </span>

                <i class="fa-solid fa-chevron-down profile-chevron"></i>

            </button>

            <div class="teacher-profile-dropdown" id="teacherProfileDropdown">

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




        

        <main class="dashboard-main">

            <div class="sp-page">
                <a href="teacher_dashboard.php" class="sp-back-btn">
    <i class="fa-solid fa-arrow-left"></i>
    Back to Dashboard
</a>

                <div class="sp-header">
                    <div>
                        <h1>My Profile</h1>
                        <p>View and manage your personal information.</p>
                    </div>
                </div>


                <?php if ($message !== ""): ?>

                    <div class="sp-alert sp-alert-<?= e($message_type) ?>">
                        <?= e($message) ?>
                    </div>

                <?php endif; ?>


                <!-- PROFILE OVERVIEW -->

                <div class="sp-card">

                    <div class="sp-profile-top">

                        <div class="sp-avatar" id="profileAvatar">

                            <?php if (!empty($teacher["profile_picture"])): ?>

                                <img src="../<?= e($teacher["profile_picture"]) ?>"
                                    alt="Profile Picture" id="currentProfilePicture">

                            <?php else: ?>

                                <span id="profileInitial"><?= e($initial) ?></span>

                            <?php endif; ?>

                        </div>


                        <div class="sp-picture-actions">

                            <form method="POST" enctype="multipart/form-data"
                                id="pictureUploadForm">

                                <label for="profilePictureInput" class="sp-btn">
                                    <i class="fa-solid fa-camera"></i>
                                    Choose Picture
                                </label>

                                <input type="file" name="profile_picture"
                                    id="profilePictureInput"
                                    accept="image/jpeg,image/png,image/webp"
                                    hidden required>

                                <button type="submit" name="upload_picture"
                                    class="sp-btn" id="uploadPictureButton" disabled>

                                    <i class="fa-solid fa-upload"></i>
                                    Upload Picture

                                </button>

                            </form>


                            <?php if (!empty($teacher["profile_picture"])): ?>

                                <form method="POST"
                                    onsubmit="return confirm('Remove your profile picture?');">

                                    <button type="submit" name="remove_picture"
                                        class="sp-btn sp-btn-secondary">

                                        <i class="fa-solid fa-trash"></i>
                                        Remove Picture

                                    </button>

                                </form>

                            <?php endif; ?>

                        </div>


                        <div class="sp-profile-info">

                            <h2><?= e($teacher["full_name"]) ?></h2>

                            <p>
                                <i class="fa-solid fa-envelope"></i>
                                <?= e($teacher["email"]) ?>
                            </p>

                            <p>
                                <i class="fa-solid fa-id-card"></i>
                                Employee ID: <?= e($teacher["employee_id"]) ?>
                            </p>

                            <p>
                                <i class="fa-solid fa-building"></i>
                                <?= e($teacher["department"]) ?>
                            </p>

                            <span class="sp-tag">TEACHER ACCOUNT</span>

                        </div>

                    </div>

                </div>


                <!-- TEACHER SIGNATURE -->

                <div class="sp-card">

                    <h3 class="sp-card-title">
                        <i class="fa-solid fa-signature"></i>
                        Teacher Signature
                    </h3>

                    <div class="sp-signature-preview" id="signaturePreview">

                        <?php if (!empty($teacher["signature_image"])): ?>

                            <img src="../<?= e($teacher["signature_image"]) ?>"
                                alt="Teacher Signature" id="signatureImage">

                        <?php else: ?>

                            <span id="signaturePlaceholder">
                                No signature uploaded
                            </span>

                        <?php endif; ?>

                    </div>


                    <form method="POST" enctype="multipart/form-data">

                        <div class="sp-picture-actions">

                            <label for="signatureInput" class="sp-btn">
                                <i class="fa-solid fa-pen"></i>
                                Choose Signature
                            </label>

                            <input type="file" name="signature_image"
                                id="signatureInput"
                                accept="image/jpeg,image/png"
                                hidden required>

                            <button type="submit" name="upload_signature"
                                id="uploadSignatureButton" class="sp-btn" disabled>

                                <i class="fa-solid fa-upload"></i>
                                Upload Signature

                            </button>

                        </div>

                    </form>


                    <?php if (!empty($teacher["signature_image"])): ?>

                        <form method="POST"
                            onsubmit="return confirm('Remove your signature?');">

                            <button type="submit" name="remove_signature"
                                class="sp-btn sp-btn-secondary">

                                <i class="fa-solid fa-trash"></i>
                                Remove Signature

                            </button>

                        </form>

                    <?php endif; ?>

                </div>


                <!-- PROFILE COMPLETION -->

                <div class="sp-card">

                    <h3 class="sp-card-title">
                        <i class="fa-solid fa-chart-line"></i>
                        Profile Completion
                    </h3>

                    <div class="sp-progress-label">

                        <span>Your profile progress</span>

                        <strong><?= $completion ?>%</strong>

                    </div>

                    <div class="sp-progress-track">

                        <div class="sp-progress-fill"
                            style="width: <?= $completion ?>%;">
                        </div>

                    </div>

                    <small class="sp-completion-note">
                        <?= $completed ?> out of <?= $totalFields ?> fields completed.
                    </small>

                </div>


                <!-- PERSONAL INFORMATION -->

                <div class="sp-card">

                    <div class="sp-section-heading">

                        <h3>
                            <i class="fa-solid fa-user"></i>
                            Personal Information
                        </h3>

                    </div>


                    <div class="sp-info-grid">

                        <div class="sp-info-item">
                            <span>Full Name</span>
                            <strong><?= e($teacher["full_name"]) ?></strong>
                        </div>

                        <div class="sp-info-item">
                            <span>Email Address</span>
                            <strong><?= e($teacher["email"]) ?></strong>
                        </div>

                        <div class="sp-info-item">
                            <span>Employee ID</span>
                            <strong><?= e($teacher["employee_id"]) ?></strong>
                        </div>

                        <div class="sp-info-item">
                            <span>Department</span>
                            <strong><?= e($teacher["department"]) ?></strong>
                        </div>

                        <div class="sp-info-item">
                            <span>Phone Number</span>
                            <strong><?= e($teacher["phone"] ?: "Not added") ?></strong>
                        </div>

                        <div class="sp-info-item">
                            <span>Date of Birth</span>
                            <strong><?= e($teacher["date_of_birth"] ?: "Not added") ?></strong>
                        </div>

                        <div class="sp-info-item">
                            <span>Gender</span>
                            <strong><?= e($teacher["gender"] ?: "Not added") ?></strong>
                        </div>

                        <div class="sp-info-item">
                            <span>Address</span>
                            <strong><?= e($teacher["address"] ?: "Not added") ?></strong>
                        </div>

                    </div>

                </div>


                <!-- EDIT PROFILE -->

                <div class="sp-card" id="edit-profile">

                    <h3 class="sp-card-title">
                        <i class="fa-solid fa-pen-to-square"></i>
                        Edit Personal Information
                    </h3>

                    <form method="POST">

                        <div class="sp-form-grid">

                            <div class="sp-form-group">
                                <label>Full Name *</label>
                                <input type="text" name="full_name"
                                    value="<?= e($teacher["full_name"]) ?>"
                                    maxlength="100" required>
                            </div>

                            <div class="sp-form-group">
                                <label>Email Address *</label>
                                <input type="email" name="email"
                                    value="<?= e($teacher["email"]) ?>"
                                    maxlength="150" required>
                            </div>

                            <div class="sp-form-group">
                                <label>Employee ID</label>
                                <input type="text"
                                    value="<?= e($teacher["employee_id"]) ?>"
                                    readonly>
                            </div>

                            <div class="sp-form-group">
                                <label>Department *</label>
                                <input type="text" name="department"
                                    value="<?= e($teacher["department"]) ?>"
                                    maxlength="100" required>
                            </div>

                            <div class="sp-form-group">
                                <label>Phone Number</label>
                                <input type="tel" name="phone"
                                    value="<?= e($teacher["phone"]) ?>"
                                    maxlength="20">
                            </div>

                            <div class="sp-form-group">
                                <label>Date of Birth</label>
                                <input type="date" name="date_of_birth"
                                    value="<?= e($teacher["date_of_birth"]) ?>">
                            </div>

                            <div class="sp-form-group">
                                <label>Gender</label>

                                <select name="gender">

                                    <option value="">Select Gender</option>

                                    <?php
                                    $genders = ["Male", "Female", "Other", "Prefer not to say"];

                                    foreach ($genders as $gender): ?>

                                        <option value="<?= e($gender) ?>"
                                            <?= $teacher["gender"] === $gender ? "selected" : "" ?>>

                                            <?= e($gender) ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>

                            <div class="sp-form-group full">
                                <label>Address</label>

                                <textarea name="address"
                                    maxlength="2000"><?= e($teacher["address"]) ?></textarea>
                            </div>

                        </div>


                        <div class="sp-form-actions">

                            <button type="submit" name="update_profile" class="sp-btn">

                                <i class="fa-solid fa-floppy-disk"></i>
                                Save Changes

                            </button>

                        </div>

                    </form>

                </div>

            </div>

        </main>

    </div>

</div>

<script src="../js/script.js"></script>

</body>
</html>
