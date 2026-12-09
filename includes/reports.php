<?php
declare(strict_types=1);

function reportPercentage(
    int $present,
    int $late,
    int $absent
): ?float {

    $total = $present + $late + $absent;

    if ($total === 0) {
        return null;
    }

    return round(
        (($present + $late) / $total) * 100,
        2
    );
}

function getReportFilters(array $input): array
{
    $today = date('Y-m-d');

    $start = $input['start_date']
        ?? date('Y-m-d', strtotime('-30 days'));

    $end = $input['end_date'] ?? $today;

    $department = trim(
        $input['department'] ?? ''
    );

    foreach ([$start, $end] as $date) {

        $parsed = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $date
        );

        if (
            !$parsed
            || $parsed->format('Y-m-d') !== $date
        ) {
            throw new InvalidArgumentException(
                'Please select valid report dates.'
            );
        }
    }

    if ($start > $end) {
        throw new InvalidArgumentException(
            'Start date cannot be after end date.'
        );
    }

    if ($end > $today) {
        throw new InvalidArgumentException(
            'Reports cannot include future dates.'
        );
    }

    return [
        'start_date' => $start,
        'end_date' => $end,
        'department' => $department
    ];
}

function getReportDepartments(PDO $pdo): array
{
    return $pdo->query("
        SELECT DISTINCT department
        FROM users
        WHERE role = 'student'
        AND department IS NOT NULL
        AND department != ''
        ORDER BY department
    ")->fetchAll(PDO::FETCH_COLUMN);
}

function getStudentReport(
    PDO $pdo,
    array $filters,
    float $threshold
): array {

    $sql = "
        SELECT
            u.id,
            u.name,
            u.roll_number,
            u.department,
            u.semester,

            COUNT(w.id) AS working_days,

            SUM(
                CASE WHEN a.status = 'present'
                THEN 1 ELSE 0 END
            ) AS present,

            SUM(
                CASE WHEN a.status = 'late'
                THEN 1 ELSE 0 END
            ) AS late,

            SUM(
                CASE WHEN a.status = 'absent'
                THEN 1 ELSE 0 END
            ) AS absent,

            SUM(
                CASE WHEN a.status = 'excused'
                THEN 1 ELSE 0 END
            ) AS excused,

            SUM(
                CASE
                    WHEN w.id IS NOT NULL
                    AND a.id IS NULL
                    THEN 1 ELSE 0
                END
            ) AS unmarked

        FROM users u

        LEFT JOIN working_days w
            ON w.working_date BETWEEN ? AND ?
            AND w.is_working_day = 1
            AND w.working_date >= DATE(u.created_at)

        LEFT JOIN attendance a
            ON a.user_id = u.id
            AND a.attendance_date = w.working_date

        WHERE u.role = 'student'
        AND u.is_active = 1
        AND DATE(u.created_at) <= ?
    ";

    $params = [
        $filters['start_date'],
        $filters['end_date'],
        $filters['end_date']
    ];

    if ($filters['department'] !== '') {

        $sql .= " AND u.department = ?";

        $params[] = $filters['department'];
    }

    $sql .= "
        GROUP BY
            u.id,
            u.name,
            u.roll_number,
            u.department,
            u.semester

        ORDER BY u.name ASC
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute($params);

    $students = $stmt->fetchAll();

    foreach ($students as &$student) {

        foreach ([
            'working_days',
            'present',
            'late',
            'absent',
            'excused',
            'unmarked'
        ] as $key) {

            $student[$key] = (int) $student[$key];
        }

        $student['percentage'] = reportPercentage(
            $student['present'],
            $student['late'],
            $student['absent']
        );

        $student['below_threshold'] =
            $student['percentage'] !== null
            && $student['percentage'] < $threshold;
    }

    unset($student);

    return $students;
}

function getReportSummary(
    PDO $pdo,
    array $students,
    array $filters
): array {

    $summary = [
        'students' => count($students),
        'present' => 0,
        'late' => 0,
        'absent' => 0,
        'excused' => 0,
        'unmarked' => 0,
        'low_attendance' => 0
    ];

    foreach ($students as $student) {

        foreach ([
            'present',
            'late',
            'absent',
            'excused',
            'unmarked'
        ] as $key) {

            $summary[$key] += $student[$key];
        }

        if ($student['below_threshold']) {

            $summary['low_attendance']++;
        }
    }

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM working_days
        WHERE working_date BETWEEN ? AND ?
        AND is_working_day = 1
    ");

    $stmt->execute([
        $filters['start_date'],
        $filters['end_date']
    ]);

    $summary['working_days'] =
        (int) $stmt->fetchColumn();

    $summary['percentage'] = reportPercentage(
        $summary['present'],
        $summary['late'],
        $summary['absent']
    );

    return $summary;
}

function getDepartmentReport(array $students): array
{
    $departments = [];

    foreach ($students as $student) {

        $name = $student['department']
            ?: 'Unassigned';

        if (!isset($departments[$name])) {

            $departments[$name] = [
                'name' => $name,
                'students' => 0,
                'present' => 0,
                'late' => 0,
                'absent' => 0
            ];
        }

        $departments[$name]['students']++;

        foreach ([
            'present',
            'late',
            'absent'
        ] as $key) {

            $departments[$name][$key] +=
                $student[$key];
        }
    }

    foreach ($departments as &$department) {

        $department['percentage'] =
            reportPercentage(
                $department['present'],
                $department['late'],
                $department['absent']
            );
    }

    unset($department);

    return array_values($departments);
}

function getAttendanceTrend(
    PDO $pdo,
    array $filters
): array {

    $sql = "
        SELECT
            w.working_date,

            SUM(
                CASE WHEN a.status = 'present'
                THEN 1 ELSE 0 END
            ) AS present,

            SUM(
                CASE WHEN a.status = 'late'
                THEN 1 ELSE 0 END
            ) AS late,

            SUM(
                CASE WHEN a.status = 'absent'
                THEN 1 ELSE 0 END
            ) AS absent

        FROM working_days w

        LEFT JOIN users u
            ON u.role = 'student'
            AND u.is_active = 1
            AND DATE(u.created_at) <= w.working_date
    ";

    $params = [];

    if ($filters['department'] !== '') {

        $sql .= " AND u.department = ?";

        $params[] = $filters['department'];
    }

    $sql .= "
        LEFT JOIN attendance a
            ON a.user_id = u.id
            AND a.attendance_date = w.working_date

        WHERE w.working_date BETWEEN ? AND ?
        AND w.is_working_day = 1

        GROUP BY w.working_date

        ORDER BY w.working_date ASC
    ";

    $params[] = $filters['start_date'];
    $params[] = $filters['end_date'];

    $stmt = $pdo->prepare($sql);

    $stmt->execute($params);

    $days = $stmt->fetchAll();

    foreach ($days as &$day) {

        $day['percentage'] = reportPercentage(
            (int) $day['present'],
            (int) $day['late'],
            (int) $day['absent']
        );

        $day['label'] = date(
            'd M',
            strtotime($day['working_date'])
        );
    }

    unset($day);

    return $days;
}
