<?php

$dbHost = 'localhost';
$dbPort = 3306;
$dbName = 'moja_strona';
$dbUser = 'user_lab';
$dbPass = 'tjbmh123!';

$dsn = "mysql:host={$dbHost}; port={$dbPort}; dbname={$dbName}; charset=utf8mb4";
$pdo = new PDO($dsn, $dbUser, $dbPass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_EMULATE_PREPARES => false,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
]);