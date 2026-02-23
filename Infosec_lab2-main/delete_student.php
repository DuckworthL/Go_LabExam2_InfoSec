<?php
// SECURITY FIX #21: Secure session settings before starting.
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Strict');
ini_set('session.use_strict_mode', 1);

session_start();
include("db.php");

// SECURITY FIX #22: Access control – the original file had NO session check at all.
//                   Any unauthenticated visitor could delete any record by crafting
//                   a URL like delete_student.php?id=1.
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// SECURITY FIX #23: Accept only POST requests (not GET), so the action cannot be
//                   triggered by a browser prefetch or a shared link.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: dashboard.php");
    exit();
}

// SECURITY FIX #24: CSRF token verification.
if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
    header("Location: dashboard.php");
    exit();
}

// SECURITY FIX #25: Cast to integer – eliminates any SQL injection via the id
//                   parameter. The original used the raw GET value in the query.
$id = (int)($_POST['id'] ?? 0);

if ($id > 0) {
    // SECURITY FIX #26: Prepared statement for the DELETE.
    $stmt = $pdo->prepare("DELETE FROM students WHERE id = ?");
    $stmt->execute([$id]);
}

header("Location: dashboard.php");
exit();
?>
