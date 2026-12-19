<?php
session_start();

if (!isset($_SESSION["teacher_id"])) {
    header("Location: teacher_login.html");
    exit;
}

require_once "../teacher_db.php";

$teacher_id = (int) $_SESSION["teacher_id"];
$success = "";
$error = "";
$editNotice = null;

$audiences = ["All Students", "BCA", "BBA", "B.Tech"];

if (empty($_SESSION["notice_csrf"])) {
    $_SESSION["notice_csrf"] = bin2hex(random_bytes(32));
}

function h($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

function deadlineInfo($dueDate) {
    if (empty($dueDate)) {
        return ["label" => "No deadline", "class" => "no-deadline", "priority" => 6, "days" => null];
    }

    $today = new DateTime("today");
    $due = DateTime::createFromFormat("!Y-m-d", $dueDate);

    if (!$due) {
        return ["label" => "No deadline", "class" => "no-deadline", "priority" => 6, "days" => null];
    }

    $days = (int)$today->diff($due)->format("%r%a");

    if ($days < 0) {
        return ["label" => "Overdue", "class" => "overdue", "priority" => 1, "days" => $days];
    }
    if ($days <= 1) {
        return ["label" => $days === 0 ? "Due today" : "1 day left", "class" => "deadline-soon", "priority" => 2, "days" => $days];
    }
    if ($days <= 5) {
        return ["label" => $days . " days left", "class" => "warning", "priority" => 3, "days" => $days];
    }
    if ($days <= 10) {
        return ["label" => $days . " days left", "class" => "days-left", "priority" => 4, "days" => $days];
    }

    return ["label" => $days . " days left", "class" => "upcoming", "priority" => 5, "days" => $days];
}

function sortNoticeList(&$items) {
    usort($items, function ($a, $b) {
        $pa = $a["deadline"]["priority"];
        $pb = $b["deadline"]["priority"];

        if ($pa !== $pb) {
            return $pa <=> $pb;
        }

        $da = $a["due_date"] ?? "";
        $db = $b["due_date"] ?? "";

        if ($da !== $db) {
            if ($da === "") return 1;
            if ($db === "") return -1;
            return strcmp($da, $db);
        }

        return strtotime($b["created_at"] ?? "now") <=> strtotime($a["created_at"] ?? "now");
    });
}

function fetchRows($conn, $sql, $types = "", $params = []) {
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("Unable to prepare database query.");
    }
    if ($types !== "") {
        $stmt->bind_param($types, ...$params);
    }
    if (!$stmt->execute()) {
        $stmt->close();
        throw new Exception("Unable to load notices.");
    }
    $result = $stmt->get_result();
    $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    $stmt->close();
    return $rows;
}

/* Flash messages */
if (isset($_SESSION["notice_success"])) {
    $success = $_SESSION["notice_success"];
    unset($_SESSION["notice_success"]);
}
if (isset($_SESSION["notice_error"])) {
    $error = $_SESSION["notice_error"];
    unset($_SESSION["notice_error"]);
}

