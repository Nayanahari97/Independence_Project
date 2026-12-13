<?php
// Connects to the MySQL database.
// Every page that reads or saves data includes this file, then uses $conn to run queries.

// Dates and times (for example "this year" in the leave balance) use Sri Lanka time.
date_default_timezone_set('Asia/Colombo');

$host = '127.0.0.1';
$port = 3306;               // WAMP runs MySQL on 3306 (MariaDB is on 3307)
$dbname = 'ucsc_workflow';
$username = 'root';
$password = '';             // WAMP's local MySQL has no password by default

try {
    $conn = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4", $username, $password);

    // If a query fails, stop with an error instead of carrying on silently.
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Give each row back as ['column name' => value], for example $row['email'].
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Show the user a simple message. The technical details go to the PHP error log.
    error_log('Database connection failed: ' . $e->getMessage());
    exit('The system cannot connect to the database. Please check that WampServer is running.');
}
