
<?php

// Enable error logging
ini_set('log_errors', '1');

// Disable error display to visitors
ini_set('display_errors', '0');

// Set error log location
ini_set(
    'error_log',
    __DIR__ . '/../logs/php-errors.log'
);


// Handle uncaught exceptions
set_exception_handler(
    function (Throwable $exception) {

        error_log(
            $exception->getMessage() .
            "\n" .
            $exception->getTraceAsString()
        );

        http_response_code(500);

        echo "Something went wrong. Please try again later.";
    }
);

?>