/* Create, update and delete own notices */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["notice_csrf"], $_POST["csrf_token"])
    ) {
        die("Invalid request. Please refresh the page.");
    }

    $action = $_POST["action"] ?? "";

    if ($action === "create" || $action === "update") {
        $title = trim($_POST["title"] ?? "");
        $message = trim($_POST["message"] ?? "");
        $audience = trim($_POST["audience"] ?? "");
        $due_date = trim($_POST["due_date"] ?? "");
        $status = trim($_POST["status"] ?? "Active");
        $notice_id = (int)($_POST["notice_id"] ?? 0);

        if ($title === "" || $message === "" || $audience === "") {
            $_SESSION["notice_error"] = "Please fill in all required fields.";
        } elseif (!in_array($audience, $audiences, true)) {
            $_SESSION["notice_error"] = "Invalid audience selected.";
        } elseif (!in_array($status, ["Active", "Inactive"], true)) {
            $_SESSION["notice_error"] = "Invalid notice status.";
        } elseif ($due_date !== "" && !DateTime::createFromFormat("!Y-m-d", $due_date)) {
            $_SESSION["notice_error"] = "Please select a valid due date.";
        } else {
            $due_date = ($due_date === "") ? null : $due_date;

            if ($action === "create") {
                $stmt = $conn->prepare(
                    "INSERT INTO notices (teacher_id, title, message, audience, due_date, status)
                     VALUES (?, ?, ?, ?, ?, ?)"
                );
                $stmt->bind_param("isssss", $teacher_id, $title, $message, $audience, $due_date, $status);
                $_SESSION[$stmt->execute() ? "notice_success" : "notice_error"] =
                    $stmt->affected_rows > 0 ? "Notice published successfully." : "Unable to publish notice.";
                $stmt->close();
            } else {
                $stmt = $conn->prepare(
                    "UPDATE notices
                     SET title = ?, message = ?, audience = ?, due_date = ?, status = ?
                     WHERE id = ? AND teacher_id = ?"
                );
                $stmt->bind_param("sssssii", $title, $message, $audience, $due_date, $status, $notice_id, $teacher_id);
                $ok = $stmt->execute();
                $_SESSION[$ok ? "notice_success" : "notice_error"] =
                    $ok ? "Notice updated successfully." : "Unable to update notice.";
                $stmt->close();
            }
        }

        header("Location: notice.php");
        exit;
    }

    if ($action === "delete") {
        $notice_id = (int)($_POST["notice_id"] ?? 0);
        $stmt = $conn->prepare("DELETE FROM notices WHERE id = ? AND teacher_id = ?");
        $stmt->bind_param("ii", $notice_id, $teacher_id);
        $ok = $stmt->execute() && $stmt->affected_rows > 0;
        $_SESSION[$ok ? "notice_success" : "notice_error"] =
            $ok ? "Notice deleted successfully." : "Unable to delete notice.";
        $stmt->close();

        header("Location: notice.php");
        exit;
    }
}

/* Edit own notice */
if (isset($_GET["edit"])) {
    $edit_id = (int)$_GET["edit"];
    $editRows = fetchRows(
        $conn,
        "SELECT * FROM notices WHERE id = ? AND teacher_id = ? LIMIT 1",
        "ii",
        [$edit_id, $teacher_id]
    );
    $editNotice = $editRows[0] ?? null;

    if (!$editNotice) {
        $error = "Notice not found.";
    }
}

/* Search and filters */
$search = trim($_GET["search"] ?? "");
$filterAudience = trim($_GET["audience"] ?? "");
$filterStatus = trim($_GET["status"] ?? "");
$filterType = trim($_GET["type"] ?? "all");

$mySql = "SELECT * FROM notices WHERE teacher_id = ?";
$myParams = [$teacher_id];
$myTypes = "i";

if ($search !== "") {
    $mySql .= " AND (title LIKE ? OR message LIKE ?)";
    $term = "%" . $search . "%";
    $myParams[] = $term;
    $myParams[] = $term;
    $myTypes .= "ss";
}
if (in_array($filterAudience, $audiences, true)) {
    $mySql .= " AND audience = ?";
    $myParams[] = $filterAudience;
    $myTypes .= "s";
}
if (in_array($filterStatus, ["Active", "Inactive"], true)) {
    $mySql .= " AND status = ?";
    $myParams[] = $filterStatus;
    $myTypes .= "s";
}

$myNotices = [];
$adminNotices = [];
$loadError = "";

