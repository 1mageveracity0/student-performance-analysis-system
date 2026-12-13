
<?php
session_start();

require_once "config/database.php";

// Make sure the student is logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION["user_id"];

$message = "";
$message_type = "";

// ADD A COURSE
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_course"])) {

    $course_code = trim($_POST["course_code"]);
    $course_name = trim($_POST["course_name"]);

    if (empty($course_code) || empty($course_name)) {
        $message = "Please fill in all course details.";
        $message_type = "error";

    } else {
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO courses (user_id, course_code, course_name)
                 VALUES (?, ?, ?)"
            );

            $stmt->execute([$user_id, $course_code, $course_name]);

            $message = "Course added successfully!";
            $message_type = "success";

        } catch (PDOException $e) {
            if ($e->getCode() == "23000") {
                $message = "You have already added this course code.";
            } else {
                $message = "Something went wrong. Please try again.";
            }

            $message_type = "error";
        }
    }
}

// DELETE A COURSE
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_course"])) {

    $course_id = (int) $_POST["course_id"];

    // Check whether the course has activities
    $check = $pdo->prepare(
        "SELECT COUNT(*) FROM activities WHERE course_id = ?"
    );
    $check->execute([$course_id]);

    $activity_count = $check->fetchColumn();

    if ($activity_count > 0) {
        $message = "This course has activities. Delete its activities before deleting the course.";
        $message_type = "error";

    } else {
        $stmt = $pdo->prepare(
            "DELETE FROM courses WHERE id = ? AND user_id = ?"
        );

        $stmt->execute([$course_id, $user_id]);

        if ($stmt->rowCount() > 0) {
            $message = "Course deleted successfully!";
            $message_type = "success";
        } else {
            $message = "Course not found.";
            $message_type = "error";
        }
    }
}

// GET THE STUDENT'S COURSES
$stmt = $pdo->prepare(
    "SELECT * FROM courses WHERE user_id = ? ORDER BY created_at DESC"
);

$stmt->execute([$user_id]);
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Courses</title>

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<div class="dashboard-container">

    <div class="dashboard-header">
        <div>
            <h1>Manage Courses</h1>
            <p>Add and manage your academic courses.</p>
        </div>

        <a href="dashboard.php" class="logout-btn">Back to Dashboard</a>
    </div>

    <?php if (!empty($message)): ?>
        <p class="<?php echo $message_type; ?>">
            <?php echo htmlspecialchars($message); ?>
        </p>
    <?php endif; ?>

    <div class="form-container">

        <h2>Add a New Course</h2>

        <form method="POST" action="">

            <label>Course Code</label>
            <input
                type="text"
                name="course_code"
                placeholder="e.g. BIT225"
                required
            >

            <label>Course Name</label>
            <input
                type="text"
                name="course_name"
                placeholder="e.g. Database Management Systems"
                required
            >

            <button type="submit" name="add_course">
                Add Course
            </button>

        </form>

    </div>

    <div class="form-container">

        <h2>My Courses</h2>

        <?php if (count($courses) > 0): ?>

            <table>
                <tr>
                    <th>Course Code</th>
                    <th>Course Name</th>
                    <th>Action</th>
                </tr>

                <?php foreach ($courses as $course): ?>

                    <tr>
                        <td>
                            <?php echo htmlspecialchars($course["course_code"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($course["course_name"]); ?>
                        </td>

                        <td>
                            <form method="POST" action="">
                                <input
                                    type="hidden"
                                    name="course_id"
                                    value="<?php echo $course["id"]; ?>"
                                >

                                <button
                                    type="submit"
                                    name="delete_course"
                                    class="delete-btn"
                                    onclick="return confirm('Are you sure you want to delete this course?');"
                                >
                                    Delete
                                </button>
                            </form>
                        </td>
                    </tr>

                <?php endforeach; ?>

            </table>

        <?php else: ?>

            <p>You have not added any courses yet.</p>

        <?php endif; ?>

    </div>

</div>

</body>
</html>
