<?php
session_start();
if (!isset($_SESSION["admin_id"])) {
    header("Location: admin_login.php");
    exit;
}
require_once __DIR__ . "/admin_db.php";

function h($v) { return htmlspecialchars((string)($v ?? ""), ENT_QUOTES, "UTF-8"); }
if (empty($_SESSION["credential_csrf"])) {
    $_SESSION["credential_csrf"] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION["credential_csrf"];
$success = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!hash_equals($csrf, $_POST["csrf_token"] ?? "")) {
        $error = "Invalid request token. Please reload the page.";
    } else {
        $role = $_POST["role"] ?? "";
        $id = (int)($_POST["id"] ?? 0);
        $newPassword = (string)($_POST["new_password"] ?? "");
        if ($id < 1 || strlen($newPassword) < 8) {
            $error = "Choose a valid account and enter a password with at least 8 characters.";
        } elseif ($role === "student") {
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $studentConn->prepare("UPDATE students SET password=? WHERE id=?");
            $stmt->bind_param("si", $hash, $id);
            if ($stmt->execute() && $stmt->affected_rows >= 0) $success = "Student password updated successfully.";
            else $error = "Could not update student password.";
            $stmt->close();
        } elseif ($role === "teacher") {
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $teacherConn->prepare("UPDATE teachers SET password=? WHERE id=?");
            $stmt->bind_param("si", $hash, $id);
            if ($stmt->execute() && $stmt->affected_rows >= 0) $success = "Teacher password updated successfully.";
            else $error = "Could not update teacher password.";
            $stmt->close();
        } else {
            $error = "Invalid account type.";
        }
    }
}

$students = [];
$teachers = [];
$sq = $studentConn->query("SELECT id, student_name AS full_name, email, roll_no, semester, section FROM students ORDER BY student_name");
if ($sq) $students = $sq->fetch_all(MYSQLI_ASSOC);
$tq = $teacherConn->query("SELECT id, full_name, email, employee_id AS login_id, department FROM teachers ORDER BY full_name");
if ($tq) $teachers = $tq->fetch_all(MYSQLI_ASSOC);
$adminName = $_SESSION["admin_name"] ?? "Admin";
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login Credentials | Admin</title><link rel="stylesheet" href="../css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<style>
.credential-wrap{padding:28px;max-width:1250px;margin:auto}.credential-head{display:flex;justify-content:space-between;align-items:center;gap:15px;flex-wrap:wrap;margin-bottom:22px}.credential-head h1{margin:0}.credential-note{background:#eef4ff;border:1px solid #d8e5ff;color:#244477;padding:14px 17px;border-radius:12px;margin-bottom:20px}.credential-alert{padding:12px 15px;border-radius:9px;margin:12px 0}.credential-alert.ok{background:#e8f8ee;color:#176b36}.credential-alert.err{background:#fff0f0;color:#a11}.credential-grid{display:grid;grid-template-columns:1fr 1fr;gap:20px}.credential-card{background:#fff;border:1px solid #e5e9f1;border-radius:14px;padding:20px;overflow:hidden}.credential-card h2{margin-top:0}.credential-table{width:100%;border-collapse:collapse;font-size:13px}.credential-table th,.credential-table td{padding:10px 8px;border-bottom:1px solid #edf0f4;text-align:left;vertical-align:top}.credential-table th{color:#667085}.credential-table small{display:block;color:#667085;margin-top:3px}.credential-reset{min-width:165px}.credential-reset input{width:100%;padding:8px;border:1px solid #ccd3df;border-radius:7px;margin-bottom:6px}.credential-reset button,.credential-link{display:inline-block;padding:8px 10px;border:0;border-radius:7px;background:#3449b8;color:#fff;text-decoration:none;cursor:pointer;font-size:12px}.credential-actions{display:flex;gap:10px;flex-wrap:wrap;margin:15px 0}.credential-empty{color:#777;padding:15px}@media(max-width:850px){.credential-grid{grid-template-columns:1fr}.credential-wrap{padding:16px}.credential-card{overflow-x:auto}}
</style></head><body class="admin-portal">
<header class="dashboard-header"><div class="dashboard-brand"><i class="fa-solid fa-graduation-cap"></i><span>Class Management System</span></div><div class="dashboard-page-title">Admin · Login Credentials</div><div class="dashboard-header-right"><strong><?=h($adminName)?></strong></div></header>
<main class="credential-wrap">
<div class="credential-head"><div><h1>Student &amp; Teacher Login Credentials</h1><p>Admin creates accounts in the Students and Teachers pages and controls their passwords here.</p></div><a class="credential-link" href="admin_dashboard.php"><i class="fa fa-arrow-left"></i> Back to Dashboard</a></div>
<div class="credential-note"><strong>Admin-only access:</strong> Students and teachers do not register themselves. Their login ID is their Student login uses email. Teacher login accepts email or Employee ID. Passwords are stored as secure PHP password hashes.</div>
<?php if($success):?><div class="credential-alert ok"><?=h($success)?></div><?php endif;?>
<?php if($error):?><div class="credential-alert err"><?=h($error)?></div><?php endif;?>
<div class="credential-actions"><a class="credential-link" href="manage_students.php">+ Create / Manage Students</a><a class="credential-link" href="manage_teachers.php">+ Create / Manage Teachers</a></div>
<div class="credential-grid">
<section class="credential-card"><h2><i class="fa fa-user-graduate"></i> Students (<?=count($students)?>)</h2>
<table class="credential-table"><thead><tr><th>Student</th><th>Login ID</th><th>Reset Password</th></tr></thead><tbody>
<?php foreach($students as $s):?><tr><td><strong><?=h($s["full_name"])?></strong><small><?=h($s["email"])?></small><small><?=h($s["semester"])?> · <?=h($s["section"])?></small></td><td><?=h($s["email"])?> <small>Roll: <?=h($s["roll_no"])?></small></td><td><form class="credential-reset" method="post"><input type="hidden" name="csrf_token" value="<?=h($csrf)?>"><input type="hidden" name="role" value="student"><input type="hidden" name="id" value="<?=(int)$s["id"]?>"><input type="password" name="new_password" minlength="8" placeholder="New password" required><button type="submit">Set Password</button></form></td></tr><?php endforeach;?>
<?php if(!$students):?><tr><td colspan="3" class="credential-empty">No student accounts found.</td></tr><?php endif;?></tbody></table></section>
<section class="credential-card"><h2><i class="fa fa-chalkboard-user"></i> Teachers (<?=count($teachers)?>)</h2>
<table class="credential-table"><thead><tr><th>Teacher</th><th>Login ID</th><th>Reset Password</th></tr></thead><tbody>
<?php foreach($teachers as $t):?><tr><td><strong><?=h($t["full_name"])?></strong><small><?=h($t["email"])?></small><small><?=h($t["department"])?></small></td><td><?=h($t["login_id"])?></td><td><form class="credential-reset" method="post"><input type="hidden" name="csrf_token" value="<?=h($csrf)?>"><input type="hidden" name="role" value="teacher"><input type="hidden" name="id" value="<?=(int)$t["id"]?>"><input type="password" name="new_password" minlength="8" placeholder="New password" required><button type="submit">Set Password</button></form></td></tr><?php endforeach;?>
<?php if(!$teachers):?><tr><td colspan="3" class="credential-empty">No teacher accounts found.</td></tr><?php endif;?></tbody></table></section>
</div></main></body></html>
