<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {

    http_response_code(403);
    exit('CLI access only.');
}

require __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/attendance.php';
require_once __DIR__ . '/../includes/reports.php';
require_once __DIR__ . '/../includes/notifications.php';

try {

    $count = generateAttendanceAlerts($pdo);

    echo "AttendCloud Notification Service" . PHP_EOL;

    echo "Generated notifications: "
        . $count
        . PHP_EOL;

} catch (Throwable $e) {

    fwrite(
        STDERR,
        "Notification generation failed: "
        . $e->getMessage()
        . PHP_EOL
    );

    exit(1);
}
