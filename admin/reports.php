
<?php

require __DIR__ . '/../includes/auth.php';
requireRole('admin');

require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/attendance.php';
require __DIR__ . '/../includes/reports.php';

$pageTitle = 'Reports & Analytics';

$error = '';

try {

    $filters = getReportFilters($_GET);

} catch (InvalidArgumentException $e) {

    $error = $e->getMessage();

    $filters = getReportFilters([]);
}

$threshold = (float) getSetting(
    $pdo,
    'attendance_threshold',
    '75'
);

$departments = getReportDepartments($pdo);

$students = getStudentReport(
    $pdo,
    $filters,
    $threshold
);

$summary = getReportSummary(
    $pdo,
    $students,
    $filters
);

$departmentReport = getDepartmentReport(
    $students
);

$trend = getAttendanceTrend(
    $pdo,
    $filters
);

$lowAttendance = array_values(
    array_filter(
        $students,
        fn($student) => $student['below_threshold']
    )
);

usort(
    $lowAttendance,
    fn($a, $b) =>
        $a['percentage'] <=> $b['percentage']
);

$exportUrl = '/api/export-report.php?'
    . http_build_query($filters);

$chartData = [
    'trend' => $trend,
    'departments' => $departmentReport,
    'threshold' => $threshold,
    'distribution' => [
        $summary['present'],
        $summary['late'],
        $summary['absent'],
        $summary['excused'],
        $summary['unmarked']
    ]
];

require __DIR__ . '/../includes/header.php';

?>

<section class="welcome-section">

    <div>

        <span class="section-eyebrow">
            ATTENDANCE INTELLIGENCE
        </span>

        <h1>Attendance Reports</h1>

        <p>
            Analyze student attendance and export
            institutional reports.
        </p>

    </div>

    <a
        href="<?= escape($exportUrl) ?>"
        class="primary-button"
    >

        <i data-lucide="download"></i>

        Export CSV

    </a>

</section>

<?php if ($error): ?>

    <div class="feedback-banner error">

        <i data-lucide="alert-circle"></i>

        <?= escape($error) ?>

    </div>

<?php endif; ?>

<!-- REPORT FILTERS -->

<section class="dashboard-card report-filter-card">

    <div class="card-heading">

        <div>

            <h3>Report Filters</h3>

            <p>
                Customize the attendance reporting period.
            </p>

        </div>

    </div>

    <form method="GET" class="filter-form">

        <div class="filter-group">

            <label for="start_date">
                Start Date
            </label>

            <input
                type="date"
                id="start_date"
                name="start_date"
                value="<?= escape($filters['start_date']) ?>"
                max="<?= date('Y-m-d') ?>"
                required
            >

        </div>

        <div class="filter-group">

            <label for="end_date">
                End Date
            </label>

            <input
                type="date"
                id="end_date"
                name="end_date"
                value="<?= escape($filters['end_date']) ?>"
                max="<?= date('Y-m-d') ?>"
                required
            >

        </div>

        <div class="filter-group search-group">

            <label for="department">
                Department
            </label>

            <select name="department" id="department">

                <option value="">
                    All Departments
                </option>

                <?php foreach ($departments as $department): ?>

                    <option
                        value="<?= escape($department) ?>"
                        <?= $filters['department'] === $department
                            ? 'selected' : '' ?>
                    >

                        <?= escape($department) ?>

                    </option>

                <?php endforeach; ?>

            </select>

        </div>

        <button type="submit" class="primary-button">

            <i data-lucide="filter"></i>

            Apply Filters

        </button>

        <a
            href="/admin/reports.php"
            class="secondary-button"
        >

            Reset

        </a>

    </form>

</section>

<!-- SUMMARY CARDS -->

