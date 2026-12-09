
<?php

require __DIR__ . '/../includes/auth.php';
requireRole('admin');

require __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/attendance.php';

$pageTitle = 'Settings';

$error = '';

$success = $_SESSION['settings_success'] ?? '';

unset($_SESSION['settings_success']);

function saveSetting(
    PDO $pdo,
    string $key,
    string $value
): void {

    $stmt = $pdo->prepare("
        INSERT INTO settings
        (setting_key, setting_value)
        VALUES (?, ?)
        ON DUPLICATE KEY UPDATE setting_value = ?
    ");

    $stmt->execute([$key, $value, $value]);
}

function validCalendarDate(string $date): bool
{
    $parsed = DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        $date
    );

    return $parsed !== false
        && $parsed->format('Y-m-d') === $date;
}

function normalizeSettingTime(string $time): string
{
    if (!preg_match(
        '/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/',
        $time
    )) {

        throw new RuntimeException(
            'Please enter valid attendance timings.'
        );
    }

    return strlen($time) === 5
        ? $time . ':00'
        : $time;
}

$defaults = [
    'institution_name' => 'Demo Institute of Technology',
    'attendance_threshold' => '75',
    'check_in_start' => '08:00:00',
    'late_after' => '09:15:00',
    'check_in_end' => '12:00:00',
    'check_out_start' => '16:00:00',
    'check_out_end' => '17:00:00'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {

            throw new RuntimeException(
                'Invalid security token.'
            );
        }

        $action = $_POST['action'] ?? '';

        if ($action === 'save_settings') {

            $institution = trim(
                $_POST['institution_name'] ?? ''
            );

            $threshold = filter_var(
                $_POST['attendance_threshold'] ?? '',
                FILTER_VALIDATE_INT
            );

            if (
                $institution === ''
                || strlen($institution) > 150
            ) {

                throw new RuntimeException(
                    'Enter a valid institution name.'
                );
            }

            if (
                $threshold === false
                || $threshold < 1
                || $threshold > 100
            ) {

                throw new RuntimeException(
                    'Attendance threshold must be between 1 and 100.'
                );
            }

            $values = [
                'institution_name' => $institution,
                'attendance_threshold' => (string) $threshold
            ];

            foreach ([
                'check_in_start',
                'late_after',
                'check_in_end',
                'check_out_start',
                'check_out_end'
            ] as $key) {

                $values[$key] = normalizeSettingTime(
                    $_POST[$key] ?? ''
                );
            }

            if (
                $values['check_in_start'] > $values['late_after']
                || $values['late_after'] > $values['check_in_end']
                || $values['check_in_end'] > $values['check_out_start']
                || $values['check_out_start'] > $values['check_out_end']
            ) {

                throw new RuntimeException(
                    'Attendance timings must follow chronological order.'
                );
            }

            $pdo->beginTransaction();

            foreach ($values as $key => $value) {

                saveSetting($pdo, $key, $value);
            }

            // Maintain compatibility with earlier modules.

            saveSetting(
                $pdo,
                'check_out_time',
                $values['check_out_start']
            );

            $pdo->commit();

            $_SESSION['settings_success'] =
                'System settings saved successfully.';

        } elseif ($action === 'save_working_day') {

            $date = $_POST['working_date'] ?? '';

            $workingDay = $_POST['is_working_day'] ?? '';

            $description = trim(
                $_POST['description'] ?? ''
            );

            if (
                !validCalendarDate($date)
                || !in_array($workingDay, ['0', '1'], true)
                || strlen($description) > 255
            ) {

                throw new RuntimeException(
                    'Enter valid calendar information.'
                );
            }

            $pdo->beginTransaction();

            if ($workingDay === '0') {

                $stmt = $pdo->prepare("
                    SELECT COUNT(*)
                    FROM attendance
                    WHERE attendance_date = ?
                ");

                $stmt->execute([$date]);

                if ((int) $stmt->fetchColumn() > 0) {

                    throw new RuntimeException(
                        'This date already contains attendance records. '
                        . 'Resolve those records before marking it as a holiday.'
                    );
                }
            }

            $stmt = $pdo->prepare("
                INSERT INTO working_days
                (
                    working_date,
                    is_working_day,
                    description
                )
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    is_working_day = ?,
                    description = ?
            ");

            $stmt->execute([
                $date,
                (int) $workingDay,
                $description,
                (int) $workingDay,
                $description
            ]);

            $pdo->commit();

            $_SESSION['settings_success'] =
                'Working day calendar updated.';

        } elseif ($action === 'generate_calendar') {

            $start = $_POST['calendar_start'] ?? '';

            $end = $_POST['calendar_end'] ?? '';

            if (
                !validCalendarDate($start)
                || !validCalendarDate($end)
                || $start > $end
            ) {

                throw new RuntimeException(
                    'Select a valid calendar date range.'
                );
            }

            $startDate = new DateTimeImmutable($start);
            $endDate = new DateTimeImmutable($end);

            if ($startDate->diff($endDate)->days > 366) {

                throw new RuntimeException(
                    'Generate a maximum of 367 days at a time.'
                );
            }

            $stmt = $pdo->prepare("
                INSERT INTO working_days
                (
                    working_date,
                    is_working_day,
                    description
                )
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE id = id
            ");

            $pdo->beginTransaction();

            $count = 0;

            for (
                $date = $startDate;
                $date <= $endDate;
                $date = $date->modify('+1 day')
            ) {

                $working = (int) $date->format('N') <= 5;

                $stmt->execute([
                    $date->format('Y-m-d'),
                    $working ? 1 : 0,
                    $working ? 'Working Day' : 'Weekend'
                ]);

                if ($stmt->rowCount() === 1) {
                    $count++;
                }
            }

            $pdo->commit();

            $_SESSION['settings_success'] =
                $count . ' new calendar dates generated. '
                . 'Existing dates were preserved.';

        } else {

            throw new RuntimeException(
                'Invalid settings action.'
            );
        }

        header('Location: /admin/settings.php');
        exit;

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log($e->getMessage());

        $error = $e instanceof RuntimeException
            && !($e instanceof PDOException)
            ? $e->getMessage()
            : 'Unable to save settings.';
    }
}

$settings = [];

foreach ($defaults as $key => $default) {

    $settings[$key] = getSetting(
        $pdo,
        $key,
        $default
    );
}

$month = $_GET['month'] ?? date('Y-m');

if (!preg_match(
    '/^\d{4}-(0[1-9]|1[0-2])$/',
    $month
)) {

    $month = date('Y-m');
}

$monthStart = new DateTimeImmutable($month . '-01');

$monthEnd = $monthStart->modify('last day of this month');

$stmt = $pdo->prepare("
    SELECT *
    FROM working_days
    WHERE working_date BETWEEN ? AND ?
    ORDER BY working_date
");

$stmt->execute([
    $monthStart->format('Y-m-d'),
    $monthEnd->format('Y-m-d')
]);

$calendar = [];

foreach ($stmt->fetchAll() as $day) {

    $calendar[$day['working_date']] = $day;
}

require __DIR__ . '/../includes/header.php';

?>

<section class="welcome-section">

    <div>

        <span class="section-eyebrow">
            SYSTEM CONFIGURATION
        </span>

        <h1>System Settings</h1>

        <p>
            Configure institutional attendance policies.
        </p>

    </div>

</section>

<?php if ($success): ?>

    <div class="feedback-banner success">
        <?= escape($success) ?>
    </div>

<?php endif; ?>

<?php if ($error): ?>

    <div class="feedback-banner error">
        <?= escape($error) ?>
    </div>

<?php endif; ?>

<form method="POST">

    <input
        type="hidden"
        name="csrf_token"
        value="<?= escape(csrfToken()) ?>"
    >

    <div class="settings-grid">

        <article class="dashboard-card">

            <div class="card-heading">

                <div>

                    <h3>General Settings</h3>

                    <p>Institution and attendance policies.</p>

                </div>

                <div class="stat-icon blue">
                    <i data-lucide="building-2"></i>
                </div>

            </div>

            <div class="form-group">

                <label>Institution Name</label>

                <input
                    name="institution_name"
                    maxlength="150"
                    value="<?= escape($settings['institution_name']) ?>"
                    required
                >

            </div>

            <div class="form-group">

                <label>Minimum Attendance (%)</label>

                <input
                    type="number"
                    name="attendance_threshold"
                    min="1"
                    max="100"
                    value="<?= escape($settings['attendance_threshold']) ?>"
                    required
                >

                <small class="muted-text">

                    Students below this percentage
                    qualify for attendance warnings.

                </small>

            </div>

            <div class="form-group">

                <label>Timezone</label>

                <input
                    value="Asia/Kolkata (IST)"
                    disabled
                >

            </div>

        </article>

        <article class="dashboard-card">

            <div class="card-heading">

                <div>

                    <h3>Attendance Schedule</h3>

                    <p>Configure allowed attendance timings.</p>

                </div>

                <div class="stat-icon blue">
                    <i data-lucide="clock"></i>
                </div>

            </div>

            <?php foreach ([
                'check_in_start' => 'Check-in Starts',
                'late_after' => 'Late After',
                'check_in_end' => 'Check-in Ends',
                'check_out_start' => 'Check-out Starts',
                'check_out_end' => 'Check-out Ends'
            ] as $key => $label): ?>

                <div class="setting-time-row">

                    <label for="<?= $key ?>">
                        <?= escape($label) ?>
                    </label>

                    <input
                        type="time"
                        step="1"
                        id="<?= $key ?>"
                        name="<?= $key ?>"
                        value="<?= escape($settings[$key]) ?>"
                        required
                    >

                </div>

            <?php endforeach; ?>

        </article>

    </div>

    <div class="settings-save-row">

        <button
            name="action"
            value="save_settings"
            class="primary-button"
        >

            <i data-lucide="save"></i>
            Save Settings

        </button>

    </div>

</form>

<!-- WORKING DAY CALENDAR -->

<section class="dashboard-card report-section">

    <div class="card-heading">

        <div>

            <h3>Working Day Calendar</h3>

            <p>Manage working days and institutional holidays.</p>

        </div>

        <form method="GET" class="calendar-month-form">

            <input
                type="month"
                name="month"
                value="<?= escape($month) ?>"
                required
            >

            <button class="secondary-button">
                View Month
            </button>

        </form>

    </div>

    <h3 class="calendar-title">

        <?= $monthStart->format('F Y') ?>

    </h3>

    <div class="working-calendar">

        <?php foreach ([
            'Mon', 'Tue', 'Wed',
            'Thu', 'Fri', 'Sat', 'Sun'
        ] as $day): ?>

            <div class="calendar-weekday">
                <?= $day ?>
            </div>

        <?php endforeach; ?>

        <?php for (
            $i = 1;
            $i < (int) $monthStart->format('N');
            $i++
        ): ?>

            <div></div>

        <?php endfor; ?>

        <?php for (
            $date = $monthStart;
            $date <= $monthEnd;
            $date = $date->modify('+1 day')
        ): ?>

            <?php

            $dateKey = $date->format('Y-m-d');

            $entry = $calendar[$dateKey] ?? null;

            $class = !$entry
                ? 'not-configured'
                : ($entry['is_working_day']
                    ? 'working'
                    : 'holiday');

            ?>

            <button
                type="button"
                class="calendar-day <?= $class ?>"
                data-date="<?= escape($dateKey) ?>"
                data-working="<?= $entry
                    ? (int) $entry['is_working_day']
                    : 1 ?>"
                data-description="<?= escape(
                    $entry['description'] ?? ''
                ) ?>"
            >

                <strong><?= $date->format('j') ?></strong>

                <small>

                    <?= !$entry
                        ? 'Not set'
                        : ($entry['is_working_day']
                            ? 'Working'
                            : 'Holiday') ?>

                </small>

            </button>

        <?php endfor; ?>

    </div>

    <div class="calendar-legend">

        <span>
            <i class="calendar-dot working"></i>
            Working Day
        </span>

        <span>
            <i class="calendar-dot holiday"></i>
            Holiday
        </span>

        <span>
            <i class="calendar-dot not-configured"></i>
            Not Configured
        </span>

    </div>

</section>

<div class="settings-grid">

    <article class="dashboard-card">

        <div class="card-heading">

            <div>

                <h3>Configure Individual Day</h3>

                <p>Select a date or click the calendar.</p>

            </div>

        </div>

        <form method="POST" id="workingDayForm">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= escape(csrfToken()) ?>"
            >

            <div class="form-group">

                <label>Date</label>

                <input
                    type="date"
                    name="working_date"
                    id="workingDate"
                    value="<?= date('Y-m-d') ?>"
                    required
                >

            </div>

            <div class="form-group">

                <label>Day Type</label>

                <select
                    name="is_working_day"
                    id="workingDayType"
                >

                    <option value="1">Working Day</option>

                    <option value="0">Holiday</option>

                </select>

            </div>

            <div class="form-group">

                <label>Description</label>

                <input
                    name="description"
                    id="workingDescription"
                    maxlength="255"
                    placeholder="Example: Institutional holiday"
                >

            </div>

            <button
                class="primary-button"
                name="action"
                value="save_working_day"
            >

                <i data-lucide="calendar-check"></i>
                Save Calendar Day

            </button>

        </form>

    </article>

    <article class="dashboard-card">

        <div class="card-heading">

            <div>

                <h3>Generate Working Calendar</h3>

                <p>Create multiple calendar dates at once.</p>

            </div>

        </div>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= escape(csrfToken()) ?>"
            >

            <div class="form-group">

                <label>Start Date</label>

                <input
                    type="date"
                    name="calendar_start"
                    value="<?= date('Y-m-d') ?>"
                    required
                >

            </div>

            <div class="form-group">

                <label>End Date</label>

                <input
                    type="date"
                    name="calendar_end"
                    value="<?= date(
                        'Y-m-d',
                        strtotime('+90 days')
                    ) ?>"
                    required
                >

            </div>

            <div class="info-banner">

                Monday to Friday will be working days.
                Saturday and Sunday will be holidays.
                Existing calendar dates will be preserved.

            </div>

            <button
                class="primary-button"
                name="action"
                value="generate_calendar"
            >

                <i data-lucide="calendar-plus"></i>
                Generate Calendar

            </button>

        </form>

    </article>

</div>

<script>

document.querySelectorAll('.calendar-day')
    .forEach(button => {

        button.addEventListener('click', () => {

            document.getElementById('workingDate').value =
                button.dataset.date;

            document.getElementById('workingDayType').value =
                button.dataset.working;

            document.getElementById('workingDescription').value =
                button.dataset.description;

            document.getElementById('workingDayForm')
                .scrollIntoView({
                    behavior: 'smooth',
                    block: 'center'
                });

        });

    });

</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
