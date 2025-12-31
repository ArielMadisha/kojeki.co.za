<?php
// api/init_db.php
// Run this on the server (via browser or CLI) to create the bookings table using api/config.php credentials.
// Usage (CLI): php api/init_db.php
// Usage (browser): https://yourdomain.co.za/api/init_db.php

require_once __DIR__ . '/config.php';

header('Content-Type: text/plain; charset=utf-8');

$mysqli = @new mysqli(DB_HOST, DB_USER, DB_PASS);
if ($mysqli->connect_errno) {
    echo "Could not connect to MySQL: (" . $mysqli->connect_errno . ") " . $mysqli->connect_error . "\n";
    exit(1);
}

// Ensure database exists
if (! $mysqli->select_db(DB_NAME)) {
    $createDbSql = "CREATE DATABASE IF NOT EXISTS `" . $mysqli->real_escape_string(DB_NAME) . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
    if (! $mysqli->query($createDbSql)) {
        echo "Failed to create database " . DB_NAME . ": " . $mysqli->error . "\n";
        exit(1);
    }
    echo "Database " . DB_NAME . " ensured.\n";
    $mysqli->select_db(DB_NAME);
}

// Create bookings table
$createTable = <<<'SQL'
CREATE TABLE IF NOT EXISTS `bookings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `contact` VARCHAR(100) NOT NULL,
  `car` VARCHAR(255) NOT NULL,
  `ip` VARCHAR(45) DEFAULT NULL,
  `mail_sent` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL;

if ($mysqli->query($createTable) === TRUE) {
    echo "Table `bookings` created or already exists in database " . DB_NAME . "\n";
} else {
    echo "Error creating table: " . $mysqli->error . "\n";
    exit(1);
}

// Ensure columns exist (safe ALTERs)
$alters = [
    "ALTER TABLE `bookings` ADD COLUMN IF NOT EXISTS `ip` VARCHAR(45) DEFAULT NULL",
    "ALTER TABLE `bookings` ADD COLUMN IF NOT EXISTS `mail_sent` TINYINT(1) NOT NULL DEFAULT 0",
];

// Note: MySQL < 8.0 doesn't support ADD COLUMN IF NOT EXISTS easily; run conditional checks instead
$cols = [];
$res = $mysqli->query("SHOW COLUMNS FROM `bookings`");
while($row = $res->fetch_assoc()) $cols[$row['Field']] = true;

if (!isset($cols['ip'])) {
    if ($mysqli->query("ALTER TABLE `bookings` ADD COLUMN `ip` VARCHAR(45) DEFAULT NULL") === TRUE) echo "Added column ip\n"; else echo "Could not add ip column: " . $mysqli->error . "\n";
}
if (!isset($cols['mail_sent'])) {
    if ($mysqli->query("ALTER TABLE `bookings` ADD COLUMN `mail_sent` TINYINT(1) NOT NULL DEFAULT 0") === TRUE) echo "Added column mail_sent\n"; else echo "Could not add mail_sent column: " . $mysqli->error . "\n";
}

echo "Done.\n";