<section class="stats-grid">

    <article class="stat-card">

        <div class="stat-top">

            <span>Overall Attendance</span>

            <div class="stat-icon blue">

                <i data-lucide="percent"></i>

            </div>

        </div>

        <h2>

            <?= $summary['percentage'] !== null
                ? number_format($summary['percentage'], 1) . '%'
                : 'N/A' ?>

        </h2>

        <small class="muted-text">

            Based on recorded attendance

        </small>

    </article>

    <article class="stat-card">

        <div class="stat-top">

            <span>Total Students</span>

            <div class="stat-icon blue">

                <i data-lucide="users"></i>

            </div>

        </div>

        <h2><?= $summary['students'] ?></h2>

        <small class="muted-text">

            Active eligible students

        </small>

    </article>

    <article class="stat-card">

        <div class="stat-top">

            <span>Working Days</span>

            <div class="stat-icon green">

                <i data-lucide="calendar-days"></i>

            </div>

        </div>

        <h2><?= $summary['working_days'] ?></h2>

        <small class="muted-text">

            Within selected date range

        </small>

    </article>

    <article class="stat-card">

        <div class="stat-top">

            <span>Below Threshold</span>

            <div class="stat-icon red">

                <i data-lucide="alert-triangle"></i>

            </div>

        </div>

        <h2><?= $summary['low_attendance'] ?></h2>

        <small class="muted-text">

            Below <?= number_format($threshold, 0) ?>%

        </small>

    </article>

</section>

<?php if ($summary['unmarked'] > 0): ?>

    <div class="feedback-banner warning">

        <i data-lucide="info"></i>

        <?= $summary['unmarked'] ?>

        student-day records are unmarked in this
        reporting period. They are excluded from
        attendance percentages until finalized.

    </div>

<?php endif; ?>

<!-- CHARTS -->

<section class="reports-chart-grid">

    <article class="dashboard-card">

        <div class="card-heading">

            <div>

                <h3>Attendance Trend</h3>

                <p>Daily attendance performance</p>

            </div>

            <div class="stat-icon blue">

                <i data-lucide="trending-up"></i>

            </div>

        </div>

        <div class="report-chart-container">

            <canvas id="attendanceTrendChart"></canvas>

        </div>

    </article>

    <article class="dashboard-card">

        <div class="card-heading">

            <div>

                <h3>Attendance Distribution</h3>

                <p>Breakdown of student-day records</p>

            </div>

        </div>

        <div class="report-chart-container">

            <canvas id="attendanceDistributionChart"></canvas>

        </div>

    </article>

</section>

<!-- DEPARTMENT COMPARISON -->

<section class="dashboard-card report-section">

    <div class="card-heading">

        <div>

            <h3>Department Performance</h3>

            <p>
                Compare attendance across departments.
            </p>

        </div>

        <div class="stat-icon blue">

            <i data-lucide="building-2"></i>

        </div>

    </div>

    <?php if (!$departmentReport): ?>

        <div class="empty-state">

            No department data available.

        </div>

    <?php endif; ?>

    <?php foreach ($departmentReport as $department): ?>

        <?php

        $percentage = $department['percentage'];

        $barColor = $percentage !== null
            && $percentage < $threshold
            ? 'low' : 'good';

        ?>

        <div class="department-report-row">

            <div class="department-report-heading">

                <div>

                    <strong>

                        <?= escape($department['name']) ?>

                    </strong>

                    <small>

                        <?= $department['students'] ?>
                        students

                    </small>

                </div>

                <strong>

                    <?= $percentage !== null
                        ? number_format($percentage, 1) . '%'
                        : 'N/A' ?>

                </strong>

            </div>

            <div class="report-progress-track">

                <div
                    class="report-progress-fill <?= $barColor ?>"
                    style="width: <?= $percentage ?? 0 ?>%"
                ></div>

            </div>

        </div>

    <?php endforeach; ?>

</section>

<!-- LOW ATTENDANCE STUDENTS -->

<section class="dashboard-card report-section">

    <div class="card-heading">

        <div>

            <h3>Students Requiring Attention</h3>

            <p>

                Students below the configured

                <?= number_format($threshold, 0) ?>%

                attendance threshold.

            </p>

        </div>

        <div class="stat-icon red">

            <i data-lucide="alert-triangle"></i>

        </div>

    </div>

    <?php if (!$lowAttendance): ?>

        <div class="report-success-message">

            <i data-lucide="check-circle"></i>

            No students with recorded attendance
            are below the selected threshold.

        </div>

    <?php else: ?>

        <div class="low-attendance-grid">

            <?php foreach ($lowAttendance as $student): ?>

                <article class="low-attendance-card">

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

                                <?= escape($student['roll_number']) ?>

                            </small>

                        </div>

                    </div>

                    <div class="low-attendance-value">

                        <?= number_format(
                            $student['percentage'],
                            1
                        ) ?>%

                    </div>

                    <div class="report-progress-track">

                        <div
                            class="report-progress-fill low"
                            style="width: <?= $student['percentage'] ?>%"
                        ></div>

                    </div>

                    <p>

                        <?= $student['absent'] ?>
                        absent days

                        &bull;

                        <?= escape($student['department']) ?>

                    </p>

                </article>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</section>

