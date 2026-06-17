<?php

declare(strict_types=1);

$paths = [
    __DIR__ . '/../../app/include/bdd_script.php',
    __DIR__ . '/../../include/bdd_script.php',
    '/var/www/html/include/bdd_script.php',
];

$loaded = false;
foreach ($paths as $path) {
    if (file_exists($path)) {
        require_once $path;
        $loaded = true;
        break;
    }
}

if (!$loaded) {
    fwrite(STDERR, "Could not find bdd_script.php\n");
    exit(1);
}

if (!$conn) {
    fwrite(STDERR, "MySQL connection failed: " . mysqli_connect_error() . "\n");
    exit(1);
}

echo "MySQL connection OK\n";

$result = mysqli_query($conn, 'SHOW TABLES');
if (!$result) {
    fwrite(STDERR, "Failed to list tables: " . mysqli_error($conn) . "\n");
    exit(1);
}

$tables = [];
while ($row = mysqli_fetch_row($result)) {
    $tables[] = $row[0];
}
mysqli_free_result($result);

$expectedTables = ['Client', 'Cinéma', 'Film', 'Séance', 'Réservation'];
$missing = array_diff($expectedTables, $tables);
if (!empty($missing)) {
    fwrite(STDERR, "Missing tables: " . implode(', ', $missing) . "\n");
    exit(1);
}

echo "All expected tables present: " . implode(', ', $expectedTables) . "\n";
exit(0);
