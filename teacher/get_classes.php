<?php
session_start();

if (!isset($_SESSION["teacher_id"])) {
    header("Location: teacher_login.html");
    exit;
}

require_once "../teacher_db.php";

$teacher_id = $_SESSION["teacher_id"];

$stmt = $conn->prepare(
    "SELECT * FROM classes WHERE teacher_id = ?"
);

$stmt->bind_param("i", $teacher_id);
$stmt->execute();

$result = $stmt->get_result();
?>

<h2>My Classes</h2>

<?php while ($row = $result->fetch_assoc()) { ?>

    <div class="class-card">
        <h3>
            <?= htmlspecialchars($row["class_name"]) ?>
        </h3>

        <p>
            Subject:
            <?= htmlspecialchars($row["subject_name"]) ?>
        </p>

        <p>
            Class Code:
            <?= htmlspecialchars($row["class_code"]) ?>
        </p>
    </div>

<?php } ?>

<?php
$stmt->close();
?>