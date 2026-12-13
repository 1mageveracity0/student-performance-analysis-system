
<?php
session_start();

require_once "config/database.php";

// Only logged-in students can access this page
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION["user_id"];

$message = "";
$message_type = "";

// ADD A NEW ACTIVITY
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_activity"])) {

    $course_id = (int) $_POST["course_id"];
    $title = trim($_POST["title"]);
    $description = trim($_POST["description"]);
    $activity_type = $_POST["activity_type"];
    $due_date = !empty($_POST["due_date"]) ? $_POST["due_date"] : null;
    $priority = $_POST["priority"];

    $allowed_types = ["Assignment", "CAT/Test", "Project", "Study Activity"];
    $allowed_priorities = ["High", "Medium", "Low"];

    // Confirm that the selected course belongs to this student
    $check = $pdo->prepare(
        "SELECT id FROM courses WHERE id = ? AND user_id = ?"
    );
    $check->execute([$course_id, $user_id]);

    if (!$check->fetch()) {
        $message = "Please select a valid course.";
        $message_type = "error";

    } elseif ($title === "") {
        $message = "Please enter an activity title.";
        $message_type = "error";

    } elseif (!in_array($activity_type, $allowed_types, true)) {
        $message = "Please select a valid activity type.";
        $message_type = "error";

    } elseif (!in_array($priority, $allowed_priorities, true)) {
        $message = "Please select a valid priority.";
        $message_type = "error";

    } else {
        $stmt = $pdo->prepare(
            "INSERT INTO activities
            (course_id, title, description, activity_type, due_date, priority)
            VALUES (?, ?, ?, ?, ?, ?)"
        );

        $stmt->execute([
            $course_id,
            $title,
            $description,
            $activity_type,
            $due_date,
            $priority
        ]);

        $message = "Activity added successfully!";
        $message_type = "success";
    }
}

// UPDATE ACTIVITY STATUS
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_status"])) {

    $activity_id = (int) $_POST["activity_id"];
    $new_status = $_POST["status"];

    $allowed_statuses = ["Pending", "In Progress", "Completed"];

    if (in_array($new_status, $allowed_statuses, true)) {

        $stmt = $pdo->prepare(
            "UPDATE activities a
             INNER JOIN courses c ON a.course_id = c.id
             SET a.status = ?
             WHERE a.id = ? AND c.user_id = ?"
        );

        $stmt->execute([$new_status, $activity_id, $user_id]);

        $message = "Activity status updated.";
        $message_type = "success";

    } else {
        $message = "Invalid activity status.";
        $message_type = "error";
    }
}

// EDIT / UPDATE ACTIVITY
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_activity"])) {

    $activity_id = (int) $_POST["activity_id"];
    $course_id = (int) $_POST["course_id"];
    $title = trim($_POST["title"]);
    $description = trim($_POST["description"]);
    $activity_type = $_POST["activity_type"];
    $due_date = !empty($_POST["due_date"]) ? $_POST["due_date"] : null;
    $priority = $_POST["priority"];

    $allowed_types = ["Assignment", "CAT/Test", "Project", "Study Activity"];
    $allowed_priorities = ["High", "Medium", "Low"];

    // Check that the selected course belongs to this student
    $check = $pdo->prepare(
        "SELECT id FROM courses WHERE id = ? AND user_id = ?"
    );
    $check->execute([$course_id, $user_id]);

    if (!$check->fetch()) {
        $message = "Please select a valid course.";
        $message_type = "error";

    } elseif ($title === "") {
        $message = "Activity title cannot be empty.";
        $message_type = "error";

    } elseif (!in_array($activity_type, $allowed_types, true)) {
        $message = "Please select a valid activity type.";
        $message_type = "error";

    } elseif (!in_array($priority, $allowed_priorities, true)) {
        $message = "Please select a valid priority.";
        $message_type = "error";

    } else {
        $stmt = $pdo->prepare(
            "UPDATE activities a
             INNER JOIN courses c ON a.course_id = c.id
             SET a.course_id = ?,
                 a.title = ?,
                 a.description = ?,
                 a.activity_type = ?,
                 a.due_date = ?,
                 a.priority = ?
             WHERE a.id = ? AND c.user_id = ?"
        );

        $stmt->execute([
            $course_id,
            $title,
            $description,
            $activity_type,
            $due_date,
            $priority,
            $activity_id,
            $user_id
        ]);

        if ($stmt->rowCount() > 0) {
            $message = "Activity updated successfully!";
            $message_type = "success";
        } else {
            $message = "No changes made, or activity not found.";
            $message_type = "error";
        }
    }
} 

