<?php

$serverName = getenv('DB_HOST') ?: 'db';
$dbUserName = getenv('DB_USER') ?: 'docker_user';
$dbPassword = getenv('DB_PASSWORD') ?: 'password';
$dbName = getenv('DB_NAME') ?: 'cinema';
$serverPort = getenv('DB_PORT') ?: '3306';

$conn = mysqli_connect($serverName, $dbUserName, $dbPassword, $dbName, (int)$serverPort);

if(!$conn){
    die("Connection à la Base de données impossible: " . mysqli_connect_error());
}

?>