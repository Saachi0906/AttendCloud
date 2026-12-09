<?php
declare(strict_types=1);

require __DIR__ . '/../includes/auth.php';
requireRole('admin');

require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/attendance.php';

header('Content-Type: application/json; charset=utf-8');

function respond(
    bool $success,
    string $message,
    array $data = [],
    int $statusCode = 200
): void {
    http_response_code($statusCode);

    echo json_encode(array_merge([
        'success' => $success,
        'message' => $message
    ], $data));

    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(false, 'Method not allowed.', [], 405);
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    respond(false, 'Invalid security token.', [], 403);
}

$cardNumber = strtoupper(trim($_POST['card_number'] ?? ''));
$action = $_POST['action'] ?? '';

if ($cardNumber === '' || strlen($cardNumber) > 50) {
    respond(false, 'Please enter a valid RFID card number.', [], 400);
}

if (!in_array($action, ['check_in', 'check_out'], true)) {
    respond(false, 'Invalid scan action.', [], 400);
}

$date = date('Y-m-d');
$now = date('Y-m-d H:i:s');
$currentTime = date('H:i:s');

try {

    if (!isWorkingDay($pdo, $date)) {
        throw new RuntimeException(
            'Today is not a scheduled working day.'
        );
    }

    $pdo->beginTransaction();

    // Identify the student assigned to this card.

    $stmt = $pdo->prepare("
        SELECT
            u.id,
            u.name,
            u.roll_number,
            u.department,
            u.is_active AS student_active,
            r.card_number,
            r.is_active AS card_active
        FROM rfid_cards r
        INNER JOIN users u ON u.id = r.user_id
        WHERE r.card_number = ?
        AND u.role = 'student'
        LIMIT 1
        FOR UPDATE
    ");

    $stmt->execute([$cardNumber]);

    $student = $stmt->fetch();

    if (!$student) {
        throw new RuntimeException(
            'Unknown RFID card. No student is assigned to this card.'
        );
    }

    if (!$student['student_active']) {
        throw new RuntimeException(
            'Access denied. This student account is inactive.'
        );
    }

    if (!$student['card_active']) {
        throw new RuntimeException(
            'Access denied. This RFID card is inactive.'
        );
    }

    $userId = (int) $student['id'];

    $stmt = $pdo->prepare("
        SELECT *
        FROM attendance
        WHERE user_id = ?
        AND attendance_date = ?
        FOR UPDATE
    ");

    $stmt->execute([$userId, $date]);

    $record = $stmt->fetch();

    // =====================================
    // CHECK IN
    // =====================================

    if ($action === 'check_in') {

        $checkInStart = getSetting(
            $pdo,
            'check_in_start',
            '08:00:00'
        );

        $lateAfter = getSetting(
            $pdo,
            'late_after',
            '09:15:00'
        );

        $checkInEnd = getSetting(
            $pdo,
            'check_in_end',
            '12:00:00'
        );

        if ($record) {
            throw new RuntimeException(
                'Attendance is already recorded for this student today.'
            );
        }

        if (
            $currentTime < $checkInStart
            || $currentTime > $checkInEnd
        ) {
            throw new RuntimeException(
                'Check-in is only available between '
                . date('h:i A', strtotime($checkInStart))
                . ' and '
                . date('h:i A', strtotime($checkInEnd))
                . '.'
            );
        }

        $status = $currentTime > $lateAfter
            ? 'late'
            : 'present';

        $stmt = $pdo->prepare("
            INSERT INTO attendance
            (
                user_id,
                attendance_date,
                check_in_time,
                status,
                method,
                remarks
            )
            VALUES (?, ?, ?, ?, 'rfid', ?)
        ");

        $stmt->execute([
            $userId,
            $date,
            $now,
            $status,
            'Recorded using simulated RFID scanner'
        ]);

        $message = 'Check-in successful';

        $checkIn = $now;
        $checkOut = null;

    } else {

        // =====================================
        // CHECK OUT
        // =====================================

        if (!$record || !$record['check_in_time']) {
            throw new RuntimeException(
                'No valid check-in found for this student today.'
            );
        }

        if ($record['check_out_time']) {
            throw new RuntimeException(
                'This student has already checked out today.'
            );
        }

        if (!in_array(
            $record['status'],
            ['present', 'late'],
            true
        )) {
            throw new RuntimeException(
                'This attendance record is not eligible for check-out.'
            );
        }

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

        if (
            $currentTime < $checkOutStart
            || $currentTime > $checkOutEnd
        ) {
            throw new RuntimeException(
                'Check-out is only available between '
                . date('h:i A', strtotime($checkOutStart))
                . ' and '
                . date('h:i A', strtotime($checkOutEnd))
                . '.'
            );
        }

        if ($now < $record['check_in_time']) {
            throw new RuntimeException(
                'Check-out cannot be earlier than check-in.'
            );
        }

        $stmt = $pdo->prepare("
            UPDATE attendance
            SET check_out_time = ?,
                method = 'rfid'
            WHERE id = ?
        ");

        $stmt->execute([
            $now,
            $record['id']
        ]);

        $status = $record['status'];

        $message = 'Check-out successful';

        $checkIn = $record['check_in_time'];
        $checkOut = $now;
    }

    $pdo->commit();

    respond(true, $message, [
        'student' => [
            'id' => $userId,
            'name' => $student['name'],
            'roll_number' => $student['roll_number'],
            'department' => $student['department'],
            'card_number' => $student['card_number']
        ],
        'attendance' => [
            'date' => $date,
            'status' => $status,
            'action' => $action,
            'time' => date('h:i A', strtotime($now)),
            'check_in' => $checkIn
                ? date('h:i A', strtotime($checkIn))
                : null,
            'check_out' => $checkOut
                ? date('h:i A', strtotime($checkOut))
                : null
        ]
    ]);

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    $message = $e instanceof RuntimeException
        && !($e instanceof PDOException)
        ? $e->getMessage()
        : 'Unable to process RFID scan. Please try again.';

    respond(false, $message, [], 400);
}
