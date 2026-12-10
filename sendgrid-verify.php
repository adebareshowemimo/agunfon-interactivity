<?php

declare(strict_types=1);

use Dotenv\Dotenv;
use SendGrid\Mail\Mail;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$mode = $argv[1] ?? '';
$value = $argv[2] ?? '';
$supportEmail = 'sendgridtesting@gmail.com';

if ($mode === 'test' && $argc === 3 && filter_var($value, FILTER_VALIDATE_EMAIL)
    && strcasecmp($value, $supportEmail) !== 0) {
    $recipient = $value;
    $subject = 'Agunfon SendGrid delivery test';
    $body = 'This is a delivery test from Agunfon using SendGrid.';
} elseif ($mode === 'verify' && $argc === 3 && preg_match('/\A<<[A-Za-z0-9]+>>\z/', $value)) {
    $recipient = $supportEmail;
    $subject = $value;
    $body = 'SendGrid account ownership verification.';
} else {
    fwrite(STDERR, "Usage:\n  php sendgrid-verify.php test you@example.com\n"
        . "  php sendgrid-verify.php verify '<<CODE_FROM_SUPPORT>>'\n");
    exit(2);
}

$autoload = __DIR__ . '/vendor/autoload.php';
if (!is_file($autoload)) {
    fwrite(STDERR, "Place this file in the Agunfon application root, beside artisan and vendor/.\n");
    exit(1);
}

require $autoload;

try {
    Dotenv::createImmutable(__DIR__)->safeLoad();
} catch (Throwable) {
    fwrite(STDERR, "Could not load the Agunfon environment settings.\n");
    exit(1);
}

$env = array_merge($_ENV, $_SERVER);
$key = trim($env['SENDGRID_API_KEY'] ?? '');
$from = trim($env['MAIL_FROM_ADDRESS'] ?? '');
$region = strtolower(trim($env['SENDGRID_DATA_RESIDENCY'] ?? ''));

if ($key === '' || !filter_var($from, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Set SENDGRID_API_KEY and a verified MAIL_FROM_ADDRESS in Agunfon's environment.\n");
    exit(1);
}

if (!extension_loaded('curl') || !in_array($region, ['', 'global', 'eu'], true)) {
    fwrite(STDERR, "Enable PHP cURL and use global or eu if SENDGRID_DATA_RESIDENCY is set.\n");
    exit(1);
}

try {
    $message = new Mail();
    $message->setFrom($from);
    $message->addTo($recipient);
    $message->setSubject($subject);
    $message->addContent('text/plain', $body);

    $client = new SendGrid($key, [
        'curl' => [
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30,
        ],
    ]);
    $client->setDataResidency($region ?: 'global');
    $response = $client->send($message);
} catch (Throwable) {
    fwrite(STDERR, "No SendGrid HTTP response was available. Check PHP cURL and server connectivity. "
        . "For a timeout, check SendGrid activity before retrying.\n");
    exit(1);
}

$status = $response->statusCode();
if ($status !== 202) {
    fwrite(STDERR, "SendGrid did not accept the message (HTTP {$status}).\n");
    exit(1);
}

fwrite(STDOUT, "SendGrid accepted the message for delivery to {$recipient} (HTTP 202).\n");