// DELETE ACTIVITY
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_activity"])) {

    $activity_id = (int) $_POST["activity_id"];

    $stmt = $pdo->prepare(
        "DELETE a FROM activities a
         INNER JOIN courses c ON a.course_id = c.id
         WHERE a.id = ? AND c.user_id = ?"
    );

    $stmt->execute([$activity_id, $user_id]);

    if ($stmt->rowCount() > 0) {
        $message = "Activity deleted successfully.";
        $message_type = "success";
    } else {
        $message = "Activity not found.";
        $message_type = "error";
    }
}

// GET THIS STUDENT'S COURSES
$stmt = $pdo->prepare(
    "SELECT id, course_code, course_name
     FROM courses
     WHERE user_id = ?
     ORDER BY course_code"
);
$stmt->execute([$user_id]);
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// GET ACTIVITY SELECTED FOR EDITING
$editActivity = null;

if (isset($_GET["edit"]) && ctype_digit($_GET["edit"])) {

    $edit_id = (int) $_GET["edit"];

    $stmt = $pdo->prepare(
        "SELECT a.*
         FROM activities a
         INNER JOIN courses c ON a.course_id = c.id
         WHERE a.id = ? AND c.user_id = ?"
    );

    $stmt->execute([$edit_id, $user_id]);

    $editActivity = $stmt->fetch(PDO::FETCH_ASSOC);
}


// ACTIVITY FILTERS

$filter_course = $_GET["course_id"] ?? "";
$filter_type = $_GET["activity_type"] ?? "";
$filter_priority = $_GET["priority"] ?? "";
$filter_status = $_GET["status"] ?? "";

// Allowed filter values
$allowed_types = ["Assignment", "CAT/Test", "Project", "Study Activity"];
$allowed_priorities = ["High", "Medium", "Low"];
$allowed_statuses = ["Pending", "In Progress", "Completed", "Overdue"];

// Start with the logged-in student's activities only
$sql = "SELECT a.*, c.course_code, c.course_name,
        CASE
            WHEN a.due_date < CURDATE()
                 AND a.status != 'Completed'
            THEN 'Overdue'
            ELSE a.status
        END AS display_status
        FROM activities a
        INNER JOIN courses c ON a.course_id = c.id
        WHERE c.user_id = ?";

$params = [$user_id];

// Filter by course
if ($filter_course !== "" && ctype_digit($filter_course) && (int)$filter_course > 0) {
    $sql .= " AND c.id = ?";
    $params[] = (int)$filter_course;
} else {
    $filter_course = "";
}

// Filter by activity type
if (in_array($filter_type, $allowed_types, true)) {
    $sql .= " AND a.activity_type = ?";
    $params[] = $filter_type;
} else {
    $filter_type = "";
}

// Filter by priority
if (in_array($filter_priority, $allowed_priorities, true)) {
    $sql .= " AND a.priority = ?";
    $params[] = $filter_priority;
} else {
    $filter_priority = "";
}

// Filter by status
if ($filter_status === "Overdue") {
    $sql .= " AND a.due_date < CURDATE()
              AND a.status != 'Completed'";
} elseif (in_array($filter_status, ["Pending", "In Progress", "Completed"], true)) {
    $sql .= " AND a.status = ?";
    $params[] = $filter_status;
} else {
    $filter_status = "";
}

// Arrange activities by deadline
$sql .= " ORDER BY
          CASE WHEN a.due_date IS NULL THEN 1 ELSE 0 END,
          a.due_date ASC";

