<?php

// Copy this file to database.php and fill in your local database settings.
$host = 'localhost';
$database = 'atlas_db';
$username = 'your_local_db_user';
$password = 'your_local_db_password';

$dsn = "mysql:host=$host;dbname=$database;charset=utf8mb4";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $pdo = new PDO($dsn, $username, $password, $options);
} catch (PDOException $exception) {
    http_response_code(500);
    exit('Could not connect to the database.');
}
