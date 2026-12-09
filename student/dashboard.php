
<?php

require __DIR__ . '/../includes/auth.php';
requireRole('student');

require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/attendance.php';

$pageTitle = 'Student Dashboard';

$userId = (int) $_SESSION['user_id'];

$stats = getStudentStats($pdo, $userId);
$todayRecord = getTodayAttendance($pdo, $userId);

$threshold = (float) getSetting(
    $pdo,
    'attendance_threshold',
    '75'
);

$workingToday = isWorkingDay($pdo, date('Y-m-d'));

$flash = $_SESSION['attendance_flash'] ?? null;

unset($_SESSION['attendance_flash']);

$firstName = explode(' ', $_SESSION['name'])[0];

$checkedIn = !empty($todayRecord['check_in_time']);
$checkedOut = !empty($todayRecord['check_out_time']);

$percentage = $stats['percentage'];

$belowThreshold = $percentage !== null
    && $percentage < $threshold;

// Recent attendance records

$stmt = $pdo->prepare("
    SELECT *
    FROM attendance
    WHERE user_id = ?
    ORDER BY attendance_date DESC
    LIMIT 7
");

$stmt->execute([$userId]);

$recentAttendance = $stmt->fetchAll();

// RFID card

$stmt = $pdo->prepare("
    SELECT *
    FROM rfid_cards
    WHERE user_id = ?
    AND is_active = 1
");

$stmt->execute([$userId]);

$rfid = $stmt->fetch();

// Unread notifications

$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM notifications
    WHERE user_id = ?
    AND is_read = 0
");

$stmt->execute([$userId]);

$unreadCount = (int) $stmt->fetchColumn();

$cards = [
    [
        'label' => 'Attendance Rate',
        'value' => $percentage !== null
            ? $percentage . '%' : 'N/A',
        'icon' => 'chart-pie',
        'color' => 'blue',
        'description' => 'Overall recorded attendance'
    ],
    [
        'label' => 'Days Attended',
        'value' => $stats['attended'],
        'icon' => 'calendar-check',
        'color' => 'green',
        'description' => 'Present and late days'
    ],
    [
        'label' => 'Days Absent',
        'value' => $stats['absent'],
        'icon' => 'calendar-x',
        'color' => 'red',
        'description' => 'Recorded absences'
    ],
    [
        'label' => 'Late Arrivals',
        'value' => $stats['late'],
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
            YOUR ATTENDANCE WORKSPACE
        </span>

        <h1>
            Welcome back, <?= escape($firstName) ?>!
        </h1>

        <p>
            Track your attendance and stay on top of your progress.
        </p>

    </div>

    <a href="/student/attendance.php" class="primary-button">
        <i data-lucide="calendar-days"></i>
        View Attendance
    </a>

</section>

<?php if ($flash): ?>

    <div class="feedback-banner <?= escape($flash['type']) ?>">
        <i data-lucide="info"></i>
        <?= escape($flash['message']) ?>
    </div>

<?php endif; ?>

<?php if ($belowThreshold): ?>

    <div class="feedback-banner warning">

        <i data-lucide="triangle-alert"></i>

        <span>
            Your attendance is below the required
            <?= $threshold ?>%.
            Please improve your attendance.
        </span>

    </div>

<?php endif; ?>

<section class="stats-grid">

    <?php foreach ($cards as $card): ?>

        <article class="stat-card">

            <div class="stat-top">

                <span><?= escape($card['label']) ?></span>

                <div class="stat-icon <?= escape($card['color']) ?>">
                    <i data-lucide="<?= escape($card['icon']) ?>"></i>
                </div>

            </div>

            <h2><?= escape((string) $card['value']) ?></h2>

            <p><?= escape($card['description']) ?></p>

        </article>

    <?php endforeach; ?>

</section>

<section class="student-overview-grid">

    <!-- TODAY'S ATTENDANCE -->

    <article class="today-card">

        <div class="today-card-heading">

            <div>

                <h3>Today's Attendance</h3>

                <p><?= date('l, d F Y') ?></p>

            </div>

            <span class="today-status">

                <?php if ($todayRecord): ?>

                    <?= ucfirst(escape($todayRecord['status'])) ?>

                <?php elseif (!$workingToday): ?>

                    Holiday

                <?php else: ?>

                    Not marked

                <?php endif; ?>

            </span>

        </div>

        <div class="live-clock" id="liveClock">
            <?= date('h:i:s A') ?>
        </div>

        <div class="attendance-times">

            <div>

                <span>
                    <i data-lucide="log-in"></i>
                    Check-in time
                </span>

                <strong>
                    <?= formatAttendanceTime(
                        $todayRecord['check_in_time'] ?? null
                    ) ?>
                </strong>

            </div>

            <div>

                <span>
                    <i data-lucide="log-out"></i>
                    Check-out time
                </span>

                <strong>
                    <?= formatAttendanceTime(
                        $todayRecord['check_out_time'] ?? null
                    ) ?>
                </strong>

            </div>

        </div>

        <div class="attendance-action-buttons">

            <form method="POST" action="/api/attendance.php">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= escape(csrfToken()) ?>">

                <input type="hidden"
                       name="action"
                       value="check_in">

                <button
                    type="submit"
                    class="checkin-button"
                    <?= ($todayRecord || !$workingToday)
                        ? 'disabled' : '' ?>
                >

                    <i data-lucide="log-in"></i>
                    Check In

                </button>

            </form>

            <form method="POST" action="/api/attendance.php">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= escape(csrfToken()) ?>">

                <input type="hidden"
                       name="action"
                       value="check_out">

                <button
                    type="submit"
                    class="checkout-button"
                    <?= (!$checkedIn || $checkedOut)
                        ? 'disabled' : '' ?>
                >

                    <i data-lucide="log-out"></i>
                    Check Out

                </button>

            </form>

        </div>

    </article>

    <!-- ATTENDANCE PROGRESS -->

    <article class="dashboard-card">

        <div class="card-heading">

            <div>
                <h3>Attendance Progress</h3>
                <p>Minimum requirement: <?= $threshold ?>%</p>
            </div>

        </div>

        <div class="donut-container">

            <canvas id="studentAttendanceChart"></canvas>

            <div class="donut-center">

                <strong>
                    <?= $percentage !== null
                        ? $percentage . '%' : 'N/A' ?>
                </strong>

                <span>Overall attendance</span>

            </div>

        </div>

        <div class="progress-message
            <?= $belowThreshold ? 'low' : 'good' ?>">

            <?php if ($percentage === null): ?>

                No attendance records yet.

            <?php elseif ($belowThreshold): ?>

                <i data-lucide="triangle-alert"></i>
                Below minimum requirement

            <?php else: ?>

                <i data-lucide="circle-check"></i>
                Meeting attendance requirement

            <?php endif; ?>

        </div>

    </article>

</section>

<!-- RFID AND NOTIFICATIONS -->

<section class="student-info-grid">

    <article class="dashboard-card student-info-card">

        <div class="stat-icon blue">
            <i data-lucide="credit-card"></i>
        </div>

        <div>

            <span>Assigned RFID Card</span>

            <h3>
                <?= escape($rfid['card_number'] ?? 'Not assigned') ?>
            </h3>

            <small>
                <?= $rfid
                    ? 'Active simulated RFID card'
                    : 'Contact your administrator' ?>
            </small>

        </div>

    </article>

    <a href="/student/notifications.php"
       class="dashboard-card student-info-card">

        <div class="stat-icon orange">
            <i data-lucide="bell"></i>
        </div>

        <div>

            <span>Notifications</span>

            <h3><?= $unreadCount ?> unread</h3>

            <small>View your attendance updates</small>

        </div>

        <i data-lucide="chevron-right"
           class="action-arrow"></i>

    </a>

</section>

<!-- RECENT ATTENDANCE -->

<section class="dashboard-card">

    <div class="card-heading">

        <div>
            <h3>Recent Attendance</h3>
            <p>Your latest attendance records</p>
        </div>

        <a href="/student/attendance.php" class="text-button">
            View all
            <i data-lucide="arrow-right"></i>
        </a>

    </div>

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
                </tr>
            </thead>

            <tbody>

                <?php if (!$recentAttendance): ?>

                    <tr>
                        <td colspan="6" class="empty-state">
                            No attendance records yet.
                        </td>
                    </tr>

                <?php endif; ?>

                <?php foreach ($recentAttendance as $record): ?>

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

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    </div>

</section>

<script>

document.addEventListener('DOMContentLoaded', () => {

    const clock = document.getElementById('liveClock');

    function updateClock() {

        clock.textContent = new Date().toLocaleTimeString(
            'en-IN',
            {
                timeZone: 'Asia/Kolkata',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: true
            }
        );
    }

    updateClock();
    setInterval(updateClock, 1000);

    const canvas = document.getElementById(
        'studentAttendanceChart'
    );

    const percentage = <?= json_encode($percentage) ?>;
    const threshold = <?= json_encode($threshold) ?>;

    if (canvas && typeof Chart !== 'undefined') {

        new Chart(canvas, {

            type: 'doughnut',

            data: {

                labels: percentage === null
                    ? ['No records']
                    : ['Attended', 'Absent'],

                datasets: [{

                    data: percentage === null
                        ? [100]
                        : [percentage, 100 - percentage],

                    backgroundColor: percentage === null
                        ? ['#e3e8ef']
                        : [
                            percentage >= threshold
                                ? '#38987d'
                                : '#c18a32',
                            '#e6ecf3'
                        ],

                    borderWidth: 0,
                    hoverOffset: 4

                }]

            },

            options: {

                responsive: true,
                maintainAspectRatio: false,
                cutout: '79%',

                plugins: {

                    legend: {
                        display: false
                    },

                    tooltip: {
                        enabled: percentage !== null
                    }

                }

            }

        });

    }

});

</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
