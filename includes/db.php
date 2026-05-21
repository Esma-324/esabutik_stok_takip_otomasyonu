<?php
require_once __DIR__ . '/config.php';

$connectionOptions = [
    "Database" => DB_NAME,
    "Uid"      => DB_USER,
    "PWD"      => DB_PASS,
    "CharacterSet" => "UTF-8",
];

$conn = sqlsrv_connect(DB_SERVER, $connectionOptions);

if ($conn === false) {
    die('Veritabanı bağlantı hatası: ' . print_r(sqlsrv_errors(), true));
}

function db_query($conn, string $sql, array $params = [])
{
    $stmt = sqlsrv_query($conn, $sql, $params);
    if ($stmt === false) {
        die('SQL Hatası: ' . print_r(sqlsrv_errors(), true));
    }
    return $stmt;
}

function db_fetch_all($stmt): array
{
    $rows = [];
    while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        $rows[] = $row;
    }
    sqlsrv_free_stmt($stmt);
    return $rows;
}