<!-- DETAILED STUDENT REPORT -->

<section class="dashboard-card report-section">

    <div class="card-heading">

        <div>

            <h3>Student Attendance Report</h3>

            <p>

                <?= count($students) ?>
                student records in the selected period.

            </p>

        </div>

        <a
            href="<?= escape($exportUrl) ?>"
            class="secondary-button"
        >

            <i data-lucide="download"></i>

            Download CSV

        </a>

    </div>

    <div class="report-table-controls">

        <input
            type="search"
            id="reportSearch"
            placeholder="Search student, roll number or department..."
        >

        <label class="report-checkbox-label">

            <input
                type="checkbox"
                id="lowAttendanceOnly"
            >

            Low attendance only

        </label>

    </div>

    <div class="table-wrapper">

        <table class="data-table" id="reportTable">

            <thead>

                <tr>

                    <th>Student</th>
                    <th>Days</th>
                    <th>Present</th>
                    <th>Late</th>
                    <th>Absent</th>
                    <th>Excused</th>
                    <th>Unmarked</th>
                    <th>Attendance</th>
                    <th>Status</th>

                </tr>

            </thead>

            <tbody>

                <?php if (!$students): ?>

                    <tr>

                        <td colspan="9" class="empty-state">

                            No students match the selected filters.

                        </td>

                    </tr>

                <?php endif; ?>

                <?php foreach ($students as $student): ?>

                    <tr
                        class="report-student-row"
                        data-low="<?= $student['below_threshold']
                            ? '1' : '0' ?>"
                    >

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

                                        <?= escape($student['roll_number']) ?>

                                        &bull;

                                        <?= escape($student['department']) ?>

                                    </small>

                                </div>

                            </div>

                        </td>

                        <td><?= $student['working_days'] ?></td>

                        <td class="report-present">

                            <?= $student['present'] ?>

                        </td>

                        <td class="report-late">

                            <?= $student['late'] ?>

                        </td>

                        <td class="report-absent">

                            <?= $student['absent'] ?>

                        </td>

                        <td><?= $student['excused'] ?></td>

                        <td><?= $student['unmarked'] ?></td>

                        <td>

                            <strong class="<?= $student['below_threshold']
                                ? 'report-absent'
                                : 'report-percentage' ?>">

                                <?= $student['percentage'] !== null
                                    ? number_format(
                                        $student['percentage'],
                                        1
                                    ) . '%'
                                    : 'N/A' ?>

                            </strong>

                        </td>

                        <td>

                            <?php if ($student['percentage'] === null): ?>

                                <span class="status-badge unmarked">

                                    No data

                                </span>

                            <?php elseif ($student['below_threshold']): ?>

                                <span class="status-badge absent">

                                    Low attendance

                                </span>

                            <?php else: ?>

                                <span class="status-badge present">

                                    Satisfactory

                                </span>

                            <?php endif; ?>

                        </td>

                    </tr>

                <?php endforeach; ?>

                <tr id="reportNoMatches" hidden>

                    <td colspan="9" class="empty-state">

                        No matching students.

                    </td>

                </tr>

            </tbody>

        </table>

    </div>

</section>

<div class="scanner-info-note">

    <i data-lucide="info"></i>

    <p>

        Attendance percentages include present and
        late days. Excused and unmarked days are
        excluded from the denominator. Reports
        include currently active students and
        scheduled working days only.

    </p>

</div>

<script
    type="application/json"
    id="reportChartData"
><?= json_encode(
    $chartData,
    JSON_HEX_TAG
    | JSON_HEX_AMP
    | JSON_HEX_APOS
    | JSON_HEX_QUOT
) ?></script>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.8/dist/chart.umd.min.js"></script>

<script src="/assets/js/reports.js"></script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
