<?php
declare(strict_types=1);

require_once __DIR__ . '/_local-only.php';
require_once dirname(__DIR__) . '/backend/database.php';

session_start();
if (!isset($_SESSION['detail_csrf'])) {
    $_SESSION['detail_csrf'] = bin2hex(random_bytes(32));
}

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

$idInput = $_GET['id'] ?? '';
if (!is_string($idInput) || preg_match('/^[1-9]\d*$/', $idInput) !== 1) {
    http_response_code(400);
    exit('A valid student record ID is required.');
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $csrfToken = $_POST['csrfToken'] ?? '';
    if (!is_string($csrfToken) || !hash_equals($_SESSION['detail_csrf'], $csrfToken)) {
        http_response_code(403);
        exit('The admission decision could not be verified. Reload the page and try again.');
    }

    $admittedValue = $_POST['admitted'] ?? null;
    if ($admittedValue !== null && (!is_string($admittedValue) || $admittedValue !== '1')) {
        http_response_code(422);
        exit('The admission decision is invalid.');
    }

    $newStatus = $admittedValue === '1' ? 'Admitted' : 'Undecided';
    try {
        $database = getDatabaseConnection();
        $update = $database->prepare('UPDATE students SET admissionStatus = :status WHERE id = :id');
        $update->execute([
            ':status' => $newStatus,
            ':id' => (int) $idInput,
        ]);
        if ($update->rowCount() === 0) {
            $exists = $database->prepare('SELECT 1 FROM students WHERE id = :id');
            $exists->execute([':id' => (int) $idInput]);
            if ($exists->fetchColumn() === false) {
                http_response_code(404);
                exit('Student record not found.');
            }
        }
    } catch (PDOException $exception) {
        error_log('Student admission decision update failed: ' . $exception->getMessage());
        http_response_code(500);
        exit('The admission decision could not be saved. Please try again later.');
    }

    header('Location: view.php?id=' . (int) $idInput . '&updated=1', true, 303);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET, POST');
    http_response_code(405);
    exit('Method not allowed.');
}

try {
    $database = getDatabaseConnection();
    $statement = $database->prepare('SELECT * FROM students WHERE id = :id');
    $statement->execute([':id' => (int) $idInput]);
    $student = $statement->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    error_log('Student detail query failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('Student details could not be loaded. Please try again later.');
}

if ($student === false) {
    http_response_code(404);
    exit('Student record not found.');
}

$fullName = trim(implode(' ', array_filter([
    $student['firstName'],
    $student['middleName'],
    $student['lastName'],
], static fn (string $part): bool => $part !== '')));

$imagePrefix = 'backend/uploads/profile-images/';
$imageUrl = null;
$profileImage = (string) $student['profileImage'];
if (
    preg_match('~^backend/uploads/profile-images/[a-f0-9]{32}\.(?:jpg|png|webp)$~D', $profileImage) === 1
    && is_file(dirname(__DIR__) . '/' . $profileImage)
) {
    $imageUrl = '../' . $imagePrefix . basename($profileImage);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($fullName) ?> | Student details</title>
    <link rel="stylesheet" href="dashboard.css">
</head>
<body>
    <main class="page">
        <a class="text-link back-link" href="index.php">← Back to dashboard</a>
        <section class="panel details-panel">
            <header class="details-header">
                <?php if ($imageUrl !== null): ?>
                    <img class="profile-image" src="<?= h($imageUrl) ?>" alt="Profile image of <?= h($fullName) ?>">
                <?php else: ?>
                    <div class="profile-placeholder" aria-hidden="true"><?= h(mb_strtoupper(mb_substr($fullName, 0, 1, 'UTF-8'), 'UTF-8')) ?></div>
                <?php endif; ?>
                <div>
                    <p class="eyebrow">Student record</p>
                    <h1><?= h($fullName) ?></h1>
                    <p class="status-badge"><?= h((string) $student['admissionStatus']) ?></p>
                </div>
            </header>

            <section aria-labelledby="personal-heading">
                <h2 id="personal-heading">Personal information</h2>
                <dl class="details-grid">
                    <div><dt>First name</dt><dd><?= h((string) $student['firstName']) ?></dd></div>
                    <div><dt>Middle name</dt><dd><?= h((string) $student['middleName']) ?></dd></div>
                    <div><dt>Last name</dt><dd><?= h((string) $student['lastName']) ?></dd></div>
                    <div><dt>Email</dt><dd><?= h((string) $student['email']) ?></dd></div>
                    <div><dt>Phone number</dt><dd><?= h((string) $student['phoneNumber']) ?></dd></div>
                    <div><dt>Date of birth</dt><dd><time datetime="<?= h((string) $student['dateOfBirth']) ?>"><?= h((string) $student['dateOfBirth']) ?></time></dd></div>
                    <div><dt>Gender</dt><dd><?= h(ucfirst((string) $student['gender'])) ?></dd></div>
                    <div><dt>State</dt><dd><?= h((string) $student['state']) ?></dd></div>
                    <div><dt>Local government</dt><dd><?= h((string) $student['localGovernment']) ?></dd></div>
                    <div class="wide-detail"><dt>Address</dt><dd><?= nl2br(h((string) $student['address'])) ?></dd></div>
                </dl>
            </section>

            <section aria-labelledby="admission-heading">
                <h2 id="admission-heading">Admission information</h2>
                <?php if (($_GET['updated'] ?? '') === '1'): ?>
                    <p class="notice" role="status">Admission decision saved.</p>
                <?php endif; ?>
                <dl class="details-grid">
                    <div><dt>Next of kin</dt><dd><?= h((string) $student['nextOfKin']) ?></dd></div>
                    <div><dt>JAMB score</dt><dd><?= (int) $student['jambScore'] ?></dd></div>
                    <div><dt>Admission status</dt><dd><?= h((string) $student['admissionStatus']) ?></dd></div>
                </dl>
                <form class="admission-decision" method="post" action="view.php?id=<?= (int) $student['id'] ?>">
                    <input type="hidden" name="csrfToken" value="<?= h($_SESSION['detail_csrf']) ?>">
                    <label class="admission-checkbox" for="admitted">
                        <input id="admitted" name="admitted" type="checkbox" value="1" <?= $student['admissionStatus'] === 'Admitted' ? 'checked' : '' ?>>
                        <span>Mark this student as admitted</span>
                    </label>
                    <p class="decision-help">Checked means Admitted; unchecked means Undecided.</p>
                    <button class="primary-button" type="submit">Save admission decision</button>
                </form>
            </section>
        </section>
    </main>
</body>
</html>
