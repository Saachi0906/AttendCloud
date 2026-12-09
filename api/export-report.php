<?php
declare(strict_types=1);

require __DIR__ . '/../includes/auth.php';
requireRole('admin');

require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/attendance.php';
require __DIR__ . '/../includes/reports.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {

    http_response_code(405);

    exit('Method not allowed.');
}

try {

    $filters = getReportFilters($_GET);

} catch (InvalidArgumentException $e) {

    http_response_code(400);

    exit($e->getMessage());
}

$threshold = (float) getSetting(
    $pdo,
    'attendance_threshold',
    '75'
);

$students = getStudentReport(
    $pdo,
    $filters,
    $threshold
);

$filename = sprintf(
    'AttendCloud_Report_%s_to_%s.csv',
    $filters['start_date'],
    $filters['end_date']
);

// Prevent spreadsheet formula injection.

function safeCsvValue(?string $value): string
{
    $value = $value ?? '';

    if (preg_match(
        '/^(?:\s*[=+\-@]|[\t\r\n])/',
        $value
    )) {

        return "'" . $value;
    }

    return $value;
}

header('Content-Type: text/csv; charset=UTF-8');

header(
    'Content-Disposition: attachment; filename="'
    . $filename
    . '"'
);

header('Cache-Control: no-store');

header('X-Content-Type-Options: nosniff');

$output = fopen('php://output', 'w');

// UTF-8 BOM for Excel compatibility.

fwrite($output, "\xEF\xBB\xBF");

fputcsv($output, [
    'Student Name',
    'Roll Number',
    'Department',
    'Semester',
    'Start Date',
    'End Date',
    'Working Days',
    'Present',
    'Late',
    'Absent',
    'Excused',
    'Unmarked',
    'Attendance Percentage',
    'Minimum Threshold',
    'Status'
], ',', '"', '');

foreach ($students as $student) {

    $percentage = $student['percentage'];

    if ($percentage === null) {

        $status = 'No data';

    } elseif ($student['below_threshold']) {

        $status = 'Low attendance';

    } else {

        $status = 'Satisfactory';
    }

    fputcsv($output, [

        safeCsvValue($student['name']),

        safeCsvValue($student['roll_number']),

        safeCsvValue($student['department']),

        $student['semester'],

        $filters['start_date'],

        $filters['end_date'],

        $student['working_days'],

        $student['present'],

        $student['late'],

        $student['absent'],

        $student['excused'],

        $student['unmarked'],

        $percentage !== null
            ? number_format($percentage, 2, '.', '') . '%'
            : 'N/A',

        $threshold . '%',

        $status

    ], ',', '"', '');
}

fclose($output);

exit;