// Execute the query
$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Activities</title>

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<div class="dashboard-container">

    <div class="dashboard-header">
        <div>
            <h1>Manage Activities</h1>
            <p>Add and track your academic activities.</p>
        </div>

        <a href="dashboard.php" class="logout-btn">
            Back to Dashboard
        </a>
    </div>

    <?php if (!empty($message)): ?>
        <p class="<?php echo $message_type; ?>">
            <?php echo htmlspecialchars($message); ?>
        </p>
    <?php endif; ?>

    <div class="form-container">

        <h2>Add a New Activity</h2>

        <?php if (count($courses) > 0): ?>

            <form method="POST" action="">

                <label>Course</label>
                <select name="course_id" required>
                    <option value="">Select a course</option>

                    <?php foreach ($courses as $course): ?>
                        <option value="<?php echo $course["id"]; ?>">
                            <?php echo htmlspecialchars(
                                $course["course_code"] . " - " .
                                $course["course_name"]
                            ); ?>
                        </option>
                    <?php endforeach; ?>

                </select>

                <label>Activity Title</label>
                <input
                    type="text"
                    name="title"
                    placeholder="e.g. Database Assignment 1"
                    required
                >

                <label>Description</label>
                <textarea
                    name="description"
                    rows="3"
                    placeholder="Enter activity details..."
                ></textarea>

                <label>Activity Type</label>
                <select name="activity_type" required>
                    <option value="">Select activity type</option>
                    <option value="Assignment">Assignment</option>
                    <option value="CAT/Test">CAT / Test</option>
                    <option value="Project">Project</option>
                    <option value="Study Activity">Study Activity</option>
                </select>

                <label>Due Date</label>
                <input type="date" name="due_date">

                <label>Priority</label>
                <select name="priority" required>
                    <option value="High">High</option>
                    <option value="Medium" selected>Medium</option>
                    <option value="Low">Low</option>
                </select>

                <button type="submit" name="add_activity">
                    Add Activity
                </button>

            </form>

        <?php else: ?>

            <p>You need to add a course before creating an activity.</p>
            <a href="courses.php">Go to Manage Courses</a>

        <?php endif; ?>

    </div>

    <?php if ($editActivity): ?>

    <div class="form-container">

        <h2>Edit Activity</h2>

        <form method="POST" action="activities.php">

            <input
                type="hidden"
                name="activity_id"
                value="<?php echo $editActivity["id"]; ?>"
            >

            <label>Course</label>
            <select name="course_id" required>
                <?php foreach ($courses as $course): ?>
                    <option
                        value="<?php echo $course["id"]; ?>"
                        <?php if ($editActivity["course_id"] == $course["id"]) echo "selected"; ?>
                    >
                        <?php echo htmlspecialchars(
                            $course["course_code"] . " - " .
                            $course["course_name"]
                        ); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Activity Title</label>
            <input
                type="text"
                name="title"
                value="<?php echo htmlspecialchars($editActivity["title"]); ?>"
                required
            >

            <label>Description</label>
            <textarea name="description" rows="3"><?php
                echo htmlspecialchars($editActivity["description"] ?? "");
            ?></textarea>

            <label>Activity Type</label>
            <select name="activity_type" required>
                <?php foreach ($allowed_types as $type): ?>
                    <option
                        value="<?php echo htmlspecialchars($type); ?>"
                        <?php if ($editActivity["activity_type"] === $type) echo "selected"; ?>
                    >
                        <?php echo htmlspecialchars($type); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Due Date</label>
            <input
                type="date"
                name="due_date"
                value="<?php echo htmlspecialchars($editActivity["due_date"] ?? ""); ?>"
            >

            <label>Priority</label>
            <select name="priority" required>
                <?php foreach ($allowed_priorities as $priority): ?>
                    <option
                        value="<?php echo htmlspecialchars($priority); ?>"
                        <?php if ($editActivity["priority"] === $priority) echo "selected"; ?>
                    >
                        <?php echo htmlspecialchars($priority); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit" name="update_activity">
                Save Changes
            </button>

            <a href="activities.php">Cancel</a>

        </form>

    </div>

