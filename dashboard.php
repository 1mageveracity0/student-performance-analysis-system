
<?php

session_start();

require_once "config/database.php";

// Protect the dashboard
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION["user_id"];
$full_name = $_SESSION["full_name"];

// Count courses
$sql = "SELECT COUNT(*) FROM courses WHERE user_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$totalCourses = $stmt->fetchColumn();

// Count all activities belonging to this student
$sql = "SELECT COUNT(*)
        FROM activities a
        JOIN courses c ON a.course_id = c.id
        WHERE c.user_id = ?";

$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$totalActivities = $stmt->fetchColumn();

// Count pending activities
$sql = "SELECT COUNT(*)
        FROM activities a
        JOIN courses c ON a.course_id = c.id
        WHERE c.user_id = ?
        AND a.status = 'Pending'";

$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$pendingActivities = $stmt->fetchColumn();

// Count completed activities
$sql = "SELECT COUNT(*)
        FROM activities a
        JOIN courses c ON a.course_id = c.id
        WHERE c.user_id = ?
        AND a.status = 'Completed'";

$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$completedActivities = $stmt->fetchColumn();

// Count overdue activities
$sql = "SELECT COUNT(*)
        FROM activities a
        JOIN courses c ON a.course_id = c.id
        WHERE c.user_id = ?
        AND a.due_date < CURDATE()
        AND a.status != 'Completed'";

$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$overdueActivities = $stmt->fetchColumn();

// Count upcoming activities within seven days
$sql = "SELECT COUNT(*)
        FROM activities a
        JOIN courses c ON a.course_id = c.id
        WHERE c.user_id = ?
        AND a.due_date >= CURDATE()
        AND a.due_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
        AND a.status != 'Completed'";

$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$upcomingActivities = $stmt->fetchColumn();

// GET UPCOMING ACTIVITIES DUE WITHIN 3 DAYS
$stmt = $pdo->prepare(
    "SELECT a.title, a.activity_type, a.due_date,
            a.priority, c.course_code
     FROM activities a
     INNER JOIN courses c ON a.course_id = c.id
     WHERE c.user_id = ?
       AND a.reminder_enabled = 1
       AND a.status != 'Completed'
       AND a.due_date BETWEEN CURDATE()
       AND DATE_ADD(CURDATE(), INTERVAL 3 DAY)
     ORDER BY a.due_date ASC"
);

$stmt->execute([$user_id]);
$upcoming_reminders = $stmt->fetchAll(PDO::FETCH_ASSOC);


// GET OVERDUE ACTIVITIES
$stmt = $pdo->prepare(
    "SELECT a.title, a.due_date, a.priority,
            c.course_code
     FROM activities a
     INNER JOIN courses c ON a.course_id = c.id
     WHERE c.user_id = ?
       AND a.status != 'Completed'
       AND a.due_date < CURDATE()
     ORDER BY a.due_date ASC"
);

$stmt->execute([$user_id]);
$overdue_reminders = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Dashboard</title>

    <link rel="stylesheet" href="assets/css/style.css">

</head>

<body>

    <div class="dashboard-container">

        
<!-- DASHBOARD HEADER -->

<header class="main-dashboard-header">

    <div class="dashboard-brand">
        <h1>Student Academic Planner</h1>

        <p>
            Welcome, <?php echo htmlspecialchars($full_name); ?>!
        </p>
    </div>

    <nav class="dashboard-nav">

        <a href="dashboard.php" class="nav-link">
            Dashboard
        </a>

        <a href="courses.php" class="nav-link">
            Manage Courses
        </a>

        <a href="activities.php" class="nav-link">
            Manage Activities
        </a>

        <a href="results.php" class="nav-link">Academic Results</a>

        <a href="logout.php" class="nav-logout">
            Logout
        </a>

    </nav>

</header>


        <section class="dashboard-intro">

            <h2>Your Academic Overview</h2>

            <p>
                Keep track of your courses, assignments,
                deadlines and academic progress.
            </p>

        </section>

        
<section class="dashboard-cards">

    <div class="dashboard-card courses-card">
        <span class="card-icon">📚</span>
        <h3>Total Courses</h3>
        <p><?php echo $totalCourses; ?></p>
        <small>Your registered courses</small>
    </div>

    <div class="dashboard-card activities-card">
        <span class="card-icon">📝</span>
        <h3>Total Activities</h3>
        <p><?php echo $totalActivities; ?></p>
        <small>Your academic activities</small>
    </div>

    <div class="dashboard-card pending-card">
        <span class="card-icon">⏳</span>
        <h3>Pending</h3>
        <p><?php echo $pendingActivities; ?></p>
        <small>Activities awaiting completion</small>
    </div>

    <div class="dashboard-card completed-card">
        <span class="card-icon">✅</span>
        <h3>Completed</h3>
        <p><?php echo $completedActivities; ?></p>
        <small>Successfully completed</small>
    </div>

    <div class="dashboard-card overdue-card">
        <span class="card-icon">⚠️</span>
        <h3>Overdue</h3>
        <p><?php echo $overdueActivities; ?></p>
        <small>Past their deadlines</small>
    </div>

    <div class="dashboard-card upcoming-card">
        <span class="card-icon">📅</span>
        <h3>Due Within 7 Days</h3>
        <p><?php echo $upcomingActivities; ?></p>
        <small>Upcoming deadlines</small>
    </div>

</section>

            
<!-- DEADLINE REMINDERS -->

<div class="form-container">

    <h2>🔔 Upcoming Deadlines</h2>

    <?php if (count($upcoming_reminders) > 0): ?>

        <?php foreach ($upcoming_reminders as $reminder): ?>

            <p>
                <strong>
                    <?php echo htmlspecialchars($reminder["title"]); ?>
                </strong>

                - <?php echo htmlspecialchars($reminder["course_code"]); ?>

                | Due:
                <?php echo htmlspecialchars($reminder["due_date"]); ?>

                | Priority:
                <?php echo htmlspecialchars($reminder["priority"]); ?>
            </p>

        <?php endforeach; ?>

    <?php else: ?>

        <p>No upcoming deadlines within the next 3 days.</p>

    <?php endif; ?>

</div>


<div class="form-container">

    <h2>⚠️ Overdue Activities</h2>

    <?php if (count($overdue_reminders) > 0): ?>

        <?php foreach ($overdue_reminders as $reminder): ?>

            <p>
                <strong>
                    <?php echo htmlspecialchars($reminder["title"]); ?>
                </strong>

                - <?php echo htmlspecialchars($reminder["course_code"]); ?>

                | Deadline passed:
                <?php echo htmlspecialchars($reminder["due_date"]); ?>

                | Priority:
                <?php echo htmlspecialchars($reminder["priority"]); ?>
            </p>

        <?php endforeach; ?>

    <?php else: ?>

        <p>Great! You have no overdue activities.</p>

    <?php endif; ?>

</div>


        </section>

        <section class="dashboard-message">

            <h2>Stay Organized!</h2>

            <p>
                Manage your academic activities, monitor your progress
                and stay ahead of your deadlines.
            </p>

        </section>

    </div>

</body>
</html>

