
<?php

// Load the shared PDO connection
require_once __DIR__ . '/../config/database.php';

echo "PDO connection successful!<br>";

// Check the database name
$stmt = $pdo->query("SELECT DATABASE() AS database_name");

$result = $stmt->fetch();

echo "Connected database: ";

echo htmlspecialchars(
    $result['database_name'],
    ENT_QUOTES,
    'UTF-8'
);

?>
