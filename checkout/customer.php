<?php
declare(strict_types=1);

function getCheckoutCustomer(PDO $pdo, int $userId): ?array
{
    // Reject invalid user IDs.
    if ($userId <= 0) {
        return null;
    }

    // Retrieve an active registered member.
    $sql = "
        SELECT
            user_id,
            full_name,
            email,
            phone,
            address,
            postcode,
            city,
            state
        FROM users
        WHERE user_id = :user_id
          AND role = 'member'
          AND status = 'active'
        LIMIT 1
    ";

    // Prepare the SQL statement.
    $stmt = $pdo->prepare($sql);

    // Bind the user ID.
    $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);

    // Execute the query.
    $stmt->execute();

    // Retrieve the customer record.
    $customer = $stmt->fetch(PDO::FETCH_ASSOC);

    // Return null if no eligible customer is found.
    if ($customer === false) {
        return null;
    }

    return $customer;
}
