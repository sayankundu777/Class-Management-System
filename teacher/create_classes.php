<?php
session_start();

if (!isset($_SESSION["teacher_id"])) {
    header("Location: teacher_login.html");
    exit;
}

require_once "../teacher_db.php";
$catalogConn = new mysqli("localhost", "root", "", "admin_class_management");
if ($catalogConn->connect_error) { die("Subject catalog connection failed."); }
$catalogConn->set_charset("utf8mb4");
$subjectCatalog = [];
$catalogResult = $catalogConn->query("SELECT subject_name, subject_code, stream, semester FROM subjects WHERE status='active' ORDER BY stream, semester, subject_name");
if ($catalogResult) { while ($catalogRow = $catalogResult->fetch_assoc()) { $subjectCatalog[] = $catalogRow; } }

$success = "";
$error = "";

$teacher_id = $_SESSION["teacher_id"];

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $class_name = trim($_POST["class_name"]);
    $subject_name = trim($_POST["subject_name"]);
    $stream = trim($_POST["stream"] ?? "");
    $class_code = trim($_POST["class_code"]);
    $semester = trim($_POST["semester"]);
    $section = trim($_POST["section"]);
    $academic_year = trim($_POST["academic_year"]);
    $schedule_day = trim($_POST["schedule_day"]);
    $start_time = trim($_POST["start_time"]);
    $room_number = trim($_POST["room_number"]);

    if (
        empty($class_name) ||
        empty($subject_name) ||
        empty($stream) ||
        empty($class_code) ||
        empty($semester) ||
        empty($section) ||
        empty($academic_year) ||
        empty($schedule_day) ||
        empty($start_time)
    ) {
        $error = "Please fill in all required fields.";
    } else {

        $stmt = $conn->prepare(
            "INSERT INTO classes
            (
                teacher_id,
                class_name,
                subject_name,
                class_code,
                semester,
                stream,
                section,
                academic_year,
                schedule_day,
                start_time,
                room_number
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );

        $stmt->bind_param(
            "issssssssss",
            $teacher_id,
            $class_name,
            $subject_name,
            $class_code,
            $semester,
            $stream,
            $section,
            $academic_year,
            $schedule_day,
            $start_time,
            $room_number
        );

        if ($stmt->execute()) {
            $success = "Class created successfully!";
        } else {
            if ($stmt->errno == 1062) {
                $error = "This class code already exists. Please use another code.";
            } else {
                $error = "Unable to create class. Please try again.";
            }
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Create New Class</title>

    <link rel="stylesheet" href="../css/style.css">

    <style>
        .create-class-container {
            max-width: 800px;
            margin: 40px auto;
            padding: 30px;
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .create-class-container h2 {
            margin-bottom: 10px;
            color: #222;
        }

        .create-class-container .subtitle {
            color: #666;
            margin-bottom: 25px;
        }

        .class-form {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            margin-bottom: 7px;
            font-weight: 600;
            color: #333;
        }

        .form-group input,
        .form-group select {
            padding: 11px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 15px;
            width: 100%;
            box-sizing: border-box;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #4f46e5;
        }

        .full-width {
            grid-column: 1 / -1;
        }

        .create-btn {
            padding: 12px 20px;
            background: #4f46e5;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            cursor: pointer;
        }

        .create-btn:hover {
            background: #3730a3;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #4f46e5;
            text-decoration: none;
        }

        .message {
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 6px;
        }

        .success {
            background: #d1fae5;
            color: #065f46;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
        }

        @media (max-width: 600px) {
            .class-form {
                grid-template-columns: 1fr;
            }

            .create-class-container {
                margin: 20px;
                padding: 20px;
            }
        }
    </style>
</head>

<body>

    <div class="create-class-container">

        <a href="teacher_dashboard.php" class="back-link">
            &larr; Back to Dashboard
        </a>

        <h2>Create New Class</h2>

        <p class="subtitle">
            Enter the details below to create a new class.
        </p>

        <?php if (!empty($success)) { ?>
            <div class="message success">
                <?= htmlspecialchars($success) ?>
            </div>
        <?php } ?>

        <?php if (!empty($error)) { ?>
            <div class="message error">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php } ?>

        <form method="POST" action="">

            <div class="class-form">

                <div class="form-group">
                    <label for="class_name">Class Name *</label>
                    <input
                        type="text"
                        id="class_name"
                        name="class_name"
                        placeholder="e.g. BCA 3rd Semester"
                        required>
                </div>

                <div class="form-group">
                    <label for="subject_name">Subject Name *</label>
                    <select id="subjectName" name="subject_name" class="stream-subject-select" required>
                        <option value="">Select Stream and Semester first</option>
                        <?php foreach ($subjectCatalog as $sub): ?>
                            <option value="<?= htmlspecialchars($sub['subject_name']) ?>" data-stream="<?= htmlspecialchars($sub['stream']) ?>" data-semester="<?= htmlspecialchars($sub['semester']) ?>"><?= htmlspecialchars($sub['subject_name']) ?><?= $sub['subject_code'] ? ' ('.htmlspecialchars($sub['subject_code']).')' : '' ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="class_code">Class Code *</label>
                    <input
                        type="text"
                        id="class_code"
                        name="class_code"
                        placeholder="e.g. JAVA301"
                        required>
                </div>

                <div class="form-group">
                    <label for="stream">Stream *</label>
                    <select id="stream" name="stream" required>
                        <option value="">Select Stream</option><option>BCA</option><option>BBA</option><option>B.Tech</option><option>MCA</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="semester">Semester *</label>
                    <select id="semester" name="semester" required>
                        <option value="">Select Semester</option>
                        <option value="1st">1st Semester</option>
                        <option value="2nd">2nd Semester</option>
                        <option value="3rd">3rd Semester</option>
                        <option value="4th">4th Semester</option>
                        <option value="5th">5th Semester</option>
                        <option value="6th">6th Semester</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="section">Section *</label>
                    <select id="section" name="section" required>
                        <option value="">Select Section</option>
                        <option value="K1">K1</option>
                        <option value="K2">K2</option>
                        <option value="K3">K3</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="academic_year">Academic Year *</label>
                    <input
                        type="text"
                        id="academic_year"
                        name="academic_year"
                        placeholder="e.g. 2026-2027"
                        required>
                </div>

                <div class="form-group">
                    <label for="schedule_day">Class Day *</label>
                    <select id="schedule_day" name="schedule_day" required>
                        <option value="">Select Day</option>
                        <option value="Monday">Monday</option>
                        <option value="Tuesday">Tuesday</option>
                        <option value="Wednesday">Wednesday</option>
                        <option value="Thursday">Thursday</option>
                        <option value="Friday">Friday</option>
                        <option value="Saturday">Saturday</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="start_time">Start Time *</label>
                    <input
                        type="time"
                        id="start_time"
                        name="start_time"
                        required>
                </div>

                <div class="form-group full-width">
                    <label for="room_number">Room Number</label>
                    <input
                        type="text"
                        id="room_number"
                        name="room_number"
                        placeholder="e.g. Room 204">
                </div>

                <div class="form-group full-width">
                    <button type="submit" class="create-btn">
                        Create Class
                    </button>
                </div>

            </div>

        </form>

    </div>

<script>
document.addEventListener('DOMContentLoaded',function(){
 const form=document.querySelector('form');if(!form)return;
 const stream=form.querySelector('select[name="stream"]'), semester=form.querySelector('select[name="semester"]'), subject=form.querySelector('.stream-subject-select');
 if(!stream||!semester||!subject)return;
 const opts=Array.from(subject.options).slice(1).map(o=>({v:o.value,t:o.textContent,s:o.dataset.stream,m:o.dataset.semester}));
 function norm(v){return String(v||'').toLowerCase().replace(/\s+/g,' ').trim();}
 function update(){const st=norm(stream.value),sem=norm(semester.value),old=subject.value;subject.innerHTML='<option value="">Select Subject</option>';let n=0;opts.forEach(o=>{const a=norm(o.m),b=sem.replace(/\D/g,''),c=a.replace(/\D/g,'');if(st&&sem&&norm(o.s)===st&&(a===sem||(b&&b===c))){const x=document.createElement('option');x.value=o.v;x.textContent=o.t;subject.appendChild(x);n++;}});if(!n){const x=document.createElement('option');x.value='';x.textContent=st&&sem?'No subjects for this Stream/Semester':'Select Stream and Semester first';subject.appendChild(x);}if(Array.from(subject.options).some(o=>o.value===old))subject.value=old;}
 stream.addEventListener('change',update);semester.addEventListener('change',update);update();
});
</script>
</body>
</html>