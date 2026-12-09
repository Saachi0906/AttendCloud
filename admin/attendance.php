
<?php

require __DIR__ . '/../includes/auth.php';
requireRole('admin');

require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/attendance.php';

$pageTitle = 'Attendance';

$date = $_GET['date'] ?? date('Y-m-d');
$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? '';

if (!isValidAttendanceDate($date)) {
    $date = date('Y-m-d');
}

$allowedStatuses = [
    'present',
    'absent',
    'late',
    'excused',
    'unmarked'
];

if (!in_array($status, $allowedStatuses, true)) {
    $status = '';
}

$stats = getDailyAttendanceStats($pdo, $date);

$workingDay = isWorkingDay($pdo, $date);

$flash = $_SESSION['admin_attendance_flash'] ?? null;

unset($_SESSION['admin_attendance_flash']);

$sql = "
    SELECT
        u.id AS student_id,
        u.name,
        u.email,
        u.roll_number,
        u.department,
        u.is_active,
        a.id AS attendance_id,
        a.status,
        a.check_in_time,
        a.check_out_time,
        a.method,
        a.remarks
    FROM users u
    LEFT JOIN attendance a
        ON a.user_id = u.id
        AND a.attendance_date = ?
    WHERE u.role = 'student'
    AND (
        u.is_active = 1
        OR a.id IS NOT NULL
    )
    AND DATE(u.created_at) <= ?
";

$params = [$date, $date];

if ($search !== '') {

    $sql .= "
        AND (
            u.name LIKE ?
            OR u.roll_number LIKE ?
            OR u.department LIKE ?
        )
    ";

    $term = '%' . $search . '%';

    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
}

if ($status === 'unmarked') {

    $sql .= " AND a.id IS NULL";

} elseif ($status !== '') {

    $sql .= " AND a.status = ?";

    $params[] = $status;
}

$sql .= " ORDER BY u.name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$records = $stmt->fetchAll();

$cards = [
    ['Present', $stats['present'], 'user-check', 'green'],
    ['Absent', $stats['absent'], 'user-x', 'red'],
    ['Late Arrivals', $stats['late'], 'clock', 'orange'],
    ['Not Marked', $stats['unmarked'], 'clipboard-list', 'blue']
];

require __DIR__ . '/../includes/header.php';

?>

<section class="welcome-section">

    <div>

        <span class="section-eyebrow">
            ATTENDANCE ADMINISTRATION
        </span>

        <h1>Attendance Management</h1>

        <p>
            Monitor and manage daily student attendance.
        </p>

    </div>

    <a href="/admin/attendance.php"
       class="primary-button">

        <i data-lucide="calendar-days"></i>
        Today's Attendance

    </a>

</section>

<?php if ($flash): ?>

    <div class="feedback-banner <?= escape($flash['type']) ?>">

        <i data-lucide="info"></i>

        <?= escape($flash['message']) ?>

    </div>

<?php endif; ?>

<?php if (!$workingDay): ?>

    <div class="feedback-banner warning">

        <i data-lucide="calendar-off"></i>

        The selected date is not a scheduled working day.

    </div>

<?php endif; ?>

<section class="attendance-date-banner">

    <div class="stat-icon blue">

        <i data-lucide="calendar-days"></i>

    </div>

    <div>

        <span>Selected attendance date</span>

        <h3><?= date('l, d F Y', strtotime($date)) ?></h3>

    </div>

    <div class="date-banner-summary">

        <strong><?= $stats['total'] ?></strong>
        <span>Eligible students</span>

    </div>

    <div class="date-banner-summary">

        <strong><?= $stats['excused'] ?></strong>
        <span>Excused</span>

    </div>

</section>

<section class="stats-grid">

    <?php foreach ($cards as $card): ?>

        <article class="stat-card">

            <div class="stat-top">

                <span><?= escape($card[0]) ?></span>

                <div class="stat-icon <?= escape($card[3]) ?>">

                    <i data-lucide="<?= escape($card[2]) ?>"></i>

                </div>

            </div>

            <h2><?= (int) $card[1] ?></h2>

        </article>

    <?php endforeach; ?>

</section>

