<?php
// ─── Database Configuration (SQL Server via PDO_ODBC) ─────────────────────
// Uses ODBC Driver 17 for SQL Server to connect to the local LocalDB instance.
// Windows Authentication (Trusted_Connection) – no username/password needed.
// ─────────────────────────────────────────────────────────────────────────────

define('DB_SERVER',  '(localdb)\MSSQLLocalDB');
define('DB_NAME',    'infosec_lab');

$dsn = 'odbc:Driver={ODBC Driver 17 for SQL Server}'
    . ';Server=' . DB_SERVER
    . ';Database=' . DB_NAME
    . ';Trusted_Connection=yes';

$pdoOptions = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    // Note: EMULATE_PREPARES not set; ODBC driver handles parameterisation natively
];

try {
    $pdo = new PDO($dsn, null, null, $pdoOptions);
} catch (PDOException $e) {
    error_log('DB connection error: ' . $e->getMessage());
    die('A database error occurred. Please contact the administrator.');
}
