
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

// GET THIS STUDENT'S COURSES
$stmt = $pdo->prepare(
    "SELECT id, course_code, course_name
     FROM courses
     WHERE user_id = ?
     ORDER BY course_code"
);
$stmt->execute([$user_id]);
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// GET A RESULT TO EDIT
$edit_result = null;

if (isset($_GET["edit"])) {

    $result_id = (int) $_GET["edit"];

    $stmt = $pdo->prepare(
        "SELECT r.*
         FROM academic_results r
         INNER JOIN courses c ON r.course_id = c.id
         WHERE r.id = ? AND c.user_id = ?"
    );

    $stmt->execute([$result_id, $user_id]);
    $edit_result = $stmt->fetch(PDO::FETCH_ASSOC);
}

// DELETE AN ACADEMIC RESULT
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_result"])) {

    $result_id = (int) $_POST["result_id"];

    // Confirm that this result belongs to the logged-in student
    $check = $pdo->prepare(
        "SELECT r.id
         FROM academic_results r
         INNER JOIN courses c ON r.course_id = c.id
         WHERE r.id = ? AND c.user_id = ?"
    );

    $check->execute([$result_id, $user_id]);

    if ($check->fetch()) {

        $stmt = $pdo->prepare(
            "DELETE FROM academic_results
             WHERE id = ?"
        );

        $stmt->execute([$result_id]);

        $message = "Academic result deleted successfully!";
        $message_type = "success";

    } else {

        $message = "Result not found or you do not have permission to delete it.";
        $message_type = "error";
    }
}

// UPDATE AN EXISTING ACADEMIC RESULT
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_result"])) {

    $result_id = (int) $_POST["result_id"];
    $course_id = (int) $_POST["course_id"];
    $assessment_name = trim($_POST["assessment_name"]);
    $assessment_type = $_POST["assessment_type"];
    $marks_obtained = $_POST["marks_obtained"];
    $total_marks = $_POST["total_marks"];
    $assessment_date = !empty($_POST["assessment_date"])
        ? $_POST["assessment_date"]
        : null;

    $allowed_types = ["CAT", "Assignment", "Exam", "Project", "Other"];

    // Confirm that this result belongs to the logged-in student
    $check = $pdo->prepare(
        "SELECT r.id
         FROM academic_results r
         INNER JOIN courses c ON r.course_id = c.id
         WHERE r.id = ? AND c.user_id = ?"
    );

    $check->execute([$result_id, $user_id]);

    // Confirm that the selected course belongs to the student
    $course_check = $pdo->prepare(
        "SELECT id FROM courses WHERE id = ? AND user_id = ?"
    );

    $course_check->execute([$course_id, $user_id]);

    if (!$check->fetch()) {
        $message = "Result not found.";
        $message_type = "error";

    } elseif (!$course_check->fetch()) {
        $message = "Please select a valid course.";
        $message_type = "error";

    } elseif ($assessment_name === "") {
        $message = "Please enter an assessment name.";
        $message_type = "error";

    } elseif (!in_array($assessment_type, $allowed_types, true)) {
        $message = "Please select a valid assessment type.";
        $message_type = "error";

    } elseif (
        !is_numeric($marks_obtained) ||
        !is_numeric($total_marks) ||
        $marks_obtained < 0 ||
        $total_marks <= 0 ||
        $marks_obtained > $total_marks
    ) {
        $message = "Please enter valid marks. Obtained marks cannot exceed total marks.";
        $message_type = "error";

    } else {

        $stmt = $pdo->prepare(
            "UPDATE academic_results
             SET course_id = ?,
                 assessment_name = ?,
                 assessment_type = ?,
                 marks_obtained = ?,
                 total_marks = ?,
                 assessment_date = ?
             WHERE id = ?"
        );

        $stmt->execute([
            $course_id,
            $assessment_name,
            $assessment_type,
            $marks_obtained,
            $total_marks,
            $assessment_date,
            $result_id
        ]);

        $message = "Academic result updated successfully!";
        $message_type = "success";

        $edit_result = null;
    }
}

// ADD A NEW ACADEMIC RESULT
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_result"])) {

    $course_id = (int) $_POST["course_id"];
    $assessment_name = trim($_POST["assessment_name"]);
    $assessment_type = $_POST["assessment_type"];
    $marks_obtained = $_POST["marks_obtained"];
    $total_marks = $_POST["total_marks"];
    $assessment_date = !empty($_POST["assessment_date"])
        ? $_POST["assessment_date"]
        : null;

    $allowed_types = ["CAT", "Assignment", "Exam", "Project", "Other"];

    // Check course ownership
    $check = $pdo->prepare(
        "SELECT id FROM courses WHERE id = ? AND user_id = ?"
    );
    $check->execute([$course_id, $user_id]);

    if (!$check->fetch()) {
        $message = "Please select a valid course.";
        $message_type = "error";

    } elseif ($assessment_name === "") {
        $message = "Please enter an assessment name.";
        $message_type = "error";

    } elseif (!in_array($assessment_type, $allowed_types, true)) {
        $message = "Please select a valid assessment type.";
        $message_type = "error";

    } elseif (
        !is_numeric($marks_obtained) ||
        !is_numeric($total_marks) ||
        $marks_obtained < 0 ||
        $total_marks <= 0 ||
        $marks_obtained > $total_marks
    ) {
        $message = "Please enter valid marks. Obtained marks cannot exceed total marks.";
        $message_type = "error";

    } else {

        $stmt = $pdo->prepare(
            "INSERT INTO academic_results
            (course_id, assessment_name, assessment_type,
             marks_obtained, total_marks, assessment_date)
            VALUES (?, ?, ?, ?, ?, ?)"
        );

        $stmt->execute([
            $course_id,
            $assessment_name,
            $assessment_type,
            $marks_obtained,
            $total_marks,
            $assessment_date
        ]);

        $message = "Academic result saved successfully!";
        $message_type = "success";
    }
}