<section class="dashboard-card">

    <div class="card-heading">

        <div>

            <h3>Daily Attendance Register</h3>

            <p><?= count($records) ?> matching students</p>

        </div>

    </div>

    <!-- FILTERS -->

    <form method="GET" class="filter-form">

        <div class="filter-group">

            <label for="date">Attendance Date</label>

            <input
                type="date"
                id="date"
                name="date"
                value="<?= escape($date) ?>"
                max="<?= date('Y-m-d') ?>"
                required
            >

        </div>

        <div class="filter-group search-group">

            <label for="search">Search Students</label>

            <input
                type="search"
                id="search"
                name="search"
                placeholder="Name, roll number or department"
                value="<?= escape($search) ?>"
            >

        </div>

        <div class="filter-group">

            <label for="status">Attendance Status</label>

            <select name="status" id="status">

                <option value="">All statuses</option>

                <?php foreach ($allowedStatuses as $option): ?>

                    <option
                        value="<?= escape($option) ?>"
                        <?= $status === $option
                            ? 'selected' : '' ?>
                    >

                        <?= $option === 'unmarked'
                            ? 'Not marked'
                            : ucfirst(escape($option)) ?>

                    </option>

                <?php endforeach; ?>

            </select>

        </div>

        <button type="submit" class="primary-button">

            <i data-lucide="filter"></i>
            Filter

        </button>

        <a
            href="/admin/attendance.php?date=<?= escape($date) ?>"
            class="secondary-button"
        >

            Reset

        </a>

    </form>

    <!-- ATTENDANCE TABLE -->

    <form method="POST"
          action="/api/admin-attendance.php"
          id="bulkAttendanceForm">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= escape(csrfToken()) ?>"
        >

        <input
            type="hidden"
            name="date"
            value="<?= escape($date) ?>"
        >

        <div class="table-wrapper">

            <table class="data-table">

                <thead>

                    <tr>

                        <th>

                            <input
                                type="checkbox"
                                id="selectAll"
                                aria-label="Select all unmarked students"
                            >

                        </th>

                        <th>Student</th>
                        <th>Roll Number</th>
                        <th>Check In</th>
                        <th>Check Out</th>
                        <th>Status</th>
                        <th>Method</th>
                        <th>Actions</th>

                    </tr>

                </thead>

                <tbody>

                    <?php if (!$records): ?>

                        <tr>

                            <td colspan="8" class="empty-state">

                                No matching students found.

                            </td>

                        </tr>

                    <?php endif; ?>

                    <?php foreach ($records as $record): ?>

                        <?php

                        $recordStatus = $record['status']
                            ?? 'unmarked';

                        $canSelect = !$record['attendance_id']
                            && $record['is_active']
                            && $workingDay;

                        ?>

                        <tr>

                            <td>

                                <input
                                    type="checkbox"
                                    name="student_ids[]"
                                    class="student-checkbox"
                                    value="<?= (int) $record['student_id'] ?>"
                                    <?= !$canSelect ? 'disabled' : '' ?>
                                    aria-label="Select <?= escape($record['name']) ?>"
                                >

                            </td>

                            <td>

                                <div class="table-student">

                                    <div class="table-avatar">

                                        <?= escape(strtoupper(
                                            substr($record['name'], 0, 1)
                                        )) ?>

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

                                <span class="status-badge <?= escape($recordStatus) ?>">

                                    <?= $recordStatus === 'unmarked'
                                        ? 'Not marked'
                                        : ucfirst(escape($recordStatus)) ?>

                                </span>

                            </td>

                            <td>

                                <?= escape(strtoupper(
                                    $record['method'] ?? '—'
                                )) ?>

                            </td>

                            <td>

                                <?php if ($workingDay || $record['attendance_id']): ?>

                                    <a
                                        href="/admin/attendance-form.php?id=<?= (int) $record['student_id'] ?>&amp;date=<?= escape($date) ?>"
                                        class="action-button edit-action"
                                        title="Edit attendance"
                                        aria-label="Edit attendance"
                                    >

                                        <i data-lucide="pencil"></i>

                                    </a>

                                <?php else: ?>

                                    <span class="muted-text">—</span>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

        <!-- BULK ACTIONS -->

        <div class="bulk-attendance-actions">

            <span id="selectedCount" class="muted-text">

                0 students selected

            </span>

            <div class="bulk-buttons">

                <button
                    type="submit"
                    name="action"
                    value="bulk_present"
                    id="bulkPresentButton"
                    class="secondary-button bulk-present-button"
                    disabled
                    onclick="return confirm('Mark selected students present?');"
                >

                    <i data-lucide="check-check"></i>

                    Mark Selected Present

                </button>

                <button
                    type="submit"
                    name="action"
                    value="bulk_absent"
                    class="secondary-button bulk-absent-button"
                    <?= !$workingDay || !$stats['unmarked']
                        ? 'disabled' : '' ?>
                    onclick="return confirm('Mark ALL eligible unrecorded students absent for this date, including students outside the current filters?');"
                >

                    <i data-lucide="clipboard-check"></i>

                    Mark Unrecorded Absent

                </button>

            </div>

        </div>

    </form>

</section>

<script>

document.addEventListener('DOMContentLoaded', () => {

    const selectAll = document.getElementById('selectAll');

    const checkboxes = [
        ...document.querySelectorAll(
            '.student-checkbox:not(:disabled)'
        )
    ];

    const selectedCount = document.getElementById(
        'selectedCount'
    );

    const bulkButton = document.getElementById(
        'bulkPresentButton'
    );

    function updateSelection() {

        const count = checkboxes.filter(
            checkbox => checkbox.checked
        ).length;

        selectedCount.textContent =
            count + ' students selected';

        bulkButton.disabled = count === 0;

        selectAll.checked =
            checkboxes.length > 0
            && count === checkboxes.length;

        selectAll.indeterminate =
            count > 0 && count < checkboxes.length;

        selectAll.disabled = checkboxes.length === 0;
    }

    selectAll.addEventListener('change', () => {

        checkboxes.forEach(checkbox => {

            checkbox.checked = selectAll.checked;

        });

        updateSelection();

    });

    checkboxes.forEach(checkbox => {

        checkbox.addEventListener(
            'change',
            updateSelection
        );

    });

    updateSelection();

});

</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
