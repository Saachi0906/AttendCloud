<?php
declare(strict_types=1);

function createNotification(
    PDO $pdo,
    int $userId,
    string $title,
    string $message,
    string $type = 'info',
    ?string $key = null
): bool {

    $stmt = $pdo->prepare("
        INSERT INTO notifications
        (
            user_id,
            title,
            message,
            type,
            notification_key
        )
        VALUES (?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE id = id
    ");

    $stmt->execute([
        $userId,
        $title,
        $message,
        $type,
        $key
    ]);

    return $stmt->rowCount() === 1;
}

function getNotifications(
    PDO $pdo,
    int $userId
): array {

    $stmt = $pdo->prepare("
        SELECT *
        FROM notifications
        WHERE user_id = ?
        ORDER BY created_at DESC, id DESC
    ");

    $stmt->execute([$userId]);

    return $stmt->fetchAll();
}

function getUnreadCount(
    PDO $pdo,
    int $userId
): int {

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM notifications
        WHERE user_id = ?
        AND is_read = 0
    ");

    $stmt->execute([$userId]);

    return (int) $stmt->fetchColumn();
}

function markNotificationRead(
    PDO $pdo,
    int $notificationId,
    int $userId
): void {

    $stmt = $pdo->prepare("
        UPDATE notifications
        SET is_read = 1
        WHERE id = ?
        AND user_id = ?
    ");

    $stmt->execute([
        $notificationId,
        $userId
    ]);
}

function markAllNotificationsRead(
    PDO $pdo,
    int $userId
): void {

    $stmt = $pdo->prepare("
        UPDATE notifications
        SET is_read = 1
        WHERE user_id = ?
    ");

    $stmt->execute([$userId]);
}

function generateAttendanceAlerts(PDO $pdo): int
{
    $threshold = (float) getSetting(
        $pdo,
        'attendance_threshold',
        '75'
    );

    // Use completed days only.

    $filters = [
        'start_date' => date(
            'Y-m-d',
            strtotime('-30 days')
        ),
        'end_date' => date(
            'Y-m-d',
            strtotime('-1 day')
        ),
        'department' => ''
    ];

    $students = getStudentReport(
        $pdo,
        $filters,
        $threshold
    );

    $admins = $pdo->query("
        SELECT id
        FROM users
        WHERE role = 'admin'
        AND is_active = 1
    ")->fetchAll(PDO::FETCH_COLUMN);

    $week = date('o-W');

    $generated = 0;

    $pdo->beginTransaction();

    try {

        foreach ($students as $student) {

            $recordedDays =
                $student['present']
                + $student['late']
                + $student['absent'];

            // Avoid warnings based on very little data.

            if (
                !$student['below_threshold']
                || $recordedDays < 5
            ) {
                continue;
            }

            $studentId = (int) $student['id'];

            $percentage = number_format(
                $student['percentage'],
                1
            );

            $message =
                "Your attendance is currently "
                . $percentage
                . "%. The required minimum is "
                . $threshold
                . "%. Please improve your attendance.";

            if (createNotification(
                $pdo,
                $studentId,
                'Low Attendance Alert',
                $message,
                'warning',
                'low-attendance-' . $week
            )) {

                $generated++;
            }

            foreach ($admins as $adminId) {

                $adminMessage =
                    $student['name']
                    . ' ('
                    . $student['roll_number']
                    . ') has attendance of '
                    . $percentage
                    . '%, below the required '
                    . $threshold
                    . '%.';

                if (createNotification(
                    $pdo,
                    (int) $adminId,
                    'Student Attendance Alert',
                    $adminMessage,
                    'warning',
                    'student-alert-'
                    . $studentId
                    . '-'
                    . $week
                )) {

                    $generated++;
                }
            }
        }

        $pdo->commit();

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $e;
    }

    return $generated;
}
