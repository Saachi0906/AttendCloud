<?php
declare(strict_types=1);

function getSetting(PDO $pdo, string $key, string $default = ''): string
{
    $stmt = $pdo->prepare("
        SELECT setting_value
        FROM settings
        WHERE setting_key = ?
    ");

    $stmt->execute([$key]);

    $value = $stmt->fetchColumn();

    return $value !== false ? (string) $value : $default;
}

function getStudentStats(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare("
        SELECT
            COUNT(*) AS total,
            SUM(status = 'present') AS present,
            SUM(status = 'late') AS late,
            SUM(status = 'absent') AS absent,
            SUM(status = 'excused') AS excused
        FROM attendance
        WHERE user_id = ?
        AND attendance_date <= CURDATE()
    ");

    $stmt->execute([$userId]);

    $data = $stmt->fetch();

    $present = (int) $data['present'];
    $late = (int) $data['late'];
    $absent = (int) $data['absent'];
    $excused = (int) $data['excused'];

    $attended = $present + $late;
    $eligible = $attended + $absent;

    $percentage = $eligible > 0
        ? round(($attended / $eligible) * 100, 1)
        : null;

    return [
        'total' => (int) $data['total'],
        'present' => $present,
        'late' => $late,
        'absent' => $absent,
        'excused' => $excused,
        'attended' => $attended,
        'eligible' => $eligible,
        'percentage' => $percentage
    ];
}

function getTodayAttendance(PDO $pdo, int $userId): ?array
{
    $stmt = $pdo->prepare("
        SELECT *
        FROM attendance
        WHERE user_id = ?
        AND attendance_date = ?
    ");

    $stmt->execute([
        $userId,
        date('Y-m-d')
    ]);

    return $stmt->fetch() ?: null;
}

function isWorkingDay(PDO $pdo, string $date): bool
{
    $stmt = $pdo->prepare("
        SELECT is_working_day
        FROM working_days
        WHERE working_date = ?
    ");

    $stmt->execute([$date]);

    $value = $stmt->fetchColumn();

    if ($value !== false) {
        return (bool) $value;
    }

    return (int) date('N', strtotime($date)) <= 5;
}

function formatAttendanceTime(?string $time): string
{
    return $time
        ? date('h:i A', strtotime($time))
        : '—';
}

function isValidAttendanceDate(string $date): bool
{
    $parsed = DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        $date
    );

    return $parsed !== false
        && $parsed->format('Y-m-d') === $date
        && $date <= date('Y-m-d');
}

function adminAttendanceFlash(
    string $message,
    string $type
): void
{
    $_SESSION['admin_attendance_flash'] = [
        'message' => $message,
        'type' => $type
    ];
}

function redirectAttendance(string $date): void
{
    header(
        'Location: /admin/attendance.php?date='
        . urlencode($date)
    );

    exit;
}

function getAttendanceForDate(
    PDO $pdo,
    int $userId,
    string $date
): ?array
{
    $stmt = $pdo->prepare("
        SELECT *
        FROM attendance
        WHERE user_id = ?
        AND attendance_date = ?
    ");

    $stmt->execute([$userId, $date]);

    return $stmt->fetch() ?: null;
}

function getDailyAttendanceStats(
    PDO $pdo,
    string $date
): array
{
    $stmt = $pdo->prepare("
        SELECT
            COUNT(*) AS total,
            SUM(a.status = 'present') AS present,
            SUM(a.status = 'absent') AS absent,
            SUM(a.status = 'late') AS late,
            SUM(a.status = 'excused') AS excused,
            SUM(a.id IS NULL) AS unmarked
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
    ");

    $stmt->execute([$date, $date]);

    $result = $stmt->fetch();

    return array_map(
        fn($value) => (int) $value,
        $result
    );
}
