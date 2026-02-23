<?php
// ─── Secure Session Configuration ────────────────────────────────────────────
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Strict');
ini_set('session.use_strict_mode', 1);

session_start();
include("db.php");

// SECURITY FIX #11: Proper access control – check user_id, not just any session key.
//                   The original only checked isset($_SESSION['user']), which could be
//                   accidentally set for any reason.
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// ─── CSRF Token ───────────────────────────────────────────────────────────────
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// SECURITY FIX #12: Use prepared statement instead of bare query.
$stmt = $pdo->prepare(
    "SELECT s.id, s.student_id, s.fullname, s.email, c.course_name
     FROM students s
     JOIN courses c ON s.course_id = c.id
     ORDER BY s.id"
);
$stmt->execute();
$students = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<!-- SECURITY FIX #13: All dynamic output escaped with htmlspecialchars to prevent XSS.
     The original echoed raw $_SESSION['user'] and raw DB values. -->
<h2>Welcome <?php echo htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8'); ?></h2>

<a href="add_student.php">Add Student</a> |
<a href="backup.php">Backup</a> |
<a href="logout.php">Logout</a>

<h3>Student List</h3>

<table border="1">
<tr>
    <th>ID</th>
    <th>Student ID</th>
    <th>Full Name</th>
    <th>Email</th>
    <th>Course</th>
    <th>Action</th>
</tr>

<?php foreach ($students as $row): ?>
<tr>
    <td><?php echo htmlspecialchars($row['id'],          ENT_QUOTES, 'UTF-8'); ?></td>
    <td><?php echo htmlspecialchars($row['student_id'],  ENT_QUOTES, 'UTF-8'); ?></td>
    <td><?php echo htmlspecialchars($row['fullname'],    ENT_QUOTES, 'UTF-8'); ?></td>
    <td><?php echo htmlspecialchars($row['email'],       ENT_QUOTES, 'UTF-8'); ?></td>
    <td><?php echo htmlspecialchars($row['course_name'], ENT_QUOTES, 'UTF-8'); ?></td>
    <td>
        <!-- SECURITY FIX #14: Delete uses POST + CSRF token, not a bare GET link.
             The original exposed a direct object reference in the URL with no
             authentication check inside delete_student.php. -->
        <form method="POST" action="delete_student.php"
              onsubmit="return confirm('Delete this student?')">
            <input type="hidden" name="csrf_token"
                   value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="id"
                   value="<?php echo htmlspecialchars($row['id'], ENT_QUOTES, 'UTF-8'); ?>">
            <button type="submit">Delete</button>
        </form>
    </td>
</tr>
<?php endforeach; ?>

</table>

</body>
</html>
