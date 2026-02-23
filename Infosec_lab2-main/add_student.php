<?php
// ─── Secure Session Configuration ────────────────────────────────────────────
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Strict');
ini_set('session.use_strict_mode', 1);

session_start();
include("db.php");

// SECURITY FIX #15: Access control – unauthenticated users cannot add students.
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$errors = [];

if (isset($_POST['add'])) {

    // SECURITY FIX #16: CSRF verification.
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request token.';
    } else {
        // SECURITY FIX #17: Input validation – trim, check empty, max-length, format.
        $student_id = trim($_POST['student_id'] ?? '');
        $fullname   = trim($_POST['fullname']   ?? '');
        $email      = trim($_POST['email']      ?? '');
        $course_id  = (int)($_POST['course_id'] ?? 0);

        if ($student_id === '')  $errors[] = 'Student ID is required.';
        if (strlen($student_id) > 50) $errors[] = 'Student ID too long (max 50).';

        if ($fullname === '') $errors[] = 'Full Name is required.';
        if (strlen($fullname) > 100) $errors[] = 'Full Name too long (max 100).';

        if ($email === '') {
            $errors[] = 'Email is required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Email address is not valid.';
        } elseif (strlen($email) > 100) {
            $errors[] = 'Email too long (max 100).';
        }

        if ($course_id <= 0) $errors[] = 'Please select a course.';

        if (empty($errors)) {
            // SECURITY FIX #18: Prepared statement – no SQL injection possible.
            $stmt = $pdo->prepare(
                "INSERT INTO students (student_id, fullname, email, course_id)
                 VALUES (?, ?, ?, ?)"
            );
            $stmt->execute([$student_id, $fullname, $email, $course_id]);
            header("Location: dashboard.php");
            exit();
        }
    }
}

// Fetch available courses for the dropdown
$courses = $pdo->query("SELECT id, course_code, course_name FROM courses ORDER BY course_name")
               ->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Student</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<h2>Add Student</h2>

<a href="dashboard.php">&larr; Back to Dashboard</a>

<?php if (!empty($errors)): ?>
    <ul class="error">
        <?php foreach ($errors as $err): ?>
            <!-- SECURITY FIX #19: htmlspecialchars on all echoed values to prevent XSS. -->
            <li><?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<form method="POST" action="add_student.php">
    <input type="hidden" name="csrf_token"
           value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

    Student ID: <input type="text" name="student_id" maxlength="50"
                       value="<?php echo htmlspecialchars($_POST['student_id'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"><br>

    Full Name:  <input type="text" name="fullname" maxlength="100"
                       value="<?php echo htmlspecialchars($_POST['fullname'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"><br>

    Email:      <input type="email" name="email" maxlength="100"
                       value="<?php echo htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"><br>

    <!-- SECURITY FIX #20: Normalized DB – course chosen from courses table (FK),
         eliminating redundant course_description stored per student. -->
    Course:
    <select name="course_id">
        <option value="">-- Select Course --</option>
        <?php foreach ($courses as $c): ?>
            <option value="<?php echo htmlspecialchars($c['id'], ENT_QUOTES, 'UTF-8'); ?>"
                <?php echo (isset($_POST['course_id']) && $_POST['course_id'] == $c['id']) ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($c['course_code'] . ' – ' . $c['course_name'], ENT_QUOTES, 'UTF-8'); ?>
            </option>
        <?php endforeach; ?>
    </select><br>

    <button name="add" type="submit">Add Student</button>
</form>

</body>
</html>
