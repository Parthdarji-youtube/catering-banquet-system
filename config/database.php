<?php
// XAMPP default: user "root", empty password. Ubuntu: see README.md
const DB_HOST = '127.0.0.1';
const DB_NAME = 'catering_banquet_db';
const DB_USER = 'root';
const DB_PASS = '';

function db(): PDO
{
    static $pdo;
    if (!$pdo) {
        try {
            $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            http_response_code(500);
            exit('Database connection failed. Import database/database.sql and check config/database.php.');
        }
    }
    return $pdo;
}
