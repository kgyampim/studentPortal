<?php
declare(strict_types=1);

function getDatabaseConnection(): PDO
{
    $dbUser = getenv('STUDENTPORTAL_DB_USER');
    $dbPassword = getenv('STUDENTPORTAL_DB_PASSWORD');
    $dbUser = $dbUser === false || $dbUser === '' ? 'root' : $dbUser;
    $dbPassword = $dbPassword === false ? '' : $dbPassword;

    return new PDO(
        'mysql:host=localhost;dbname=studentportal;charset=utf8mb4',
        $dbUser,
        $dbPassword,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
}
