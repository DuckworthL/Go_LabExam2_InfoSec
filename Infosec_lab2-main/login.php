<?php
// ─── Secure Session Configuration ────────────────────────────────────────────
// SECURITY FIX #3:  Session cookies are HttpOnly and SameSite=Strict, which
//                   prevents JavaScript access and CSRF via cross-origin requests.
// ─────────────────────────────────────────────────────────────────────────────
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Strict');
ini_set('session.use_strict_mode', 1);

session_start();
include("db.php");

// Redirect already-authenticated users
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

// ─── CSRF Token Generation ────────────────────────────────────────────────────
// SECURITY FIX #4:  CSRF tokens protect every state-changing form.
// ─────────────────────────────────────────────────────────────────────────────
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';

if (isset($_POST['login'])) {

    // SECURITY FIX #5:  Verify CSRF token before processing any POST data.
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request.';

    } else {
        // SECURITY FIX #6:  Input validation – reject empty / oversized values.
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($username === '' || $password === '') {
            $error = 'Username and password are required.';
        } elseif (strlen($username) > 100 || strlen($password) > 255) {
            $error = 'Invalid input length.';
        } else {
            // SECURITY FIX #7:  Prepared statement eliminates SQL Injection.
            //                   The original query concatenated user input directly.
            $stmt = $pdo->prepare(
                "SELECT id, username, password_hash FROM users WHERE username = ?"
            );
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            // SECURITY FIX #8:  password_verify() checks a bcrypt hash.
            //                   The original code compared plaintext passwords.
            if ($user && password_verify($password, $user['password_hash'])) {

                // SECURITY FIX #9:  Regenerate session ID after login to prevent
                //                   session fixation attacks.
                session_regenerate_id(true);

                $_SESSION['user_id']  = $user['id'];
                $_SESSION['username'] = $user['username'];

                // Rotate CSRF token after successful login
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                header("Location: dashboard.php");
                exit();
            } else {
                // Generic message – do NOT reveal whether username or password failed
                $error = 'Invalid username or password.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">
    <h2>Admin Login</h2>

    <?php if ($error !== ''): ?>
        <!-- SECURITY FIX #10: Output is escaped with htmlspecialchars to prevent XSS. -->
        <p class="error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
    <?php endif; ?>

    <form method="POST" action="login.php">
        <!-- CSRF hidden field -->
        <input type="hidden" name="csrf_token"
               value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

        <input type="text"     name="username" placeholder="Username"
               maxlength="100" autocomplete="username"><br>
        <input type="password" name="password" placeholder="Password"
               maxlength="255" autocomplete="current-password"><br>
        <button name="login" type="submit">Login</button>
    </form>
</div>

</body>
</html>
