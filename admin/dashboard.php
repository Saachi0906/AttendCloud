
<?php

require __DIR__ . '/../includes/auth.php';

requireRole('admin');

require __DIR__ . '/../config/database.php';

$pageTitle = 'Dashboard';
$today = date('Y-m-d');

// =========================================
// TOTAL ACTIVE STUDENTS
// =========================================

$totalStudents = (int) $pdo->query("
    SELECT COUNT(*)
    FROM users
    WHERE role = 'student'
    AND is_active = 1
")->fetchColumn();

// =========================================
// TODAY'S ATTENDANCE
// =========================================

$stmt = $pdo->prepare("
    SELECT a.status, COUNT(*) AS total
    FROM attendance a
    JOIN users u ON a.user_id = u.id
    WHERE a.attendance_date = ?
    AND u.role = 'student'
    AND u.is_active = 1
    GROUP BY a.status
");

$stmt->execute([$today]);

$todayStats = [
    'present' => 0,
    'absent' => 0,
    'late' => 0,
    'excused' => 0
];

foreach ($stmt->fetchAll() as $record) {
    $todayStats[$record['status']] = (int) $record['total'];
}

$presentToday = $todayStats['present'];
$absentToday = $todayStats['absent'];
$lateToday = $todayStats['late'];

$unmarkedToday = max(
    0,
    $totalStudents - array_sum($todayStats)
);

// =========================================
// ATTENDANCE RATE - LAST 30 DAYS
// =========================================

$startDate = date('Y-m-d', strtotime('-30 days'));

$stmt = $pdo->prepare("
    SELECT
        COUNT(*) AS total,
        SUM(a.status IN ('present', 'late')) AS attended
    FROM attendance a
    JOIN users u ON a.user_id = u.id
    JOIN working_days w
        ON w.working_date = a.attendance_date
    WHERE a.attendance_date >= ?
    AND a.attendance_date < ?
    AND w.is_working_day = 1
    AND u.role = 'student'
    AND u.is_active = 1
    AND a.status != 'excused'
");

$stmt->execute([$startDate, $today]);

$rateData = $stmt->fetch();

$totalRecords = (int) $rateData['total'];
$attendedRecords = (int) $rateData['attended'];

$attendanceRate = $totalRecords > 0
    ? round(($attendedRecords / $totalRecords) * 100, 1)
    : 0;

// =========================================
// WEEKLY ATTENDANCE CHART
// =========================================

$weekStart = date('Y-m-d', strtotime('-6 days'));

$stmt = $pdo->prepare("
    SELECT
        a.attendance_date,
        SUM(a.status = 'present') AS present,
        SUM(a.status = 'absent') AS absent,
        SUM(a.status = 'late') AS late
    FROM attendance a
    JOIN users u ON a.user_id = u.id
    WHERE a.attendance_date BETWEEN ? AND ?
    AND u.role = 'student'
    AND u.is_active = 1
    GROUP BY a.attendance_date
    ORDER BY a.attendance_date
");

$stmt->execute([$weekStart, $today]);

$weeklyRecords = [];

foreach ($stmt->fetchAll() as $record) {
    $weeklyRecords[$record['attendance_date']] = $record;
}

$chartLabels = [];
$presentData = [];
$absentData = [];
$lateData = [];

for ($i = 6; $i >= 0; $i--) {

    $date = date('Y-m-d', strtotime("-$i days"));

    $chartLabels[] = date('D, d M', strtotime($date));

    $presentData[] = (int) (
        $weeklyRecords[$date]['present'] ?? 0
    );

    $absentData[] = (int) (
        $weeklyRecords[$date]['absent'] ?? 0
    );

    $lateData[] = (int) (
        $weeklyRecords[$date]['late'] ?? 0
    );
}

// =========================================
// RECENT ATTENDANCE RECORDS
// =========================================

$recentAttendance = $pdo->query("
    SELECT
        a.*,
        u.name,
        u.roll_number,
        u.department
    FROM attendance a
    JOIN users u ON a.user_id = u.id
    WHERE u.role = 'student'
    ORDER BY a.attendance_date DESC, a.id DESC
    LIMIT 8
")->fetchAll();

// =========================================
// DASHBOARD STAT CARDS
// =========================================

$statCards = [
    [
        'label' => 'Total Students',
        'value' => $totalStudents,
        'icon' => 'users',
        'color' => 'blue',
        'description' => 'Active student accounts'
    ],
    [
        'label' => 'Present Today',
        'value' => $presentToday,
        'icon' => 'user-check',
        'color' => 'green',
        'description' => 'On-time attendance'
    ],
    [
        'label' => 'Absent Today',
        'value' => $absentToday,
        'icon' => 'user-x',
        'color' => 'red',
        'description' => 'Recorded absences'
    ],
    [
        'label' => 'Late Arrivals',
        'value' => $lateToday,
        'icon' => 'clock',
        'color' => 'orange',
        'description' => 'Late check-ins'
    ]
];

require __DIR__ . '/../includes/header.php';

?>

<section class="welcome-section">

    <div>

        <span class="section-eyebrow">
            ATTENDANCE OVERVIEW
        </span>

        <h1>
            Welcome back, <?= escape($_SESSION['name']) ?>
        </h1>

        <p>
            Here's what's happening with attendance today.
        </p>

    </div>

    <a href="/admin/rfid.php" class="primary-button">
        <i data-lucide="scan-line"></i>
        Open RFID Scanner
    </a>

</section>

<!-- STATISTICS CARDS -->

<section class="stats-grid">

    <?php foreach ($statCards as $card): ?>

        <article class="stat-card">

            <div class="stat-top">

                <span><?= escape($card['label']) ?></span>

                <div class="stat-icon <?= escape($card['color']) ?>">
                    <i data-lucide="<?= escape($card['icon']) ?>"></i>
                </div>

            </div>

            <h2><?= $card['value'] ?></h2>

            <p><?= escape($card['description']) ?></p>

        </article>

    <?php endforeach; ?>

</section>

<?php if ($unmarkedToday > 0): ?>

    <div class="info-banner">

        <i data-lucide="info"></i>

        <span>
            Attendance has not yet been marked for
            <strong><?= $unmarkedToday ?> students</strong>
            today.
        </span>

    </div>

<?php endif; ?>

<!-- CHARTS -->

<section class="charts-grid">

    <article class="dashboard-card">

        <div class="card-heading">

            <div>
                <h3>Weekly Attendance</h3>
                <p>Attendance trends over the last 7 days</p>
            </div>

            <div class="card-icon">
                <i data-lucide="chart-column"></i>
            </div>

        </div>

        <div class="chart-container">
            <canvas id="weeklyAttendanceChart"></canvas>
        </div>

    </article>

    <article class="dashboard-card">

        <div class="card-heading">

            <div>
                <h3>Attendance Rate</h3>
                <p>Last 30 completed days</p>
            </div>

        </div>

        <div class="donut-container">

            <canvas id="attendanceRateChart"></canvas>

            <div class="donut-center">

                <strong>
                    <?= $totalRecords > 0
                        ? $attendanceRate . '%'
                        : 'N/A' ?>
                </strong>

                <span>Recorded attendance</span>

            </div>

        </div>

        <div class="chart-legend">

            <span>
                <i class="legend-dot green-dot"></i>
                Attended
            </span>

            <span>
                <i class="legend-dot red-dot"></i>
                Absent
            </span>

        </div>

    </article>

</section>

<!-- QUICK ACTIONS -->

<section class="dashboard-card quick-actions-section">

    <div class="card-heading">

        <div>
            <h3>Quick Actions</h3>
            <p>Manage your attendance workspace</p>
        </div>

    </div>

    <div class="quick-actions-grid">

        <a href="/admin/students.php" class="quick-action">

            <div class="stat-icon blue">
                <i data-lucide="user-plus"></i>
            </div>

            <div>
                <strong>Manage Students</strong>
                <span>Add and edit student accounts</span>
            </div>

            <i data-lucide="chevron-right" class="action-arrow"></i>

        </a>

        <a href="/admin/attendance.php" class="quick-action">

            <div class="stat-icon green">
                <i data-lucide="calendar-check"></i>
            </div>

            <div>
                <strong>Mark Attendance</strong>
                <span>View and update daily records</span>
            </div>

            <i data-lucide="chevron-right" class="action-arrow"></i>

        </a>

        <a href="/admin/reports.php" class="quick-action">

            <div class="stat-icon orange">
                <i data-lucide="file-chart-column"></i>
            </div>

            <div>
                <strong>Generate Reports</strong>
                <span>Analyze attendance performance</span>
            </div>

            <i data-lucide="chevron-right" class="action-arrow"></i>

        </a>

    </div>

</section>

<!-- RECENT ATTENDANCE TABLE -->

<section class="dashboard-card">

    <div class="card-heading">

        <div>
            <h3>Recent Attendance</h3>
            <p>Latest student attendance records</p>
        </div>

        <a href="/admin/attendance.php" class="text-button">
            View all
            <i data-lucide="arrow-right"></i>
        </a>

    </div>

    <div class="table-wrapper">

        <table class="data-table">

            <thead>
                <tr>
                    <th>Student</th>
                    <th>Roll Number</th>
                    <th>Date</th>
                    <th>Check In</th>
                    <th>Check Out</th>
                    <th>Status</th>
                    <th>Method</th>
                </tr>
            </thead>

            <tbody>

                <?php if (empty($recentAttendance)): ?>

                    <tr>
                        <td colspan="7" class="empty-state">
                            No attendance records found.
                        </td>
                    </tr>

                <?php endif; ?>

                <?php foreach ($recentAttendance as $record): ?>

                    <tr>

                        <td>

                            <div class="table-student">

                                <div class="table-avatar">
                                    <?= escape(strtoupper(substr($record['name'], 0, 1))) ?>
                                </div>

                                <div>

                                    <strong>
                                        <?= escape($record['name']) ?>
                                    </strong>

                                    <small>
                                        <?= escape($record['department']) ?>
                                    </small>

                                </div>

                            </div>

                        </td>

                        <td>
                            <?= escape($record['roll_number']) ?>
                        </td>

                        <td>
                            <?= date('d M Y', strtotime($record['attendance_date'])) ?>
                        </td>

                        <td>
                            <?= $record['check_in_time']
                                ? date('h:i A', strtotime($record['check_in_time']))
                                : '—' ?>
                        </td>

                        <td>
                            <?= $record['check_out_time']
                                ? date('h:i A', strtotime($record['check_out_time']))
                                : '—' ?>
                        </td>

                        <td>

                            <span class="status-badge <?= escape($record['status']) ?>">
                                <?= ucfirst(escape($record['status'])) ?>
                            </span>

                        </td>

                        <td>
                            <?= strtoupper(escape($record['method'])) ?>
                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    </div>

</section>

<script>

window.attendanceChartData = <?= json_encode([
    'labels' => $chartLabels,
    'present' => $presentData,
    'absent' => $absentData,
    'late' => $lateData,
    'rate' => $attendanceRate,
    'totalRecords' => $totalRecords
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
