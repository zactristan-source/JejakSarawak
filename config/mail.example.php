<?php

declare(strict_types=1);

// Copy this file to mail.local.php.
// Replace the example values with your SMTP settings.
// Never commit mail.local.php to GitHub.

return [
    'host'       => 'smtp.example.com',
    'port'       => 587,
    'username'   => 'YOUR_SMTP_USERNAME',
    'password'   => 'YOUR_SMTP_PASSWORD',
    'encryption' => 'tls',
    'from_email' => 'no-reply@example.com',
    'from_name'  => 'JejakSarawak',
];