try {
    $myNotices = fetchRows($conn, $mySql, $myTypes, $myParams);

    /* Admin notices are read-only for teachers.
       NULL target_teacher_id means the notice is for every teacher. */
    $adminSql = "SELECT id, title, message, due_date, status, created_at
                 FROM admin_teacher_notices
                 WHERE status = 'Active'
                 AND (target_teacher_id IS NULL OR target_teacher_id = ?)";
    $adminParams = [$teacher_id];
    $adminTypes = "i";

    if ($search !== "") {
        $adminSql .= " AND (title LIKE ? OR message LIKE ?)";
        $term = "%" . $search . "%";
        $adminParams[] = $term;
        $adminParams[] = $term;
        $adminTypes .= "ss";
    }

    $adminNotices = fetchRows($conn, $adminSql, $adminTypes, $adminParams);
} catch (Throwable $e) {
    $loadError = "Some notices could not be loaded. Please check the notice database tables.";
}

/* Add source labels and deadline alert information */
foreach ($myNotices as &$notice) {
    $notice["source"] = "mine";
    $notice["source_label"] = "My Notice";
    $notice["deadline"] = deadlineInfo($notice["due_date"] ?? null);
}
unset($notice);

foreach ($adminNotices as &$notice) {
    $notice["source"] = "admin";
    $notice["source_label"] = "Admin Notice";
    $notice["audience"] = "Teacher";
    $notice["deadline"] = deadlineInfo($notice["due_date"] ?? null);
}
unset($notice);

sortNoticeList($myNotices);
sortNoticeList($adminNotices);

$allNotices = array_merge($myNotices, $adminNotices);
sortNoticeList($allNotices);

/* Apply source filter after both lists are prepared */
if ($filterType === "admin") {
    $displayNotices = $adminNotices;
} elseif ($filterType === "mine") {
    $displayNotices = $myNotices;
} else {
    $displayNotices = $allNotices;
}

/* Statistics */
$stats = [
    "total" => count($myNotices) + count($adminNotices),
    "admin" => count($adminNotices),
    "mine" => count($myNotices),
    "upcoming" => 0
];

foreach ($allNotices as $item) {
    if (!empty($item["due_date"]) && $item["deadline"]["days"] !== null &&
        $item["deadline"]["days"] >= 0 && $item["deadline"]["days"] <= 10) {
        $stats["upcoming"]++;
    }
}

/* Calendar data from notices with deadlines */
$calendarEvents = [];
foreach ($allNotices as $item) {
    if (!empty($item["due_date"])) {
        $calendarEvents[$item["due_date"]][] = [
            "title" => $item["title"],
            "source" => $item["source"],
            "class" => $item["deadline"]["class"]
        ];
    }
}
$calendarJson = json_encode($calendarEvents, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);

$upcomingEvents = array_values(array_filter($allNotices, function ($item) {
    return !empty($item["due_date"]) &&
        $item["deadline"]["days"] !== null &&
        $item["deadline"]["days"] >= 0;
}));
usort($upcomingEvents, function ($a, $b) {
    return strcmp($a["due_date"], $b["due_date"]);
});
$upcomingEvents = array_slice($upcomingEvents, 0, 5);

$todayLabel = date("l, d F Y");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notice Hub | Teacher Panel</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body class="teacher-notice-dashboard">

