
<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Not found');
}

require_once __DIR__ . '/../config/database.php';

// Example user input
$email = 'example@email.com';

// Prepare SQL query
$sql = "
    SELECT user_id, full_name, email
    FROM users
    WHERE email = :email
";

// Prepare statement
$stmt = $pdo->prepare($sql);

// Execute with user input
$stmt->execute([
    'email' => $email
]);

// Retrieve result
$user = $stmt->fetch();

if ($user) {

    echo "User found: ";

    echo htmlspecialchars(
        $user['full_name'],
        ENT_QUOTES,
        'UTF-8'
    );

} else {

    echo "User not found.";

}

?>
