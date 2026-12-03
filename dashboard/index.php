<?php
declare(strict_types=1);

require_once __DIR__ . '/_local-only.php';
require_once dirname(__DIR__) . '/backend/database.php';

session_start();
if (!isset($_SESSION['dashboard_csrf'])) {
    $_SESSION['dashboard_csrf'] = bin2hex(random_bytes(32));
}

$statuses = ['Undecided', 'Admitted'];
$genders = ['female', 'male', 'another'];

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function showDashboardError(int $statusCode, string $message): void
{
    http_response_code($statusCode);
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Dashboard error</title><link rel="stylesheet" href="dashboard.css"></head><body><main class="page"><section class="panel"><h1>Dashboard error</h1><p>' . h($message) . '</p><a class="button-link" href="index.php">Return to dashboard</a></section></main></body></html>';
    exit;
}

function postedString(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $csrfToken = postedString('csrfToken');
    if (!hash_equals($_SESSION['dashboard_csrf'], $csrfToken)) {
        showDashboardError(403, 'The status update request could not be verified. Reload the dashboard and try again.');
    }

    $studentId = postedString('studentId');
    $newStatus = postedString('admissionStatus');
    if (preg_match('/^[1-9]\d*$/', $studentId) !== 1 || !in_array($newStatus, $statuses, true)) {
        showDashboardError(422, 'Select a valid student and admission status.');
    }

    try {
        $database = getDatabaseConnection();
        $statement = $database->prepare('UPDATE students SET admissionStatus = :status WHERE id = :id');
        $statement->execute([
            ':status' => $newStatus,
            ':id' => (int) $studentId,
        ]);
    } catch (PDOException $exception) {
        error_log('Student dashboard status update failed: ' . $exception->getMessage());
        showDashboardError(500, 'The admission status could not be updated. Please try again later.');
    }

    $redirectFilters = [];
    foreach (['name', 'status', 'gender', 'jambScore'] as $filterKey) {
        $filterValue = $_GET[$filterKey] ?? '';
        if (is_string($filterValue) && $filterValue !== '') {
            $redirectFilters[$filterKey] = $filterValue;
        }
    }
    $redirectFilters['updated'] = '1';
    header('Location: index.php?' . http_build_query($redirectFilters), true, 303);
    exit;
}

$nameFilter = $_GET['name'] ?? '';
$statusFilter = $_GET['status'] ?? '';
$genderFilter = $_GET['gender'] ?? '';
$jambScoreFilter = $_GET['jambScore'] ?? '';

foreach ([
    'name' => &$nameFilter,
    'status' => &$statusFilter,
    'gender' => &$genderFilter,
    'jambScore' => &$jambScoreFilter,
] as $filterName => &$filterValue) {
    if (!is_string($filterValue)) {
        showDashboardError(400, 'A filter value is invalid. Clear the filters and try again.');
    }
}
unset($filterValue);

if (mb_strlen($nameFilter, 'UTF-8') > 120) {
    showDashboardError(400, 'Name search must be 120 characters or fewer.');
}
if ($statusFilter !== '' && !in_array($statusFilter, $statuses, true)) {
    showDashboardError(400, 'Select a valid admission-status filter.');
}
if ($genderFilter !== '' && !in_array($genderFilter, $genders, true)) {
    showDashboardError(400, 'Select a valid gender filter.');
}
if ($jambScoreFilter !== '' && (
    preg_match('/^\d{1,3}$/', $jambScoreFilter) !== 1
    || (int) $jambScoreFilter > 400
)) {
    showDashboardError(400, 'JAMB score filter must be a whole number between 0 and 400.');
}

$conditions = [];
$parameters = [];
if ($nameFilter !== '') {
    $escapedName = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $nameFilter);
    $conditions[] = "CONCAT_WS(' ', firstName, NULLIF(middleName, ''), lastName) LIKE :name ESCAPE '!'";
    $parameters[':name'] = '%' . $escapedName . '%';
}
if ($statusFilter !== '') {
    $conditions[] = 'admissionStatus = :status';
    $parameters[':status'] = $statusFilter;
}
if ($genderFilter !== '') {
    $conditions[] = 'gender = :gender';
    $parameters[':gender'] = $genderFilter;
}
if ($jambScoreFilter !== '') {
    $conditions[] = 'jambScore = :jambScore';
    $parameters[':jambScore'] = (int) $jambScoreFilter;
}

$sql = 'SELECT id, firstName, middleName, lastName, gender, jambScore, admissionStatus FROM students';
if ($conditions !== []) {
    $sql .= ' WHERE ' . implode(' AND ', $conditions);
}
$sql .= ' ORDER BY lastName, firstName, id';

