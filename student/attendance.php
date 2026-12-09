
<?php

require __DIR__ . '/../includes/auth.php';
requireRole('student');

require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/attendance.php';

$pageTitle = 'My Attendance';

$userId = (int) $_SESSION['user_id'];

$month = $_GET['month'] ?? '';
$status = $_GET['status'] ?? '';

$allowedStatuses = [
    'present',
    'absent',
    'late',
    'excused'
];

if (!in_array($status, $allowedStatuses, true)) {
    $status = '';
}

if (
    $month !== ''
    && !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)
) {
    $month = '';
}

$sql = "
    SELECT *
    FROM attendance
    WHERE user_id = ?
";

$params = [$userId];

if ($month !== '') {

    $start = $month . '-01';

    $end = date(
        'Y-m-d',
        strtotime($start . ' +1 month')
    );

    $sql .= "
        AND attendance_date >= ?
        AND attendance_date < ?
    ";

    $params[] = $start;
    $params[] = $end;
}

if ($status !== '') {
    $sql .= " AND status = ?";
    $params[] = $status;
}

$sql .= " ORDER BY attendance_date DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$records = $stmt->fetchAll();

$stats = getStudentStats($pdo, $userId);

require __DIR__ . '/../includes/header.php';

?>

<section class="welcome-section">

    <div>

        <span class="section-eyebrow">
            ATTENDANCE HISTORY
        </span>

        <h1>My Attendance</h1>

        <p>
            View and filter your personal attendance records.
        </p>

    </div>

</section>

<section class="stats-grid">

    <article class="stat-card">

        <div class="stat-top">
            <span>Overall Attendance</span>
            <div class="stat-icon blue">
                <i data-lucide="chart-pie"></i>
            </div>
        </div>

        <h2>
            <?= $stats['percentage'] !== null
                ? $stats['percentage'] . '%' : 'N/A' ?>
        </h2>

        <p>All recorded eligible days</p>

    </article>

    <article class="stat-card">

        <div class="stat-top">
            <span>Days Attended</span>
            <div class="stat-icon green">
                <i data-lucide="calendar-check"></i>
            </div>
        </div>

        <h2><?= $stats['attended'] ?></h2>

        <p>Present and late</p>

    </article>

    <article class="stat-card">

        <div class="stat-top">
            <span>Days Absent</span>
            <div class="stat-icon red">
                <i data-lucide="calendar-x"></i>
            </div>
        </div>

        <h2><?= $stats['absent'] ?></h2>

        <p>Recorded absences</p>

    </article>

    <article class="stat-card">

        <div class="stat-top">
            <span>Excused Days</span>
            <div class="stat-icon orange">
                <i data-lucide="file-check"></i>
            </div>
        </div>

        <h2><?= $stats['excused'] ?></h2>

        <p>Excluded from attendance rate</p>

    </article>

</section>

<section class="dashboard-card">

    <div class="card-heading">

        <div>

            <h3>Attendance Records</h3>

            <p><?= count($records) ?> matching records</p>

        </div>

    </div>

    <form method="GET" class="filter-form">

        <div class="filter-group">

            <label for="month">Month</label>

            <input type="month"
                   id="month"
                   name="month"
                   value="<?= escape($month) ?>">

        </div>

        <div class="filter-group">

            <label for="status">Status</label>

            <select id="status" name="status">

                <option value="">All statuses</option>

                <?php foreach ($allowedStatuses as $option): ?>

                    <option
                        value="<?= escape($option) ?>"
                        <?= $status === $option ? 'selected' : '' ?>
                    >

                        <?= ucfirst(escape($option)) ?>

                    </option>

                <?php endforeach; ?>

            </select>

        </div>

        <button type="submit" class="primary-button">

            <i data-lucide="filter"></i>
            Apply Filters

        </button>

        <a href="/student/attendance.php"
           class="secondary-button">

            Reset

        </a>

    </form>

    <div class="table-wrapper">

        <table class="data-table">

            <thead>
                <tr>
                    <th>Date</th>
                    <th>Day</th>
                    <th>Check In</th>
                    <th>Check Out</th>
                    <th>Status</th>
                    <th>Method</th>
                    <th>Remarks</th>
                </tr>
            </thead>

            <tbody>

                <?php if (!$records): ?>

                    <tr>

                        <td colspan="7" class="empty-state">
                            No matching attendance records.
                        </td>

                    </tr>

                <?php endif; ?>

                <?php foreach ($records as $record): ?>

                    <tr>

                        <td>
                            <?= date(
                                'd M Y',
                                strtotime($record['attendance_date'])
                            ) ?>
                        </td>

                        <td>
                            <?= date(
                                'l',
                                strtotime($record['attendance_date'])
                            ) ?>
                        </td>

                        <td>
                            <?= formatAttendanceTime(
                                $record['check_in_time']
                            ) ?>
                        </td>

                        <td>
                            <?= formatAttendanceTime(
                                $record['check_out_time']
                            ) ?>
                        </td>

                        <td>

                            <span class="status-badge <?= escape($record['status']) ?>">
                                <?= ucfirst(escape($record['status'])) ?>
                            </span>

                        </td>

                        <td>
                            <?= strtoupper(escape($record['method'])) ?>
                        </td>

                        <td>
                            <?= escape($record['remarks'] ?? '—') ?>
                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    </div>

</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
