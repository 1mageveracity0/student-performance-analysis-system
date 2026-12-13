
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

        <header class="dashboard-header">

            <div>
                <h1>Student Academic Planner</h1>
                <p>Welcome, <?php echo htmlspecialchars($full_name); ?>!</p>
            </div>

            <a href="logout.php" class="logout-button">Logout</a>
            <a href="courses.php">Manage Courses</a>
            <a href="activities.php">Manage Activities</a>

        </header>

        <section class="dashboard-intro">

            <h2>Your Academic Overview</h2>

            <p>
                Keep track of your courses, assignments,
                deadlines and academic progress.
            </p>

        </section>

        <section class="dashboard-cards">

            <div class="dashboard-card">
                <h3>Total Courses</h3>
                <p><?php echo $totalCourses; ?></p>
            </div>

            <div class="dashboard-card">
                <h3>Total Activities</h3>
                <p><?php echo $totalActivities; ?></p>
            </div>

            <div class="dashboard-card">
                <h3>Pending</h3>
                <p><?php echo $pendingActivities; ?></p>
            </div>

            <div class="dashboard-card">
                <h3>Completed</h3>
                <p><?php echo $completedActivities; ?></p>
            </div>

            <div class="dashboard-card">
                <h3>Overdue</h3>
                <p><?php echo $overdueActivities; ?></p>
            </div>

            <div class="dashboard-card">
                <h3>Due Within 7 Days</h3>
                <p><?php echo $upcomingActivities; ?></p>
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
