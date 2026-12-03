<?php
declare(strict_types=1);

require_once __DIR__ . '/database.php';

function renderResult(int $statusCode, string $title, string $message): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    $_SESSION['registrationFlash'] = [
        'type' => $statusCode === 201 ? 'success' : 'error',
        'title' => $title,
        'message' => $message,
    ];
    header('Location: ../landingPage/formRegistration/formRegistration.php', true, 303);
    exit;
}

function postValue(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function withinLength(string $value, int $maxLength): bool
{
    return mb_strlen($value, 'UTF-8') <= $maxLength;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    renderResult(405, 'Method not allowed', 'Submit this page using the registration form.');
}

$firstName = postValue('firstName');
$middleName = postValue('middleName');
$lastName = postValue('lastName');
$email = postValue('email');
$phoneNumber = postValue('phoneNumber');
$dateOfBirth = postValue('dateOfBirth');
$gender = postValue('gender');
$address = postValue('address');
$state = postValue('state');
$localGovernment = postValue('localGovernment');
$nextOfKin = postValue('nextOfKin');
$jambScoreInput = postValue('jambScore');

$errors = [];
$limits = [
    'First name' => [$firstName, 50],
    'Middle name' => [$middleName, 50],
    'Last name' => [$lastName, 50],
    'Email address' => [$email, 255],
    'Address' => [$address, 255],
    'Next of kin' => [$nextOfKin, 100],
];

foreach ($limits as $label => [$value, $maxLength]) {
    if (!withinLength($value, $maxLength)) {
        $errors[] = $label . ' must be no more than ' . $maxLength . ' characters.';
    }
}

foreach ([
    'First name' => $firstName,
    'Last name' => $lastName,
    'Email address' => $email,
    'Phone number' => $phoneNumber,
    'Date of birth' => $dateOfBirth,
    'Gender' => $gender,
    'Address' => $address,
    'State' => $state,
    'Local government' => $localGovernment,
    'Next of kin' => $nextOfKin,
    'JAMB score' => $jambScoreInput,
] as $label => $value) {
    if ($value === '') {
        $errors[] = $label . ' is required.';
    }
}

if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
    $errors[] = 'Enter a valid email address.';
}

$normalizedPhone = preg_replace('/[\s().-]/', '', $phoneNumber);
if ($phoneNumber !== '' && (
    $normalizedPhone === null
    || strlen($normalizedPhone) > 15
    || preg_match('/^\+?\d{7,15}$/', $normalizedPhone) !== 1
)) {
    $errors[] = 'Enter a valid phone number with 7 to 15 digits.';
}

if ($dateOfBirth !== '') {
    $birthDate = DateTimeImmutable::createFromFormat('!Y-m-d', $dateOfBirth);
    if (
        $birthDate === false
        || $birthDate->format('Y-m-d') !== $dateOfBirth
        || $birthDate > new DateTimeImmutable('today')
    ) {
        $errors[] = 'Enter a valid date of birth that is not in the future.';
    }
}

if ($gender !== '' && !in_array($gender, ['female', 'male', 'another'], true)) {
    $errors[] = 'Select one of the available gender options.';
}

if ($jambScoreInput !== '' && (
    preg_match('/^\d{1,3}$/', $jambScoreInput) !== 1
    || (int) $jambScoreInput > 400
)) {
    $errors[] = 'JAMB score must be a whole number between 0 and 400.';
}

$stateDataPath = dirname(__DIR__) . '/landingPage/formRegistration/states-localgovts.json';
if (!is_file($stateDataPath) || !is_readable($stateDataPath)) {
    error_log('Student registration state/local-government data is missing or unreadable.');
    renderResult(500, 'Registration unavailable', 'State and local-government data could not be loaded. Please try again later.');
}

try {
    $statesData = json_decode(
        (string) file_get_contents($stateDataPath),
        true,
        512,
        JSON_THROW_ON_ERROR
    );
} catch (JsonException $exception) {
    error_log('Student registration state/local-government JSON is invalid: ' . $exception->getMessage());
    renderResult(500, 'Registration unavailable', 'State and local-government data could not be loaded. Please try again later.');
}

