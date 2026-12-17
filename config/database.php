
<?php

/*
|--------------------------------------------------------------------------
| JejakSarawak Shared PDO Connection
|--------------------------------------------------------------------------
| This file loads database settings and creates a reusable PDO object.
| Other PHP files can include this file to access the database.
|--------------------------------------------------------------------------
*/

// 1. Load local configuration
$configFile = __DIR__ . '/database.local.php';

if (!file_exists($configFile)) {

    error_log('Database configuration file not found.');

    throw new RuntimeException(
        'Database configuration is missing.'
    );
}

$dbConfig = require $configFile;


// 2. Validate required configuration
$requiredKeys = [
    'host',
    'port',
    'dbname',
    'username',
    'password'
];

foreach ($requiredKeys as $key) {

    if (!array_key_exists($key, $dbConfig)) {

        throw new RuntimeException(
            "Missing database setting: {$key}"
        );
    }
}


// 3. Create the PDO connection
try {

    $dsn = "mysql:host={$dbConfig['host']};" .
           "port={$dbConfig['port']};" .
           "dbname={$dbConfig['dbname']};" .
           "charset=utf8mb4";

    $pdo = new PDO(
        $dsn,
        $dbConfig['username'],
        $dbConfig['password'],
        [
            PDO::ATTR_ERRMODE =>
                PDO::ERRMODE_EXCEPTION,

            PDO::ATTR_DEFAULT_FETCH_MODE =>
                PDO::FETCH_ASSOC,

            PDO::ATTR_EMULATE_PREPARES =>
                false
        ]
    );

} catch (PDOException $e) {

    error_log(
        'PDO connection error: ' . $e->getMessage()
    );

    throw new RuntimeException(
        'Database connection failed.'
    );

}