// GET THIS STUDENT'S RESULTS
$stmt = $pdo->prepare(
    "SELECT r.*, c.course_code, c.course_name
     FROM academic_results r
     INNER JOIN courses c ON r.course_id = c.id
     WHERE c.user_id = ?
     ORDER BY r.assessment_date DESC, r.id DESC"
);
$stmt->execute([$user_id]);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Academic Results</title>

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<div class="dashboard-container">

    <div class="dashboard-header">
        <div>
            <h1>Academic Results</h1>
            <p>Record and track your academic performance.</p>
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

    <?php if ($edit_result): ?>

    <div class="form-container">

        <h2>Edit Academic Result</h2>

        <form method="POST" action="results.php">

            <input
                type="hidden"
                name="result_id"
                value="<?php echo $edit_result["id"]; ?>"
            >

            <label>Course</label>

            <select name="course_id" required>
                <?php foreach ($courses as $course): ?>
                    <option
                        value="<?php echo $course["id"]; ?>"
                        <?php echo $course["id"] == $edit_result["course_id"] ? "selected" : ""; ?>
                    >
                        <?php echo htmlspecialchars(
                            $course["course_code"] . " - " .
                            $course["course_name"]
                        ); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Assessment Name</label>

            <input
                type="text"
                name="assessment_name"
                value="<?php echo htmlspecialchars($edit_result["assessment_name"]); ?>"
                required
            >

            <label>Assessment Type</label>

            <select name="assessment_type" required>
                <?php
                $types = ["CAT", "Assignment", "Exam", "Project", "Other"];

                foreach ($types as $type):
                ?>
                    <option
                        value="<?php echo $type; ?>"
                        <?php echo $type === $edit_result["assessment_type"] ? "selected" : ""; ?>
                    >
                        <?php echo $type; ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Marks Obtained</label>

            <input
                type="number"
                name="marks_obtained"
                min="0"
                step="0.01"
                value="<?php echo htmlspecialchars($edit_result["marks_obtained"]); ?>"
                required
            >

            <label>Total Possible Marks</label>

            <input
                type="number"
                name="total_marks"
                min="0.01"
                step="0.01"
                value="<?php echo htmlspecialchars($edit_result["total_marks"]); ?>"
                required
            >

            <label>Assessment Date</label>

            <input
                type="date"
                name="assessment_date"
                value="<?php echo htmlspecialchars($edit_result["assessment_date"] ?? ""); ?>"
            >

            <button type="submit" name="update_result">
                Update Result
            </button>

            <a href="results.php">Cancel</a>

        </form>

    </div>

<?php endif; ?>


    <div class="form-container">

        <h2>Record a New Result</h2>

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


                <label>Assessment Name</label>

                <input
                    type="text"
                    name="assessment_name"
                    placeholder="e.g. Database CAT 1"
                    required
                >


                <label>Assessment Type</label>

                <select name="assessment_type" required>
                    <option value="">Select assessment type</option>
                    <option value="CAT">CAT</option>
                    <option value="Assignment">Assignment</option>
                    <option value="Exam">Exam</option>
                    <option value="Project">Project</option>
                    <option value="Other">Other</option>
                </select>


                <label>Marks Obtained</label>

                <input
                    type="number"
                    name="marks_obtained"
                    min="0"
                    step="0.01"
                    placeholder="e.g. 18"
                    required
                >


                <label>Total Possible Marks</label>

                <input
                    type="number"
                    name="total_marks"
                    min="0.01"
                    step="0.01"
                    placeholder="e.g. 20"
                    required
                >


                <label>Assessment Date</label>

                <input
                    type="date"
                    name="assessment_date"
                >


                <button type="submit" name="add_result">
                    Save Result
                </button>

            </form>

        <?php else: ?>

            <p>You need to add a course before recording results.</p>

            <a href="courses.php">Go to Manage Courses</a>

        <?php endif; ?>

    </div>


    <div class="form-container">

        <h2>My Academic Results</h2>

        <?php if (count($results) > 0): ?>

            <table>

                <tr>
                    <th>Assessment</th>
                    <th>Course</th>
                    <th>Type</th>
                    <th>Marks</th>
                    <th>Percentage</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>

                <?php foreach ($results as $result): ?>

                    <tr>

                        <td>
                            <?php echo htmlspecialchars($result["assessment_name"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($result["course_code"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($result["assessment_type"]); ?>
                        </td>

                        <td>
                            <?php
                            echo htmlspecialchars($result["marks_obtained"]) .
                                 " / " .
                                 htmlspecialchars($result["total_marks"]);
                            ?>
                        </td>

                        <td>
                            <?php
                            $percentage = (
                                $result["marks_obtained"] /
                                $result["total_marks"]
                            ) * 100;

                            echo number_format($percentage, 2) . "%";
                            ?>
                        </td>

                        <td>
                            <?php
                            echo $result["assessment_date"]
                                ? htmlspecialchars($result["assessment_date"])
                                : "Not set";
                            ?>
                        </td>

                        <td>

    <a href="results.php?edit=<?php echo $result["id"]; ?>">
        Edit
    </a>

    <form method="POST" action="results.php"
          onsubmit="return confirm('Are you sure you want to delete this result?');">

        <input
            type="hidden"
            name="result_id"
            value="<?php echo $result["id"]; ?>"
        >

        <button type="submit" name="delete_result">
            Delete
        </button>

    </form>

</td>

                    </tr>

                <?php endforeach; ?>

            </table>

        <?php else: ?>

            <p>You have not recorded any academic results yet.</p>

        <?php endif; ?>

    </div>

</div>

</body>
</html>