<div class="notice-dashboard">

    <aside class="notice-left-column">
        <section class="notice-panel notice-calendar-panel">
            <div class="notice-calendar-heading">
                <div>
                    <span class="notice-eyebrow">PLAN AHEAD</span>
                    <h2>Academic Calendar</h2>
                    <p>Deadlines from your notices</p>
                </div>
                <div class="notice-month-controls">
                    <button type="button" id="calendarPrev" aria-label="Previous month"><i class="fa-solid fa-chevron-left"></i></button>
                    <button type="button" id="calendarNext" aria-label="Next month"><i class="fa-solid fa-chevron-right"></i></button>
                </div>
            </div>

            <div class="notice-calendar-month" id="calendarMonth"></div>
            <div class="notice-calendar-grid" id="calendarGrid"></div>

            <div class="notice-calendar-legend">
                <span><i class="legend-dot admin-dot"></i> Admin</span>
                <span><i class="legend-dot teacher-dot"></i> My Notice</span>
            </div>

            <div class="calendar-selected-events" id="calendarSelectedEvents">
                <strong>Selected date</strong>
                <p>Select a marked date to view its deadlines.</p>
            </div>
        </section>

        <section class="notice-panel notice-upcoming-panel">
            <div class="notice-panel-title">
                <div>
                    <span class="notice-eyebrow">DON'T MISS OUT</span>
                    <h2>Upcoming Deadlines</h2>
                </div>
                <i class="fa-regular fa-calendar-check"></i>
            </div>

            <?php if ($upcomingEvents): ?>
                <div class="upcoming-event-list">
                    <?php foreach ($upcomingEvents as $event): ?>
                        <div class="upcoming-event">
                            <div class="upcoming-date">
                                <strong><?= date("d", strtotime($event["due_date"])) ?></strong>
                                <span><?= strtoupper(date("M", strtotime($event["due_date"]))) ?></span>
                            </div>
                            <div class="upcoming-event-info">
                                <h3><?= h($event["title"]) ?></h3>
                                <p><?= h($event["source_label"]) ?> · <?= h($event["deadline"]["label"]) ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="notice-mini-empty">
                    <i class="fa-regular fa-calendar"></i>
                    <p>No upcoming deadlines.</p>
                </div>
            <?php endif; ?>
        </section>
    </aside>

    <main class="notice-right-column">
        <header class="notice-panel notice-topbar">
            <div class="notice-page-title">
                <span class="notice-eyebrow">TEACHER WORKSPACE</span>
                <h1>Notice & Announcements</h1>
                <p>Stay on top of important updates and deadlines.</p>
            </div>
            <div class="notice-topbar-actions">
                <span class="notice-today"><i class="fa-regular fa-calendar"></i> <?= h($todayLabel) ?></span>
                <a href="teacher_dashboard.php" class="notice-dashboard-link">
                    <i class="fa-solid fa-arrow-left"></i> Dashboard
                </a>
            </div>
        </header>

        <?php if ($success): ?>
            <div class="notice-flash notice-flash-success"><i class="fa-solid fa-circle-check"></i><?= h($success) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="notice-flash notice-flash-error"><i class="fa-solid fa-circle-exclamation"></i><?= h($error) ?></div>
        <?php endif; ?>
        <?php if ($loadError): ?>
            <div class="notice-flash notice-flash-error"><i class="fa-solid fa-triangle-exclamation"></i><?= h($loadError) ?></div>
        <?php endif; ?>

        <section class="notice-dashboard-stats">
            <article class="notice-stat-box">
                <span class="notice-stat-icon stat-blue"><i class="fa-solid fa-bullhorn"></i></span>
                <div><strong><?= (int)$stats["total"] ?></strong><small>Total Notices</small></div>
            </article>
            <article class="notice-stat-box">
                <span class="notice-stat-icon stat-purple"><i class="fa-solid fa-building-shield"></i></span>
                <div><strong><?= (int)$stats["admin"] ?></strong><small>Admin Notices</small></div>
            </article>
            <article class="notice-stat-box">
                <span class="notice-stat-icon stat-green"><i class="fa-solid fa-user-pen"></i></span>
                <div><strong><?= (int)$stats["mine"] ?></strong><small>My Notices</small></div>
            </article>
            <article class="notice-stat-box">
                <span class="notice-stat-icon stat-orange"><i class="fa-solid fa-hourglass-half"></i></span>
                <div><strong><?= (int)$stats["upcoming"] ?></strong><small>Deadlines in 10 Days</small></div>
            </article>
        </section>

        <section class="notice-panel notice-compose-panel" id="noticeForm">
            <div class="notice-panel-title">
                <div>
                    <span class="notice-eyebrow"><?= $editNotice ? "UPDATE ANNOUNCEMENT" : "SHARE AN UPDATE" ?></span>
                    <h2><?= $editNotice ? "Edit Your Notice" : "Create New Notice" ?></h2>
                    <p><?= $editNotice ? "Make changes to your published notice." : "Publish an announcement for your students." ?></p>
                </div>
                <span class="notice-compose-icon"><i class="fa-solid fa-pen-to-square"></i></span>
            </div>

            <form method="POST" action="notice.php" class="notice-compose-form">
                <input type="hidden" name="csrf_token" value="<?= h($_SESSION["notice_csrf"]) ?>">
                <input type="hidden" name="action" value="<?= $editNotice ? "update" : "create" ?>">
                <?php if ($editNotice): ?>
                    <input type="hidden" name="notice_id" value="<?= (int)$editNotice["id"] ?>">
                <?php endif; ?>

                <div class="notice-compose-grid">
                    <label class="notice-input-group notice-input-wide">
                        <span>Notice Title <b>*</b></span>
                        <input type="text" name="title" maxlength="255" required placeholder="Enter notice title" value="<?= h($editNotice["title"] ?? "") ?>">
                    </label>

                    <label class="notice-input-group notice-input-wide">
                        <span>Description <b>*</b></span>
                        <textarea name="message" rows="3" required placeholder="Write the details of your announcement..."><?= h($editNotice["message"] ?? "") ?></textarea>
                    </label>

                    <label class="notice-input-group">
                        <span>Target Audience <b>*</b></span>
                        <select name="audience" required>
                            <option value="">Select audience</option>
                            <?php foreach ($audiences as $audience): ?>
                                <option value="<?= h($audience) ?>" <?= (($editNotice["audience"] ?? "") === $audience) ? "selected" : "" ?>><?= h($audience) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>

                    <label class="notice-input-group">
                        <span>Deadline</span>
                        <input type="date" name="due_date" value="<?= h($editNotice["due_date"] ?? "") ?>">
                    </label>

                    <label class="notice-input-group">
                        <span>Status</span>
                        <select name="status">
                            <option value="Active" <?= (($editNotice["status"] ?? "Active") === "Active") ? "selected" : "" ?>>Active</option>
                            <option value="Inactive" <?= (($editNotice["status"] ?? "") === "Inactive") ? "selected" : "" ?>>Inactive</option>
                        </select>
                    </label>
                </div>

                <div class="notice-compose-actions">
                    <?php if ($editNotice): ?>
                        <a href="notice.php" class="notice-secondary-btn">Cancel</a>
                    <?php endif; ?>
                    <button type="submit" class="notice-primary-btn">
                        <i class="fa-solid fa-paper-plane"></i>
                        <?= $editNotice ? "Update Notice" : "Publish Notice" ?>
                    </button>
                </div>
            </form>
        </section>

        <section class="notice-panel notice-feed-panel">
            <div class="notice-feed-heading">
                <div>
                    <span class="notice-eyebrow">YOUR NOTICE BOARD</span>
                    <h2>Latest Notices</h2>
                    <p>Admin announcements and your published notices in one place.</p>
                </div>
                <span class="notice-feed-count"><?= count($displayNotices) ?> shown</span>
            </div>

            <form method="GET" action="notice.php" class="notice-toolbar">
                <div class="notice-feed-search">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="search" name="search" value="<?= h($search) ?>" placeholder="Search notices...">
                </div>
                <select name="audience" aria-label="Filter audience">
                    <option value="">All Audiences</option>
                    <?php foreach ($audiences as $audience): ?>
                        <option value="<?= h($audience) ?>" <?= $filterAudience === $audience ? "selected" : "" ?>><?= h($audience) ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="status" aria-label="Filter status">
                    <option value="">All Status</option>
                    <option value="Active" <?= $filterStatus === "Active" ? "selected" : "" ?>>Active</option>
                    <option value="Inactive" <?= $filterStatus === "Inactive" ? "selected" : "" ?>>Inactive</option>
                </select>
                <select name="type" aria-label="Filter notice source">
                    <option value="all" <?= $filterType === "all" ? "selected" : "" ?>>All Notices</option>
                    <option value="admin" <?= $filterType === "admin" ? "selected" : "" ?>>Admin Notices</option>
                    <option value="mine" <?= $filterType === "mine" ? "selected" : "" ?>>My Notices</option>
                </select>
                <button type="submit" class="notice-filter-submit"><i class="fa-solid fa-filter"></i> Filter</button>
                <a href="notice.php" class="notice-filter-reset">Reset</a>
            </form>

            <div class="notice-feed-list">
                <?php if ($displayNotices): ?>
                    <?php foreach ($displayNotices as $notice): ?>
                        <article class="notice-feed-card">
                            <div class="notice-feed-card-top">
                                <div class="notice-feed-labels">
                                    <span class="notice-source-tag <?= $notice["source"] === "admin" ? "source-admin" : "source-teacher" ?>">
                                        <i class="fa-solid <?= $notice["source"] === "admin" ? "fa-building-shield" : "fa-user-pen" ?>"></i>
                                        <?= h($notice["source_label"]) ?>
                                    </span>
                                    <?php if (($notice["status"] ?? "Active") === "Inactive"): ?>
                                        <span class="notice-status-tag inactive">Inactive</span>
                                    <?php else: ?>
                                        <span class="notice-status-tag active">Active</span>
                                    <?php endif; ?>
                                </div>
                                <span class="notice-created-date"><?= !empty($notice["created_at"]) ? date("d M Y", strtotime($notice["created_at"])) : "" ?></span>
                            </div>

                            <h3><?= h($notice["title"]) ?></h3>
                            <p class="notice-feed-message"><?= nl2br(h($notice["message"])) ?></p>

                            <div class="notice-feed-meta">
                                <span><i class="fa-solid fa-users"></i><?= h($notice["audience"] ?? "Teachers") ?></span>
                                <span><i class="fa-regular fa-calendar"></i>
                                    <?= !empty($notice["due_date"]) ? "Due " . date("d M Y", strtotime($notice["due_date"])) : "No due date" ?>
                                </span>
                                <span class="deadline-pill <?= h($notice["deadline"]["class"]) ?>">
                                    <i class="fa-regular fa-clock"></i><?= h($notice["deadline"]["label"]) ?>
                                </span>
                            </div>

                            <?php if ($notice["source"] === "mine"): ?>
                                <div class="notice-feed-actions">
                                    <a href="notice.php?edit=<?= (int)$notice["id"] ?>#noticeForm" class="notice-edit-action">
                                        <i class="fa-solid fa-pen"></i> Edit
                                    </a>
                                    <form method="POST" action="notice.php" onsubmit="return confirm('Are you sure you want to delete this notice?');">
                                        <input type="hidden" name="csrf_token" value="<?= h($_SESSION["notice_csrf"]) ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="notice_id" value="<?= (int)$notice["id"] ?>">
                                        <button type="submit" class="notice-delete-action"><i class="fa-solid fa-trash"></i> Delete</button>
                                    </form>
                                </div>
                            <?php else: ?>
                                <div class="notice-readonly-note"><i class="fa-solid fa-lock"></i> Published by Admin · Read only</div>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="notice-feed-empty">
                        <span><i class="fa-regular fa-folder-open"></i></span>
                        <h3>No notices found</h3>
                        <p>There are no notices matching your current search or filter.</p>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>
