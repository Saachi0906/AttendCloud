
<?php

require __DIR__ . '/../includes/auth.php';
requireRole('admin');

require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/attendance.php';

$pageTitle = 'RFID Scanner';

$today = date('Y-m-d');

$workingDay = isWorkingDay($pdo, $today);

$cards = $pdo->query("
    SELECT
        r.card_number,
        u.name,
        u.roll_number
    FROM rfid_cards r
    INNER JOIN users u ON u.id = r.user_id
    WHERE r.is_active = 1
    AND u.is_active = 1
    AND u.role = 'student'
    ORDER BY u.name
")->fetchAll();

$stmt = $pdo->prepare("
    SELECT
        u.name,
        u.roll_number,
        r.card_number,
        a.check_in_time,
        a.check_out_time,
        a.status
    FROM attendance a
    INNER JOIN users u ON u.id = a.user_id
    LEFT JOIN rfid_cards r ON r.user_id = u.id
    WHERE a.attendance_date = ?
    AND a.method = 'rfid'
    ORDER BY COALESCE(
        a.check_out_time,
        a.check_in_time
    ) DESC
    LIMIT 10
");

$stmt->execute([$today]);

$recentScans = $stmt->fetchAll();

$checkInStart = getSetting(
    $pdo,
    'check_in_start',
    '08:00:00'
);

$checkInEnd = getSetting(
    $pdo,
    'check_in_end',
    '12:00:00'
);

$lateAfter = getSetting(
    $pdo,
    'late_after',
    '09:15:00'
);

$checkOutStart = getSetting(
    $pdo,
    'check_out_start',
    getSetting($pdo, 'check_out_time', '16:00:00')
);

$checkOutEnd = getSetting(
    $pdo,
    'check_out_end',
    '17:00:00'
);

require __DIR__ . '/../includes/header.php';

?>

<section class="welcome-section">

    <div>

        <span class="section-eyebrow">
            CONTACTLESS ATTENDANCE
        </span>

        <h1>RFID Attendance Scanner</h1>

        <p>
            Simulate RFID-based student check-in and check-out.
        </p>

    </div>

    <span class="simulation-label">

        <i data-lucide="cpu"></i>

        Simulation Mode

    </span>

</section>

<?php if (!$workingDay): ?>

    <div class="feedback-banner warning">

        <i data-lucide="calendar-off"></i>

        Today is not a scheduled working day.
        Attendance scans will be rejected.

    </div>

<?php endif; ?>

<section class="rfid-layout">

    <!-- SCANNER -->

    <article class="dashboard-card">

        <div class="card-heading">

            <div>
                <h3>Virtual RFID Reader</h3>
                <p>Enter or select a student RFID card.</p>
            </div>

            <div class="stat-icon blue">
                <i data-lucide="scan-line"></i>
            </div>

        </div>

        <div class="scanner-device" id="scannerDevice">

            <div class="scanner-clock" id="scannerClock">
                <?= date('h:i:s A') ?>
            </div>

            <div class="scanner-rings">

                <div class="scanner-ring ring-one"></div>

                <div class="scanner-ring ring-two"></div>

                <div class="scanner-ring ring-three"></div>

                <div class="scanner-card-icon">

                    <i data-lucide="credit-card"></i>

                </div>

            </div>

            <div class="scanner-indicator">

                <span class="scanner-light"></span>

                <span id="scannerStatus">
                    Ready to scan
                </span>

            </div>

        </div>

        <form id="rfidForm">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= escape(csrfToken()) ?>"
            >

            <div class="form-group">

                <label for="demoCard">
                    Select a Demo Student
                </label>

                <select id="demoCard">

                    <option value="">
                        Choose a student
                    </option>

                    <?php foreach ($cards as $card): ?>

                        <option value="<?= escape($card['card_number']) ?>">

                            <?= escape($card['name']) ?>

                            —

                            <?= escape($card['card_number']) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="form-group">

                <label for="cardNumber">
                    RFID Card Number
                </label>

                <input
                    type="text"
                    name="card_number"
                    id="cardNumber"
                    placeholder="Example: RFID-0001"
                    maxlength="50"
                    autocomplete="off"
                    required
                >

            </div>

            <div class="scanner-buttons">

                <button
                    type="submit"
                    name="action"
                    value="check_in"
                    class="primary-button"
                >

                    <i data-lucide="log-in"></i>
                    Scan Check In

                </button>

                <button
                    type="submit"
                    name="action"
                    value="check_out"
                    class="secondary-button"
                >

                    <i data-lucide="log-out"></i>
                    Scan Check Out

                </button>

            </div>

        </form>

    </article>

    <!-- SCAN RESULT -->

    <article class="dashboard-card">

        <div class="card-heading">

            <div>

                <h3>Scan Result</h3>

                <p>Student identification and attendance status</p>

            </div>

        </div>

        <div
            id="scanResult"
            class="scan-result idle"
            aria-live="polite"
        >

            <div class="scan-result-icon">

                <i data-lucide="contactless"></i>

            </div>

            <h3>Waiting for RFID card</h3>

            <p>
                Scan a card to display student information.
            </p>

        </div>

        <div class="scanner-hours">

            <h4>Attendance Schedule</h4>

            <div>

                <span>Check-in window</span>

                <strong>
                    <?= date('h:i A', strtotime($checkInStart)) ?>
                    –
                    <?= date('h:i A', strtotime($checkInEnd)) ?>
                </strong>

            </div>

            <div>

                <span>Late after</span>

                <strong>
                    <?= date('h:i A', strtotime($lateAfter)) ?>
                </strong>

            </div>

            <div>

                <span>Check-out window</span>

                <strong>
                    <?= date('h:i A', strtotime($checkOutStart)) ?>
                    –
                    <?= date('h:i A', strtotime($checkOutEnd)) ?>
                </strong>

            </div>

        </div>

    </article>

</section>

<!-- RECENT SCANS -->

<section class="dashboard-card">

    <div class="card-heading">

        <div>

            <h3>Recent RFID Attendance</h3>

            <p>Today's latest RFID attendance records</p>

        </div>

        <a
            href="/admin/attendance.php"
            class="secondary-button"
        >

            View Attendance

            <i data-lucide="arrow-right"></i>

        </a>

    </div>

    <div class="table-wrapper">

        <table class="data-table">

            <thead>

                <tr>

                    <th>Student</th>
                    <th>RFID Card</th>
                    <th>Check In</th>
                    <th>Check Out</th>
                    <th>Status</th>

                </tr>

            </thead>

            <tbody id="recentScansBody">

                <?php if (!$recentScans): ?>

                    <tr id="emptyScans">

                        <td colspan="5" class="empty-state">

                            No RFID attendance recorded today.

                        </td>

                    </tr>

                <?php endif; ?>

                <?php foreach ($recentScans as $scan): ?>

                    <tr data-roll="<?= escape($scan['roll_number']) ?>">

                        <td>

                            <div class="table-student">

                                <div class="table-avatar">

                                    <?= escape(strtoupper(
                                        substr($scan['name'], 0, 1)
                                    )) ?>

                                </div>

                                <div>

                                    <strong>
                                        <?= escape($scan['name']) ?>
                                    </strong>

                                    <small>
                                        <?= escape($scan['roll_number']) ?>
                                    </small>

                                </div>

                            </div>

                        </td>

                        <td>
                            <?= escape($scan['card_number'] ?? '—') ?>
                        </td>

                        <td>
                            <?= formatAttendanceTime($scan['check_in_time']) ?>
                        </td>

                        <td>
                            <?= formatAttendanceTime($scan['check_out_time']) ?>
                        </td>

                        <td>

                            <span class="status-badge <?= escape($scan['status']) ?>">

                                <?= ucfirst(escape($scan['status'])) ?>

                            </span>

                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    </div>

</section>

<div class="scanner-info-note">

    <i data-lucide="info"></i>

    <p>

        This virtual reader simulates RFID card identification.
        Attendance is processed by the PHP backend and stored
        in MySQL. No physical RFID hardware is connected.

    </p>

</div>

<script src="/assets/js/rfid.js"></script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
