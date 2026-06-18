<?php

$serverName = getenv('DB_HOST') ?: 'db';
$dbUserName = getenv('DB_USER') ?: 'docker_user';
$dbPassword = getenv('DB_PASSWORD') ?: 'password';
$dbName = getenv('DB_NAME') ?: 'cinema';
$serverPort = getenv('DB_PORT') ?: '3306';

$conn = mysqli_connect($serverName, $dbUserName, $dbPassword, $dbName, (int)$serverPort);

if(!$conn){
    require_once __DIR__ . '/logger.php';
    app_log('db_connection_failed', 'error', [
        'error' => mysqli_connect_error() ?: 'unknown',
    ]);

    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Service temporairement indisponible.";
    exit(1);
}