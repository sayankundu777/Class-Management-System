<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

require_once __DIR__ . '/admin_db.php';

$error = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($email === "" || $password === "") {

        $error = "Please enter your email and password.";

    } else {

        $stmt = $adminConn->prepare(
            "SELECT id, name, email, password, role_id, status
             FROM users
             WHERE email = ?
             LIMIT 1"
        );

        if (!$stmt) {
            die("Prepare Error: " . htmlspecialchars($adminConn->error));
        }

        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        if (
            $user &&
            password_verify($password, $user["password"]) &&
            (int)$user["role_id"] === 1 &&
            $user["status"] === "active"
        ) {

            session_regenerate_id(true);

            $_SESSION["admin_id"] = $user["id"];
            $_SESSION["admin_name"] = $user["name"];
            $_SESSION["admin_email"] = $user["email"];

            $stmt->close();

            header("Location: admin_dashboard.php");
            exit;

        } else {

            $error = "Invalid Admin Email or Password!";

        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login | Class Management System</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link rel="stylesheet" href="../css/style.css">
</head><body class="admin-portal">
<main class="register-page student-login-page admin-login-page">
<div class="bg-bubble bubble-1"></div><div class="bg-bubble bubble-2"></div><div class="bg-bubble bubble-3"></div><div class="bg-bubble bubble-4"></div><div class="bg-bubble bubble-5"></div>
<header class="register-header student-login-header admin-login-header">
<div class="platform-badge"><i class="fa-solid fa-graduation-cap"></i>&nbsp; Class Management System</div>
<h1>Welcome Back, Admin</h1><p>Sign in to manage students, teachers and academic activities.</p>
</header>
<section class="register-card student-theme student-login-card admin-login-card">
<div class="student-login-icon admin-login-icon"><i class="fa-solid fa-user-shield"></i></div>
<div class="student-login-title"><h2>Admin Login</h2><p>Enter your administrator credentials to continue.</p></div>
<?php if ($error !== ""): ?><div class="admin-login-message" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
<form method="POST" action="" id="adminLoginForm">
<div class="form-group"><label for="email">Email Address</label><div class="input-wrapper"><i class="fa-solid fa-envelope"></i><input type="email" id="email" name="email" placeholder="Enter your admin email" value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" autocomplete="username" required></div></div>
<div class="form-group"><label for="password">Password</label><div class="input-wrapper"><i class="fa-solid fa-lock"></i><input type="password" id="password" name="password" placeholder="Enter your password" autocomplete="current-password" required><button type="button" class="password-toggle" data-toggle-password="password" aria-label="Show password"><i class="fa-solid fa-eye"></i></button></div></div>
<button type="submit" class="register-submit student-login-submit admin-login-submit"><i class="fa-solid fa-right-to-bracket"></i><span>Sign In</span></button>
</form><div class="already-account student-login-register">Secure Administrator Access</div>
</section><div class="register-back student-login-back"><a href="../index.html"><i class="fa-solid fa-arrow-left"></i> Back to Role Selection</a></div>
</main><script src="../js/script.js"></script></body></html>