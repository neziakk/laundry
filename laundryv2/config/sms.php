<?php
declare(strict_types=1);

/**
 * Basic SMS hook: currently logs messages for demo use.
 * Replace this body with a real SMS gateway API call (e.g. Semaphore/Twilio).
 */
function sendSmsNotification(string $phoneNumber, string $message): void
{
    $line = sprintf(
        "[%s] TO:%s MSG:%s%s",
        date('Y-m-d H:i:s'),
        $phoneNumber,
        $message,
        PHP_EOL
    );
    file_put_contents(__DIR__ . '/../sms_logs.txt', $line, FILE_APPEND);
}

