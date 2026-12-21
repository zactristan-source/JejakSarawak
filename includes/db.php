<?php
declare(strict_types=1);
/**
 * Access to M7's shared PDO (config/database.php, which creates the global $pdo).
 * Use either `global $pdo;` (M7 style) or `db()`; both return the SAME connection.
 */
function db(): PDO
{
    global $pdo;
    if (!($pdo instanceof PDO)) {
        require_once __DIR__ . '/../config/database.php';
    }
    return $pdo;
}
