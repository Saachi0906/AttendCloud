
<?php

require __DIR__ . '/../includes/auth.php';
requireRole('admin');

require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/attendance.php';

$pageTitle = 'Students';

$search = trim($_GET['search'] ?? '');
$department = trim($_GET['department'] ?? '');
$status = $_GET['status'] ?? '';

$threshold = (float) getSetting(
    $pdo,
    'attendance_threshold',
    '75'
);

$flash = $_SESSION['student_flash'] ?? null;
unset($_SESSION['student_flash']);

// =====================================
// STATISTICS
// =====================================

$counts = $pdo->query("
    SELECT
        COUNT(*) AS total,
        SUM(u.is_active = 1) AS active,
        SUM(u.is_active = 0) AS inactive,
        SUM(
            r.id IS NOT NULL
            AND r.is_active = 1
            AND u.is_active = 1
        ) AS assigned
    FROM users u
    LEFT JOIN rfid_cards r ON r.user_id = u.id
    WHERE u.role = 'student'
")->fetch();

$departments = $pdo->query("
    SELECT DISTINCT department
    FROM users
    WHERE role = 'student'
    AND department IS NOT NULL
    ORDER BY department
")->fetchAll(PDO::FETCH_COLUMN);

// =====================================
// SEARCH AND FILTERS
// =====================================

$sql = "
    SELECT
        u.id,
        u.name,
        u.email,
        u.roll_number,
        u.department,
        u.semester,
        u.is_active,
        r.card_number,
        r.is_active AS card_active,
        COALESCE(a.attended, 0) AS attended,
        COALESCE(a.eligible, 0) AS eligible
    FROM users u
    LEFT JOIN rfid_cards r
        ON r.user_id = u.id
    LEFT JOIN (
        SELECT
            user_id,
            SUM(status IN ('present', 'late')) AS attended,
            SUM(status IN ('present', 'late', 'absent')) AS eligible
        FROM attendance
        WHERE attendance_date <= CURDATE()
        GROUP BY user_id
    ) a ON a.user_id = u.id
    WHERE u.role = 'student'
";

$params = [];

if ($search !== '') {

    $sql .= "
        AND (
            u.name LIKE ?
            OR u.email LIKE ?
            OR u.roll_number LIKE ?
        )
    ";

    $term = '%' . $search . '%';

    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
}

if ($department !== '') {

    $sql .= " AND u.department = ?";
    $params[] = $department;
}

if (in_array($status, ['active', 'inactive'], true)) {

    $sql .= " AND u.is_active = ?";
    $params[] = $status === 'active' ? 1 : 0;
}

$sql .= " ORDER BY u.name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$students = $stmt->fetchAll();

$cards = [
    ['Total Students', $counts['total'], 'users', 'blue'],
    ['Active Students', $counts['active'], 'user-check', 'green'],
    ['Inactive Students', $counts['inactive'], 'user-x', 'red'],
    ['RFID Assigned', $counts['assigned'], 'credit-card', 'orange']
];

require __DIR__ . '/../includes/header.php';

?>

<section class="welcome-section">

    <div>

        <span class="section-eyebrow">
            STUDENT ADMINISTRATION
        </span>

        <h1>Student Management</h1>

        <p>
            Manage student accounts and academic information.
        </p>

    </div>

    <a href="/admin/student-form.php" class="primary-button">
        <i data-lucide="user-plus"></i>
        Add Student
    </a>

</section>

<?php if ($flash): ?>

    <div class="feedback-banner <?= escape($flash['type']) ?>">

        <i data-lucide="info"></i>

        <?= escape($flash['message']) ?>

    </div>

<?php endif; ?>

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

            <h3>Student Directory</h3>

            <p><?= count($students) ?> students found</p>

        </div>

    </div>

    <form method="GET" class="filter-form">

        <div class="filter-group search-group">

            <label for="search">Search students</label>

            <input
                type="search"
                id="search"
                name="search"
                placeholder="Name, email or roll number"
                value="<?= escape($search) ?>"
            >

        </div>

        <div class="filter-group">

            <label for="department">Department</label>

            <select name="department" id="department">

                <option value="">All departments</option>

                <?php foreach ($departments as $option): ?>

                    <option
                        value="<?= escape($option) ?>"
                        <?= $department === $option
                            ? 'selected' : '' ?>
                    >
                        <?= escape($option) ?>
                    </option>

                <?php endforeach; ?>

            </select>

        </div>

        <div class="filter-group">

            <label for="status">Account status</label>

            <select name="status" id="status">

                <option value="">All statuses</option>

                <option value="active"
                    <?= $status === 'active' ? 'selected' : '' ?>>
                    Active
                </option>

                <option value="inactive"
                    <?= $status === 'inactive' ? 'selected' : '' ?>>
                    Inactive
                </option>

            </select>

        </div>

        <button type="submit" class="primary-button">
            <i data-lucide="filter"></i>
            Filter
        </button>

        <a href="/admin/students.php" class="secondary-button">
            Reset
        </a>

    </form>

    <div class="table-wrapper">

        <table class="data-table">

            <thead>

                <tr>
                    <th>Student</th>
                    <th>Roll Number</th>
                    <th>Department</th>
                    <th>Semester</th>
                    <th>Attendance</th>
                    <th>RFID Card</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>

            </thead>

            <tbody>

                <?php if (!$students): ?>

                    <tr>
                        <td colspan="8" class="empty-state">
                            No matching students found.
                        </td>
                    </tr>

                <?php endif; ?>

                <?php foreach ($students as $student): ?>

                    <?php

                    $percentage = $student['eligible'] > 0
                        ? round(
                            $student['attended']
                            / $student['eligible'] * 100,
                            1
                        )
                        : null;

                    ?>

                    <tr>

                        <td>

                            <div class="table-student">

                                <div class="table-avatar">

                                    <?= escape(strtoupper(
                                        substr($student['name'], 0, 1)
                                    )) ?>

                                </div>

                                <div>

                                    <strong>
                                        <?= escape($student['name']) ?>
                                    </strong>

                                    <small>
                                        <?= escape($student['email']) ?>
                                    </small>

                                </div>

                            </div>

                        </td>

                        <td><?= escape($student['roll_number']) ?></td>

                        <td><?= escape($student['department']) ?></td>

                        <td><?= (int) $student['semester'] ?></td>

                        <td>

                            <?php if ($percentage === null): ?>

                                <span class="muted-text">N/A</span>

                            <?php else: ?>

                                <span class="percentage-label
                                    <?= $percentage >= $threshold
                                        ? 'good' : 'low' ?>">

                                    <?= $percentage ?>%

                                </span>

                            <?php endif; ?>

                        </td>

                        <td>

                            <?php if ($student['card_active']): ?>

                                <span class="rfid-label">
                                    <?= escape($student['card_number']) ?>
                                </span>

                            <?php else: ?>

                                <span class="muted-text">
                                    Not active
                                </span>

                            <?php endif; ?>

                        </td>

                        <td>

                            <span class="status-badge
                                <?= $student['is_active']
                                    ? 'present' : 'absent' ?>">

                                <?= $student['is_active']
                                    ? 'Active' : 'Inactive' ?>

                            </span>

                        </td>

                        <td>

                            <div class="table-actions">

                                <a
                                    href="/admin/student-form.php?id=<?= (int) $student['id'] ?>"
                                    class="action-button edit-action"
                                    title="Edit student"
                                    aria-label="Edit student"
                                >
                                    <i data-lucide="pencil"></i>
                                </a>

                                <form
                                    method="POST"
                                    action="/api/students.php"
                                    onsubmit="return confirm('Change this student account status?');"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= escape(csrfToken()) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="student_id"
                                        value="<?= (int) $student['id'] ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="<?= $student['is_active']
                                            ? 'deactivate' : 'activate' ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="action-button
                                            <?= $student['is_active']
                                                ? 'danger-action'
                                                : 'success-action' ?>"
                                        title="<?= $student['is_active']
                                            ? 'Deactivate' : 'Activate' ?>"
                                        aria-label="<?= $student['is_active']
                                            ? 'Deactivate student' : 'Activate student' ?>"
                                    >

                                        <i data-lucide="<?= $student['is_active']
                                            ? 'user-x' : 'user-check' ?>"></i>

                                    </button>

                                </form>

                            </div>

                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    </div>

</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