</div>

<script>
const noticeCalendarEvents = <?= $calendarJson ?: "{}" ?>;
const calendarGrid = document.getElementById("calendarGrid");
const calendarMonth = document.getElementById("calendarMonth");
const selectedEventsBox = document.getElementById("calendarSelectedEvents");

let calendarDate = new Date();
let selectedCalendarDate = new Date();

function localDateKey(date) {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, "0");
    const day = String(date.getDate()).padStart(2, "0");
    return `${year}-${month}-${day}`;
}

function showCalendarEvents(key) {
    const events = noticeCalendarEvents[key] || [];
    if (!events.length) {
        selectedEventsBox.innerHTML = "<strong>Selected date</strong><p>No notice deadlines on this date.</p>";
        return;
    }

    let html = `<strong>${new Date(key + "T00:00:00").toLocaleDateString("en-IN", {day:"2-digit", month:"long", year:"numeric"})}</strong>`;
    events.forEach(event => {
        html += `<p class="calendar-event-line"><span class="calendar-event-dot ${event.source === "admin" ? "admin-dot" : "teacher-dot"}"></span>${escapeCalendarText(event.title)}</p>`;
    });
    selectedEventsBox.innerHTML = html;
}

function escapeCalendarText(value) {
    const div = document.createElement("div");
    div.textContent = value;
    return div.innerHTML;
}

