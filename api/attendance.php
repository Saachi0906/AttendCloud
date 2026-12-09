<?php
declare(strict_types=1);

require __DIR__ . '/../includes/auth.php';
requireRole('student');

require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/attendance.php';

function finishAttendance(string $message, string $type): void
{
    $_SESSION['attendance_flash'] = [
        'message' => $message,
        'type' => $type
    ];

    header('Location: /student/dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    exit('Invalid request.');
}

$userId = (int) $_SESSION['user_id'];
$action = $_POST['action'] ?? '';

$today = date('Y-m-d');
$now = date('Y-m-d H:i:s');
$currentTime = date('H:i:s');

try {

    $pdo->beginTransaction();

    // Lock the student record to prevent simultaneous scans.

    $stmt = $pdo->prepare("
        SELECT id
        FROM users
        WHERE id = ?
        AND role = 'student'
        AND is_active = 1
        FOR UPDATE
    ");

    $stmt->execute([$userId]);

    if (!$stmt->fetchColumn()) {
        $pdo->rollBack();
        finishAttendance('Your account is inactive.', 'error');
    }

    $record = getTodayAttendance($pdo, $userId);

    if ($action === 'check_in') {

        if (!isWorkingDay($pdo, $today)) {
            $pdo->rollBack();

            finishAttendance(
                'Today is not a scheduled working day.',
                'error'
            );
        }

        if ($record) {
            $pdo->rollBack();

            finishAttendance(
                'Attendance has already been recorded today.',
                'error'
            );
        }

        $startTime = getSetting(
            $pdo,
            'check_in_start',
            '08:00:00'
        );

        $lateAfter = getSetting(
            $pdo,
            'late_after',
            '09:15:00'
        );

        if ($currentTime < $startTime) {
            $pdo->rollBack();

            finishAttendance(
                'Check-in opens at ' .
                date('h:i A', strtotime($startTime)),
                'error'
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
                method
            )
            VALUES (?, ?, ?, ?, 'web')
        ");

        $stmt->execute([
            $userId,
            $today,
            $now,
            $status
        ]);

        $pdo->commit();

        finishAttendance(
            'Checked in successfully at ' .
            date('h:i A') . '.',
            'success'
        );

    } elseif ($action === 'check_out') {

        if (!$record || !$record['check_in_time']) {
            $pdo->rollBack();

            finishAttendance(
                'You must check in first.',
                'error'
            );
        }

        if ($record['check_out_time']) {
            $pdo->rollBack();

            finishAttendance(
                'You have already checked out today.',
                'error'
            );
        }

        $stmt = $pdo->prepare("
            UPDATE attendance
            SET check_out_time = ?
            WHERE id = ?
        ");

        $stmt->execute([
            $now,
            $record['id']
        ]);

        $pdo->commit();

        finishAttendance(
            'Checked out successfully at ' .
            date('h:i A') . '.',
            'success'
        );

    } else {

        $pdo->rollBack();

        finishAttendance(
            'Invalid attendance action.',
            'error'
        );
    }

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    finishAttendance(
        'Unable to record attendance. Please try again.',
        'error'
    );
}