try {
    $database = getDatabaseConnection();
    $statement = $database->prepare($sql);
    $statement->execute($parameters);
    $students = $statement->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    error_log('Student dashboard query failed: ' . $exception->getMessage());
    showDashboardError(500, 'Student records could not be loaded. Please try again later.');
}

$filterQuery = http_build_query(array_filter([
    'name' => $nameFilter,
    'status' => $statusFilter,
    'gender' => $genderFilter,
    'jambScore' => $jambScoreFilter,
], static fn (string $value): bool => $value !== ''));
if ($filterQuery !== '') {
    $filterQuery = '?' . $filterQuery;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard | PabTech</title>
    <link rel="stylesheet" href="dashboard.css">
</head>
<body>
    <main class="page">
        <header class="page-header">
            <div>
                <p class="eyebrow">PabTech Student Portal</p>
                <h1>Student dashboard</h1>
                <p>Review student records and admission status.</p>
            </div>
            <nav class="page-nav" aria-label="Page navigation">
                <a href="../landingPage/landingPage.html">Home</a>
                <a href="../landingPage/formRegistration/formRegistration.php">Registration form</a>
            </nav>
        </header>

        <?php if (($_GET['updated'] ?? '') === '1'): ?>
            <p class="notice" role="status">Admission status updated.</p>
        <?php endif; ?>

        <section class="panel" aria-labelledby="filters-heading">
            <h2 id="filters-heading">Filter students</h2>
            <form class="filters" method="get" action="index.php">
                <div class="field">
                    <label for="name-filter">Name</label>
                    <input id="name-filter" name="name" type="search" value="<?= h($nameFilter) ?>" placeholder="Search by name">
                </div>
                <div class="field">
                    <label for="status-filter">Admission status</label>
                    <select id="status-filter" name="status">
                        <option value="">All statuses</option>
                        <?php foreach ($statuses as $status): ?>
                            <option value="<?= h($status) ?>" <?= $statusFilter === $status ? 'selected' : '' ?>><?= h($status) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="gender-filter">Gender</label>
                    <select id="gender-filter" name="gender">
                        <option value="">All genders</option>
                        <?php foreach ($genders as $gender): ?>
                            <option value="<?= h($gender) ?>" <?= $genderFilter === $gender ? 'selected' : '' ?>><?= h(ucfirst($gender)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="jamb-score-filter">JAMB score</label>
                    <input id="jamb-score-filter" name="jambScore" type="number" min="0" max="400" step="1" value="<?= h($jambScoreFilter) ?>" placeholder="Exact score">
                </div>
                <div class="filter-actions">
                    <button class="primary-button" type="submit">Apply filters</button>
                    <a class="text-link" href="index.php">Clear filters</a>
                </div>
            </form>
            <p class="result-count"><?= count($students) ?> student record<?= count($students) === 1 ? '' : 's' ?> found</p>
        </section>

        <section class="panel" aria-labelledby="records-heading">
            <h2 id="records-heading">Student records</h2>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Name</th>
                            <th scope="col">Gender</th>
                            <th scope="col">JAMB score</th>
                            <th scope="col">Admission status</th>
                            <th scope="col"><span class="visually-hidden">Record actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($students === []): ?>
                            <tr><td class="empty-state" colspan="5">No student records match those filters.</td></tr>
                        <?php else: ?>
                            <?php foreach ($students as $student): ?>
                                <?php $fullName = trim(implode(' ', array_filter([
                                    $student['firstName'],
                                    $student['middleName'],
                                    $student['lastName'],
                                ], static fn (string $part): bool => $part !== ''))); ?>
                                <tr>
                                    <td><?= h($fullName) ?></td>
                                    <td><?= h(ucfirst((string) $student['gender'])) ?></td>
                                    <td><?= (int) $student['jambScore'] ?></td>
                                    <td>
                                        <form class="status-form" method="post" action="index.php<?= h($filterQuery) ?>">
                                            <input type="hidden" name="csrfToken" value="<?= h($_SESSION['dashboard_csrf']) ?>">
                                            <input type="hidden" name="studentId" value="<?= (int) $student['id'] ?>">
                                            <label class="visually-hidden" for="status-<?= (int) $student['id'] ?>">Admission status for <?= h($fullName) ?></label>
                                            <select id="status-<?= (int) $student['id'] ?>" name="admissionStatus">
                                                <?php foreach ($statuses as $status): ?>
                                                    <option value="<?= h($status) ?>" <?= $student['admissionStatus'] === $status ? 'selected' : '' ?>><?= h($status) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button class="small-button" type="submit">Update</button>
                                        </form>
                                    </td>
                                    <td><a class="view-link" href="view.php?id=<?= (int) $student['id'] ?>">View details</a></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</body>
</html>