<?php endif; ?>

    <div class="form-container">

        <h2>My Academic Activities</h2>


<!-- ACTIVITY FILTER FORM -->

<form method="GET" action="activities.php" class="filter-form">

    <h3>Filter Your Activities</h3>

    <div class="filter-group">
        <label>Course</label>

        <select name="course_id">
            <option value="">All Courses</option>

            <?php foreach ($courses as $course): ?>
                <option
                    value="<?php echo $course["id"]; ?>"
                    <?php if ($filter_course == $course["id"]) echo "selected"; ?>
                >
                    <?php echo htmlspecialchars($course["course_code"]); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="filter-group">
        <label>Activity Type</label>

        <select name="activity_type">
            <option value="">All Types</option>

            <?php foreach ($allowed_types as $type): ?>
                <option
                    value="<?php echo htmlspecialchars($type); ?>"
                    <?php if ($filter_type === $type) echo "selected"; ?>
                >
                    <?php echo htmlspecialchars($type); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="filter-group">
        <label>Priority</label>

        <select name="priority">
            <option value="">All Priorities</option>

            <?php foreach ($allowed_priorities as $priority): ?>
                <option
                    value="<?php echo htmlspecialchars($priority); ?>"
                    <?php if ($filter_priority === $priority) echo "selected"; ?>
                >
                    <?php echo htmlspecialchars($priority); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="filter-group">
        <label>Status</label>

        <select name="status">
            <option value="">All Statuses</option>

            <?php foreach ($allowed_statuses as $status): ?>
                <option
                    value="<?php echo htmlspecialchars($status); ?>"
                    <?php if ($filter_status === $status) echo "selected"; ?>
                >
                    <?php echo htmlspecialchars($status); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="filter-buttons">
        <button type="submit">Apply Filters</button>
        <a href="activities.php">Clear Filters</a>
    </div>

</form>




        <?php if (count($activities) > 0): ?>

            <table>
                <tr>
                    <th>Title</th>
                    <th>Course</th>
                    <th>Type</th>
                    <th>Due Date</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>

                <?php foreach ($activities as $activity): ?>

                    <tr>
                        <td>
                            <?php echo htmlspecialchars($activity["title"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($activity["course_code"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($activity["activity_type"]); ?>
                        </td>

                        <td>
                            <?php
                            echo $activity["due_date"]
                                ? htmlspecialchars($activity["due_date"])
                                : "Not set";
                            ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($activity["priority"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($activity["display_status"]); ?>
                        </td>

                        <td>
                            <a href="activities.php?edit=<?php echo $activity["id"]; ?>">
    Edit
</a>
                            <form method="POST" action="" class="activity-action-form">

                                <input
                                    type="hidden"
                                    name="activity_id"
                                    value="<?php echo $activity["id"]; ?>"
                                >

                                <select name="status">
                                    <option value="Pending"
                                        <?php if ($activity["status"] === "Pending") echo "selected"; ?>>
                                        Pending
                                    </option>

                                    <option value="In Progress"
                                        <?php if ($activity["status"] === "In Progress") echo "selected"; ?>>
                                        In Progress
                                    </option>

                                    <option value="Completed"
                                        <?php if ($activity["status"] === "Completed") echo "selected"; ?>>
                                        Completed
                                    </option>
                                </select>

                                <button type="submit" name="update_status">
                                    Update
                                </button>

                            </form>

                            <form method="POST" action="" class="activity-action-form">

                                <input
                                    type="hidden"
                                    name="activity_id"
                                    value="<?php echo $activity["id"]; ?>"
                                >

                                <button
                                    type="submit"
                                    name="delete_activity"
                                    class="delete-btn"
                                    onclick="return confirm('Delete this activity?');"
                                >
                                    Delete
                                </button>

                            </form>
                        </td>
                    </tr>

                <?php endforeach; ?>

            </table>

        <?php else: ?>

            <p>You have not added any activities yet.</p>

        <?php endif; ?>

    </div>

</div>

</body>
</html>
