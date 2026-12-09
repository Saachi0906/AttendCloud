<?php
declare(strict_types=1);

require __DIR__ . '/../includes/auth.php';
requireRole('admin');

require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/attendance.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    exit('Invalid request.');
}

$action = $_POST['action'] ?? '';
$date = $_POST['date'] ?? date('Y-m-d');
$userId = (int) ($_POST['student_id'] ?? 0);

if (!isValidAttendanceDate($date)) {

    adminAttendanceFlash(
        'Please select a valid attendance date.',
        'error'
    );

    redirectAttendance(date('Y-m-d'));
}

try {

    // =====================================
    // MANUAL ATTENDANCE
    // =====================================

    if ($action === 'save') {

        $status = $_POST['status'] ?? '';
        $checkIn = trim($_POST['check_in'] ?? '');
        $checkOut = trim($_POST['check_out'] ?? '');
        $remarks = trim($_POST['remarks'] ?? '');

        $allowedStatuses = [
            'present',
            'absent',
            'late',
            'excused'
        ];

        if (!in_array($status, $allowedStatuses, true)) {
            throw new RuntimeException(
                'Invalid attendance status.'
            );
        }

        if (strlen($remarks) > 255) {
            throw new RuntimeException(
                'Remarks must not exceed 255 characters.'
            );
        }

        $pdo->beginTransaction();

        $stmt = $pdo->prepare("
            SELECT id, is_active
            FROM users
            WHERE id = ?
            AND role = 'student'
            AND DATE(created_at) <= ?
            FOR UPDATE
        ");

        $stmt->execute([$userId, $date]);

        $student = $stmt->fetch();

        if (!$student) {
            throw new RuntimeException(
                'Student was not enrolled on this date.'
            );
        }

        $existing = getAttendanceForDate(
            $pdo,
            $userId,
            $date
        );

        if (!$student['is_active'] && !$existing) {
            throw new RuntimeException(
                'Cannot create attendance for an inactive student.'
            );
        }

        if (
            !isWorkingDay($pdo, $date)
            && !$existing
        ) {
            throw new RuntimeException(
                'The selected date is not a working day.'
            );
        }

        // Absent and excused students have no
        // check-in or check-out timestamps.

        if (in_array($status, ['absent', 'excused'], true)) {

            $checkIn = '';
            $checkOut = '';
        }

        foreach ([$checkIn, $checkOut] as $time) {

            if (
                $time !== ''
                && !preg_match(
                    '/^(?:[01]\d|2[0-3]):[0-5]\d$/',
                    $time
                )
            ) {
                throw new RuntimeException(
                    'Invalid attendance time.'
                );
            }
        }

        if ($checkOut !== '' && $checkIn === '') {
            throw new RuntimeException(
                'Check-in time is required before check-out.'
            );
        }

        if (
            $checkIn !== ''
            && $checkOut !== ''
            && $checkOut < $checkIn
        ) {
            throw new RuntimeException(
                'Check-out cannot be earlier than check-in.'
            );
        }

        $checkInValue = $checkIn !== ''
            ? $date . ' ' . $checkIn . ':00'
            : null;

        $checkOutValue = $checkOut !== ''
            ? $date . ' ' . $checkOut . ':00'
            : null;

        if (
            ($checkInValue && $checkInValue > date('Y-m-d H:i:s'))
            || ($checkOutValue && $checkOutValue > date('Y-m-d H:i:s'))
        ) {
            throw new RuntimeException(
                'Attendance timestamps cannot be in the future.'
            );
        }

        if ($existing) {

            $stmt = $pdo->prepare("
                UPDATE attendance
                SET
                    status = ?,
                    check_in_time = ?,
                    check_out_time = ?,
                    remarks = ?,
                    method = 'manual'
                WHERE id = ?
            ");

            $stmt->execute([
                $status,
                $checkInValue,
                $checkOutValue,
                $remarks ?: null,
                $existing['id']
            ]);

        } else {

            $stmt = $pdo->prepare("
                INSERT INTO attendance
                (
                    user_id,
                    attendance_date,
                    check_in_time,
                    check_out_time,
                    status,
                    method,
                    remarks
                )
                VALUES (?, ?, ?, ?, ?, 'manual', ?)
            ");

            $stmt->execute([
                $userId,
                $date,
                $checkInValue,
                $checkOutValue,
                $status,
                $remarks ?: null
            ]);
        }

        $pdo->commit();

        adminAttendanceFlash(
            'Attendance saved successfully.',
            'success'
        );

        redirectAttendance($date);
    }

    // =====================================
    // BULK ATTENDANCE
    // =====================================

    if (
        in_array(
            $action,
            ['bulk_present', 'bulk_absent'],
            true
        )
    ) {

        if (!isWorkingDay($pdo, $date)) {
            throw new RuntimeException(
                'The selected date is not a working day.'
            );
        }

        if (
            $action === 'bulk_absent'
            && $date === date('Y-m-d')
        ) {

            $closingTime = getSetting(
                $pdo,
                'check_out_end',
                '17:00:00'
            );

            if (date('H:i:s') < $closingTime) {

                throw new RuntimeException(
                    'Today can only be finalized after '
                    . date('h:i A', strtotime($closingTime))
                    . '.'
                );
            }
        }

        $pdo->beginTransaction();

        $sql = "
            SELECT id
            FROM users
            WHERE role = 'student'
            AND is_active = 1
            AND DATE(created_at) <= ?
        ";

        $params = [$date];

        if ($action === 'bulk_present') {

            $selected = $_POST['student_ids'] ?? [];

            if (!is_array($selected)) {
                throw new RuntimeException(
                    'Invalid student selection.'
                );
            }

            $selected = array_values(
                array_unique(
                    array_filter(
                        array_map('intval', $selected),
                        fn($id) => $id > 0
                    )
                )
            );

            if (!$selected) {
                throw new RuntimeException(
                    'Please select at least one student.'
                );
            }

            $placeholders = implode(
                ',',
                array_fill(0, count($selected), '?')
            );

            $sql .= " AND id IN ($placeholders)";

            $params = array_merge(
                $params,
                $selected
            );
        }

        $sql .= " ORDER BY id FOR UPDATE";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        $studentIds = $stmt->fetchAll(
            PDO::FETCH_COLUMN
        );

        $status = $action === 'bulk_present'
            ? 'present'
            : 'absent';

        $remarks = $action === 'bulk_present'
            ? 'Marked present by administrator'
            : 'No attendance recorded for this day';

        $insert = $pdo->prepare("
            INSERT INTO attendance
            (
                user_id,
                attendance_date,
                status,
                method,
                remarks
            )
            VALUES (?, ?, ?, 'manual', ?)
        ");

        $affected = 0;

        foreach ($studentIds as $id) {

            $existing = getAttendanceForDate(
                $pdo,
                (int) $id,
                $date
            );

            // Never overwrite existing attendance
            // during a bulk operation.

            if ($existing) {
                continue;
            }

            $insert->execute([
                $id,
                $date,
                $status,
                $remarks
            ]);

            $affected++;
        }

        $pdo->commit();

        adminAttendanceFlash(
            $affected . ' student(s) marked '
            . $status
            . '. Existing records were preserved.',
            'success'
        );

        redirectAttendance($date);
    }

    throw new RuntimeException('Invalid action.');

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    $message = $e instanceof RuntimeException
        && !($e instanceof PDOException)
        ? $e->getMessage()
        : 'Unable to save attendance. Please try again.';

    adminAttendanceFlash($message, 'error');

    if ($action === 'save') {

        header(
            'Location: /admin/attendance-form.php?id='
            . $userId
            . '&date='
            . urlencode($date)
        );

        exit;
    }

    redirectAttendance($date);
}
