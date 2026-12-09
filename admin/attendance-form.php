
<?php

require __DIR__ . '/../includes/auth.php';
requireRole('admin');

require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/attendance.php';

$pageTitle = 'Edit Attendance';

$id = (int) ($_GET['id'] ?? 0);
$date = $_GET['date'] ?? date('Y-m-d');

if (!isValidAttendanceDate($date)) {
    http_response_code(400);
    exit('Invalid attendance date.');
}

$stmt = $pdo->prepare("
    SELECT
        id,
        name,
        email,
        roll_number,
        department,
        semester,
        is_active
    FROM users
    WHERE id = ?
    AND role = 'student'
    AND DATE(created_at) <= ?
");

$stmt->execute([$id, $date]);

$student = $stmt->fetch();

if (!$student) {
    http_response_code(404);
    exit('Student not found.');
}

$record = getAttendanceForDate(
    $pdo,
    $id,
    $date
);

if (
    !$record
    && (
        !$student['is_active']
        || !isWorkingDay($pdo, $date)
    )
) {
    http_response_code(403);
    exit('Attendance cannot be created for this student and date.');
}

$status = $record['status'] ?? 'present';

$checkIn = !empty($record['check_in_time'])
    ? date('H:i', strtotime($record['check_in_time']))
    : '';

$checkOut = !empty($record['check_out_time'])
    ? date('H:i', strtotime($record['check_out_time']))
    : '';

$flash = $_SESSION['admin_attendance_flash'] ?? null;

unset($_SESSION['admin_attendance_flash']);

require __DIR__ . '/../includes/header.php';

?>

<section class="welcome-section">

    <div>

        <span class="section-eyebrow">
            MANUAL ATTENDANCE
        </span>

        <h1>

            <?= $record
                ? 'Edit Attendance'
                : 'Mark Attendance' ?>

        </h1>

        <p>

            Manage an individual student's attendance record.

        </p>

    </div>

    <a
        href="/admin/attendance.php?date=<?= escape($date) ?>"
        class="secondary-button"
    >

        <i data-lucide="arrow-left"></i>
        Back to Attendance

    </a>

</section>

<?php if ($flash): ?>

    <div class="feedback-banner <?= escape($flash['type']) ?>">

        <i data-lucide="info"></i>

        <?= escape($flash['message']) ?>

    </div>

<?php endif; ?>

<section class="profile-banner">

    <div class="profile-avatar">

        <?= escape(strtoupper(
            substr($student['name'], 0, 1)
        )) ?>

    </div>

    <div>

        <h1><?= escape($student['name']) ?></h1>

        <p>

            <?= escape($student['roll_number']) ?>

            &bull;

            <?= escape($student['department']) ?>

            &bull;

            Semester <?= (int) $student['semester'] ?>

        </p>

        <span class="profile-role">

            <?= date('d F Y', strtotime($date)) ?>

        </span>

    </div>

</section>

<form method="POST"
      action="/api/admin-attendance.php"
      class="student-edit-form">

    <input
        type="hidden"
        name="csrf_token"
        value="<?= escape(csrfToken()) ?>"
    >

    <input type="hidden" name="action" value="save">

    <input
        type="hidden"
        name="student_id"
        value="<?= $id ?>"
    >

    <input
        type="hidden"
        name="date"
        value="<?= escape($date) ?>"
    >

    <section class="dashboard-card form-section">

        <div class="card-heading">

            <div>

                <h3>Attendance Details</h3>

                <p>

                    Select the appropriate attendance status.

                </p>

            </div>

            <div class="stat-icon blue">

                <i data-lucide="clipboard-check"></i>

            </div>

        </div>

        <div class="form-group">

            <label>Attendance Status</label>

            <div class="attendance-status-options">

                <?php

                $options = [
                    ['present', 'Present', 'user-check'],
                    ['absent', 'Absent', 'user-x'],
                    ['late', 'Late', 'clock'],
                    ['excused', 'Excused', 'file-check']
                ];

                ?>

                <?php foreach ($options as $option): ?>

                    <label class="attendance-status-option <?= escape($option[0]) ?>">

                        <input
                            type="radio"
                            name="status"
                            value="<?= escape($option[0]) ?>"
                            <?= $status === $option[0]
                                ? 'checked' : '' ?>
                            required
                        >

                        <i data-lucide="<?= escape($option[2]) ?>"></i>

                        <strong><?= escape($option[1]) ?></strong>

                    </label>

                <?php endforeach; ?>

            </div>

        </div>

        <div class="form-grid" id="attendanceTimeFields">

            <div class="form-group">

                <label for="check_in">Check-in Time</label>

                <input
                    type="time"
                    id="check_in"
                    name="check_in"
                    value="<?= escape($checkIn) ?>"
                >

                <small class="field-hint">

                    Optional for manually marked attendance.

                </small>

            </div>

            <div class="form-group">

                <label for="check_out">Check-out Time</label>

                <input
                    type="time"
                    id="check_out"
                    name="check_out"
                    value="<?= escape($checkOut) ?>"
                >

            </div>

        </div>

        <div class="form-group">

            <label for="remarks">Remarks</label>

            <textarea
                id="remarks"
                name="remarks"
                rows="4"
                maxlength="255"
                placeholder="Enter a reason or additional information..."
            ><?= escape($record['remarks'] ?? '') ?></textarea>

        </div>

        <?php if ($record): ?>

            <div class="attendance-source-note">

                <i data-lucide="info"></i>

                <span>

                    Current attendance method:

                    <strong>

                        <?= strtoupper(escape($record['method'])) ?>

                    </strong>.

                    Saving changes will mark the record as manual.

                </span>

            </div>

        <?php endif; ?>

    </section>

    <div class="form-actions">

        <a
            href="/admin/attendance.php?date=<?= escape($date) ?>"
            class="secondary-button"
        >

            Cancel

        </a>

        <button type="submit" class="primary-button">

            <i data-lucide="save"></i>
            Save Attendance

        </button>

    </div>

</form>

<script>

document.addEventListener('DOMContentLoaded', () => {

    const radios = document.querySelectorAll(
        'input[name="status"]'
    );

    const timeFields = document.getElementById(
        'attendanceTimeFields'
    );

    function updateStatus() {

        const selected = document.querySelector(
            'input[name="status"]:checked'
        ).value;

        const showTimes =
            selected === 'present'
            || selected === 'late';

        timeFields.style.display =
            showTimes ? '' : 'none';

        timeFields.querySelectorAll('input').forEach(
            input => {

                input.disabled = !showTimes;

            }
        );

        document.querySelectorAll(
            '.attendance-status-option'
        ).forEach(label => {

            label.classList.toggle(
                'selected',
                label.querySelector('input').checked
            );

        });

    }

    radios.forEach(radio => {

        radio.addEventListener(
            'change',
            updateStatus
        );

    });

    updateStatus();

});

</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