function renderNoticeCalendar() {
    calendarGrid.innerHTML = "";
    calendarMonth.textContent = calendarDate.toLocaleDateString("en-US", {month:"long", year:"numeric"});

    ["SUN","MON","TUE","WED","THU","FRI","SAT"].forEach(day => {
        const dayEl = document.createElement("div");
        dayEl.className = "notice-calendar-day-name";
        dayEl.textContent = day;
        calendarGrid.appendChild(dayEl);
    });

    const year = calendarDate.getFullYear();
    const month = calendarDate.getMonth();
    const firstDay = new Date(year, month, 1).getDay();
    const totalDays = new Date(year, month + 1, 0).getDate();
    const previousDays = new Date(year, month, 0).getDate();

    for (let i = 0; i < 42; i++) {
        let day = i - firstDay + 1;
        let cellDate;

        if (day <= 0) {
            cellDate = new Date(year, month - 1, previousDays + day);
        } else if (day > totalDays) {
            cellDate = new Date(year, month + 1, day - totalDays);
        } else {
            cellDate = new Date(year, month, day);
        }

        const key = localDateKey(cellDate);
        const cell = document.createElement("button");
        cell.type = "button";
        cell.className = "notice-calendar-date";
        cell.textContent = cellDate.getDate();

        if (cellDate.getMonth() !== month) cell.classList.add("muted");
        if (key === localDateKey(new Date())) cell.classList.add("today");
        if (key === localDateKey(selectedCalendarDate)) cell.classList.add("selected");

        const events = noticeCalendarEvents[key] || [];
        if (events.length) {
            const dots = document.createElement("span");
            dots.className = "calendar-date-dots";
            if (events.some(item => item.source === "admin")) {
                const dot = document.createElement("i");
                dot.className = "admin-dot";
                dots.appendChild(dot);
            }
            if (events.some(item => item.source === "mine")) {
                const dot = document.createElement("i");
                dot.className = "teacher-dot";
                dots.appendChild(dot);
            }
            cell.appendChild(dots);
        }

        cell.addEventListener("click", () => {
            selectedCalendarDate = cellDate;
            calendarDate = new Date(cellDate.getFullYear(), cellDate.getMonth(), 1);
            renderNoticeCalendar();
            showCalendarEvents(key);
        });

        calendarGrid.appendChild(cell);
    }
}

document.getElementById("calendarPrev").addEventListener("click", () => {
    calendarDate.setMonth(calendarDate.getMonth() - 1);
    renderNoticeCalendar();
});
document.getElementById("calendarNext").addEventListener("click", () => {
    calendarDate.setMonth(calendarDate.getMonth() + 1);
    renderNoticeCalendar();
});

renderNoticeCalendar();
showCalendarEvents(localDateKey(selectedCalendarDate));
</script>

</body>
</html>