$selectedState = null;
foreach (($statesData['states'] ?? []) as $stateEntry) {
    if (($stateEntry['state'] ?? null) === $state) {
        $selectedState = $stateEntry;
        break;
    }
}

if ($state !== '' && (
    $selectedState === null
    || !in_array($localGovernment, $selectedState['local'] ?? [], true)
)) {
    $errors[] = 'Select a local government that belongs to the chosen state.';
}

$upload = $_FILES['profileImage'] ?? null;
if (!is_array($upload) || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
    $errors[] = 'A profile image is required.';
} elseif (($upload['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
    $errors[] = 'The profile image could not be uploaded. Please choose it again.';
}

if (is_array($upload) && ($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
    if (($upload['size'] ?? 0) > 5 * 1024 * 1024) {
        $errors[] = 'The profile image must be 5 MB or smaller.';
    }

    $temporaryPath = $upload['tmp_name'] ?? '';
    if (!is_string($temporaryPath) || !is_uploaded_file($temporaryPath)) {
        $errors[] = 'The uploaded profile image is invalid.';
    } else {
        $imageInfo = getimagesize($temporaryPath);
        $fileInfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $fileInfo->file($temporaryPath);
        $allowedImageTypes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];

        if (
            $imageInfo === false
            || !is_string($mimeType)
            || !isset($allowedImageTypes[$mimeType])
        ) {
            $errors[] = 'Upload a valid JPEG, PNG, or WebP profile image.';
        }
    }
}

if ($errors !== []) {
    renderResult(422, 'Please check your registration details', implode("\n", $errors));
}

$uploadDirectory = __DIR__ . '/uploads/profile-images';
if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0750, true) && !is_dir($uploadDirectory)) {
    error_log('Could not create the student profile-image upload directory.');
    renderResult(500, 'Registration unavailable', 'The profile image could not be stored. Please try again later.');
}

try {
    $imageFileName = bin2hex(random_bytes(16)) . '.' . $allowedImageTypes[$mimeType];
} catch (Random\RandomException $exception) {
    error_log('Could not generate a profile-image filename: ' . $exception->getMessage());
    renderResult(500, 'Registration unavailable', 'The profile image could not be stored. Please try again later.');
}

$imagePath = $uploadDirectory . '/' . $imageFileName;
$imageDatabasePath = 'backend/uploads/profile-images/' . $imageFileName;
if (!move_uploaded_file($temporaryPath, $imagePath)) {
    error_log('Could not move uploaded student profile image into storage.');
    renderResult(500, 'Registration unavailable', 'The profile image could not be stored. Please try again later.');
}

try {
    $database = getDatabaseConnection();

    $statement = $database->prepare(
        'INSERT INTO students
            (profileImage, firstName, middleName, lastName, email, phoneNumber, dateOfBirth, gender, address, state, localGovernment, nextOfKin, jambScore)
         VALUES
            (:profileImage, :firstName, :middleName, :lastName, :email, :phoneNumber, :dateOfBirth, :gender, :address, :state, :localGovernment, :nextOfKin, :jambScore)'
    );
    $statement->execute([
        ':profileImage' => $imageDatabasePath,
        ':firstName' => $firstName,
        ':middleName' => $middleName,
        ':lastName' => $lastName,
        ':email' => $email,
        ':phoneNumber' => $normalizedPhone,
        ':dateOfBirth' => $dateOfBirth,
        ':gender' => $gender,
        ':address' => $address,
        ':state' => $state,
        ':localGovernment' => $localGovernment,
        ':nextOfKin' => $nextOfKin,
        ':jambScore' => (int) $jambScoreInput,
    ]);
} catch (PDOException $exception) {
    if (is_file($imagePath)) {
        unlink($imagePath);
    }

    if (($exception->errorInfo[1] ?? null) === 1062) {
        renderResult(409, 'Email already registered', 'An account already uses this email address. Use another email address or contact the school for help.');
    }

    error_log('Student registration database error: ' . $exception->getMessage());
    renderResult(500, 'Registration unavailable', 'Your registration could not be saved. Please try again later.');
}

renderResult(201, 'Registration submitted', 'Your student registration has been saved successfully.');
