<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

// The local development server listens on this address (see README.md).
$server = @fsockopen('127.0.0.1', 8000, $errorCode, $errorMessage, 0.5);
if ($server === false) {
    exit(0);
}
fclose($server);

require __DIR__ . '/expire-reservations.php';
