<?php
// =============================================================================
// backup.php  –  Database Backup & Recovery Strategy
// =============================================================================
// PURPOSE
//   Provides a one-click mysqldump-based backup that is callable from the
//   browser by an authenticated admin.  Covers:
//     • On-demand manual backup
//     • Automated daily cron backup (instructions below)
//     • Recovery steps
//
// DATABASE RISK IDENTIFIED IN ORIGINAL SYSTEM
//   The original system had no backup mechanism whatsoever.  A single DELETE
//   query (or an accidental DROP TABLE) would result in permanent data loss
//   with no recovery path.  This file addresses that gap.
// =============================================================================

ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Strict');
ini_set('session.use_strict_mode', 1);
session_start();

// Only authenticated admins may trigger a backup
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// ── Configuration ─────────────────────────────────────────────────────────────
define('BACKUP_DIR',   __DIR__ . '/backups/');          // Store outside web root ideally
define('MYSQLDUMP',    'mysqldump');                     // Full path if not in PATH
define('DB_HOST_BK',   'localhost');
define('DB_USER_BK',   'root');
define('DB_PASS_BK',   '');
define('DB_NAME_BK',   'infosec_lab');
define('MAX_BACKUPS',  7);                               // Keep last 7 daily backups

$message = '';

if (isset($_POST['backup'])) {
    // CSRF guard
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
        die('Invalid request.');
    }

    $message = performBackup();
}

/**
 * Creates a timestamped .sql.gz backup using mysqldump.
 * Returns a status message string.
 */
function performBackup(): string
{
    if (!is_dir(BACKUP_DIR)) {
        mkdir(BACKUP_DIR, 0750, true);
    }

    $filename  = BACKUP_DIR . 'backup_' . date('Y-m-d_H-i-s') . '.sql.gz';
    $cmd = sprintf(
        '%s --host=%s --user=%s %s %s 2>&1 | gzip > %s',
        escapeshellcmd(MYSQLDUMP),
        escapeshellarg(DB_HOST_BK),
        escapeshellarg(DB_USER_BK),
        DB_PASS_BK !== '' ? '--password=' . escapeshellarg(DB_PASS_BK) : '',
        escapeshellarg(DB_NAME_BK),
        escapeshellarg($filename)
    );

    exec($cmd, $output, $returnCode);

    if ($returnCode !== 0) {
        return 'Backup FAILED. Output: ' . implode("\n", $output);
    }

    // Rotate: keep only the last MAX_BACKUPS files
    $files = glob(BACKUP_DIR . 'backup_*.sql.gz');
    if (is_array($files)) {
        sort($files);
        while (count($files) > MAX_BACKUPS) {
            unlink(array_shift($files));
        }
    }

    return 'Backup created: ' . basename($filename);
}

// Ensure CSRF token exists
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Backup &amp; Recovery</title>
    <link rel="stylesheet" href="style.css">
    <style>
        pre { background:#f4f4f4; padding:1em; border:1px solid #ccc; }
        .ok  { color: green; font-weight: bold; }
        .err { color: red;   font-weight: bold; }
    </style>
</head>
<body>
<div class="container">

<h2>Backup &amp; Recovery Strategy</h2>
<a href="dashboard.php">&larr; Back to Dashboard</a>

<!-- ── Manual Backup ── -->
<h3>1. On-Demand Manual Backup</h3>
<p>Click the button below to create a compressed <code>.sql.gz</code> snapshot
   of the <code>infosec_lab</code> database.</p>

<?php if ($message !== ''): ?>
    <p class="<?php echo str_contains($message, 'FAILED') ? 'err' : 'ok'; ?>">
        <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
    </p>
<?php endif; ?>

<form method="POST" action="backup.php">
    <input type="hidden" name="csrf_token"
           value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
    <button name="backup" type="submit">Run Backup Now</button>
</form>

<!-- ── Automated Cron Backup ── -->
<h3>2. Automated Daily Backup (Cron)</h3>
<p>Add the following line to the server crontab
   (<code>crontab -e</code>) to run a backup every day at 02:00 AM:</p>
<pre>0 2 * * * mysqldump -u root infosec_lab | gzip &gt; /var/backups/infosec_lab/backup_$(date +\%F).sql.gz</pre>
<p>For Windows Task Scheduler, create a batch file with:</p>
<pre>@echo off
set BACKUP_DIR=C:\backups\infosec_lab
set DATE=%DATE:~10,4%%DATE:~4,2%%DATE:~7,2%
mysqldump -u root infosec_lab > "%BACKUP_DIR%\backup_%DATE%.sql"</pre>

<!-- ── Off-Site / Cloud Backup ── -->
<h3>3. Off-Site &amp; Cloud Backup</h3>
<ul>
    <li>Copy daily dumps to a remote server using <code>rsync</code> or <code>scp</code>.</li>
    <li>Upload to cloud storage (AWS S3, Google Cloud Storage) using the respective CLI.</li>
    <li>Retain at least <strong>7 daily</strong>, <strong>4 weekly</strong>, and
        <strong>12 monthly</strong> backups (Grandfather-Father-Son rotation).</li>
</ul>

<!-- ── Recovery Procedure ── -->
<h3>4. Recovery Procedure</h3>
<pre>
# Decompress
gunzip backup_YYYY-MM-DD.sql.gz

# Restore to MySQL
mysql -u root infosec_lab &lt; backup_YYYY-MM-DD.sql
</pre>

<!-- ── Existing Backups ── -->
<h3>5. Available Local Backups</h3>
<?php
$files = glob(BACKUP_DIR . 'backup_*.sql.gz');
if (empty($files)):
?>
    <p>No backups found yet. Click "Run Backup Now" to create the first one.</p>
<?php else: ?>
    <table border="1" cellpadding="4">
        <tr><th>Filename</th><th>Size</th><th>Created</th></tr>
        <?php foreach (array_reverse($files) as $f): ?>
        <tr>
            <td><?php echo htmlspecialchars(basename($f), ENT_QUOTES, 'UTF-8'); ?></td>
            <td><?php echo round(filesize($f) / 1024, 1); ?> KB</td>
            <td><?php echo date('Y-m-d H:i:s', filemtime($f)); ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

</div>
</body>
</html>
