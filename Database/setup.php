<?php

use Database\MySQLWrapper;

$mysqli = new MySQLWrapper();

// 無視するMySQLエラーコード（冪等性のため）
const IGNORABLE_ERRORS = [
    1050, // Table already exists
    1060, // Duplicate column name
    1061, // Duplicate key name
];

$sqlFiles = glob(__DIR__ . '/Examples/*.sql');
natsort($sqlFiles);

foreach ($sqlFiles as $file) {
    $filename = basename($file);
    $statements = array_filter(
        array_map('trim', explode(';', file_get_contents($file)))
    );
    foreach ($statements as $statement) {
        try {
            $mysqli->query($statement);
        } catch (mysqli_sql_exception $e) {
            if (!in_array($e->getCode(), IGNORABLE_ERRORS)) {
                throw new Exception("Could not execute query for file: {$filename} - {$e->getMessage()}");
            }
        }
    }
    print("Executed: {$filename}" . PHP_EOL);
}

print("Successfully ran all SQL setup queries." . PHP_EOL);
