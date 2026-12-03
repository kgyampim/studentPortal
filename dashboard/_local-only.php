<?php
declare(strict_types=1);

$allowedAddresses = ['127.0.0.1', '::1', '::ffff:127.0.0.1'];
$remoteAddress = $_SERVER['REMOTE_ADDR'] ?? '';

if (!in_array($remoteAddress, $allowedAddresses, true)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('This dashboard is available only from the local computer.');
}
