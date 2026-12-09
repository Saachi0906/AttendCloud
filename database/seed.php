<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI access only.');
}

require __DIR__ . '/../config/database.php';

try {
    $pdo->beginTransaction();

    // ======================================
    // CREATE ADMIN ACCOUNT
    // ======================================

    $adminPassword = password_hash(
        'Admin@123',
        PASSWORD_DEFAULT
    );

    $stmt = $pdo->prepare("
        INSERT IGNORE INTO users
        (name, email, password_hash, role)
        VALUES (?, ?, ?, 'admin')
    ");

    $stmt->execute([
        'Administrator',
        'admin@attendcloud.local',
        $adminPassword
    ]);

    // ======================================
    // SAMPLE STUDENTS
    // ======================================

    $students = [
        ['Ananya Sharma', 'ananya', 'ST001', 'Computer Science', 5],
        ['Riya Patel', 'riya', 'ST002', 'Computer Science', 5],
        ['Arjun Mehta', 'arjun', 'ST003', 'Information Technology', 5],
        ['Ishita Desai', 'ishita', 'ST004', 'Computer Science', 5],
        ['Kabir Shah', 'kabir', 'ST005', 'Information Technology', 5],
        ['Meera Joshi', 'meera', 'ST006', 'Computer Science', 5],
        ['Aarav Kulkarni', 'aarav', 'ST007', 'Information Technology', 5],
        ['Diya Rao', 'diya', 'ST008', 'Computer Science', 5],
        ['Vivaan Singh', 'vivaan', 'ST009', 'Information Technology', 5],
        ['Sara Verma', 'sara', 'ST010', 'Computer Science', 5]
    ];

    $studentPassword = password_hash(
        'Student@123',
        PASSWORD_DEFAULT
    );

    $insertStudent = $pdo->prepare("
        INSERT IGNORE INTO users
        (name, email, password_hash, role,
         roll_number, department, semester)
        VALUES (?, ?, ?, 'student', ?, ?, ?)
    ");

    $findStudent = $pdo->prepare("
        SELECT id FROM users WHERE email = ?
    ");

    $insertRFID = $pdo->prepare("
        INSERT IGNORE INTO rfid_cards
        (user_id, card_number)
        VALUES (?, ?)
    ");

    $studentIds = [];

    foreach ($students as $index => $student) {
        [$name, $email, $roll, $department, $semester]
            = $student;

        $email .= '@attendcloud.local';

        $insertStudent->execute([
            $name,
            $email,
            $studentPassword,
            $roll,
            $department,
            $semester
        ]);

        $findStudent->execute([$email]);
        $userId = (int) $findStudent->fetchColumn();

        $studentIds[] = $userId;

        $insertRFID->execute([
            $userId,
            'RFID-' . str_pad(
                (string) ($index + 1),
                4,
                '0',
                STR_PAD_LEFT
            )
        ]);
    }

    // ======================================
    // WORKING DAYS
    // ======================================

    $today = new DateTimeImmutable('today');
    $start = $today->modify('-30 days');

    $insertDay = $pdo->prepare("
        INSERT IGNORE INTO working_days
        (working_date, is_working_day, description)
        VALUES (?, ?, ?)
    ");

    $insertAttendance = $pdo->prepare("
        INSERT IGNORE INTO attendance
        (user_id, attendance_date, check_in_time,
         check_out_time, status, method)
        VALUES (?, ?, ?, ?, ?, 'manual')
    ");

    mt_srand(42);

    for (
        $day = $start;
        $day <= $today;
        $day = $day->modify('+1 day')
    ) {
        $date = $day->format('Y-m-d');

        $isWorkingDay = (int) $day->format('N') <= 5;

        $insertDay->execute([
            $date,
            (int) $isWorkingDay,
            $isWorkingDay ? 'Working day' : 'Weekend'
        ]);

        // Leave today's attendance empty for testing.
        if (!$isWorkingDay || $day >= $today) {
            continue;
        }

        foreach ($studentIds as $index => $userId) {

            // Different attendance patterns for each student.
            $attendanceChance = 95 - ($index * 4);
            $random = mt_rand(1, 100);

            if ($random > $attendanceChance) {
                $status = 'absent';
                $checkIn = null;
                $checkOut = null;

            } elseif (mt_rand(1, 100) <= 15) {
                $status = 'late';
                $checkIn = $date . ' 09:25:00';
                $checkOut = $date . ' 16:00:00';

            } else {
                $status = 'present';
                $checkIn = $date . ' 08:55:00';
                $checkOut = $date . ' 16:00:00';
            }

            $insertAttendance->execute([
                $userId,
                $date,
                $checkIn,
                $checkOut,
                $status
            ]);
        }
    }

    // ======================================
    // SAMPLE NOTIFICATIONS
    // ======================================

    $insertNotification = $pdo->prepare("
        INSERT INTO notifications
        (user_id, title, message, type)
        SELECT ?, ?, ?, ?
        WHERE NOT EXISTS (
            SELECT 1 FROM notifications
            WHERE user_id = ? AND title = ?
        )
    ");

    foreach ($studentIds as $userId) {
        $insertNotification->execute([
            $userId,
            'Welcome to AttendCloud',
            'You can now track your attendance online.',
            'success',
            $userId,
            'Welcome to AttendCloud'
        ]);
    }

    $pdo->commit();

    echo "\n====================================\n";
    echo " AttendCloud sample data created!\n";
    echo "====================================\n";
    echo "Admin accounts: 1\n";
    echo "Student accounts: 10\n";
    echo "RFID cards: 10\n";
    echo "Historical attendance: Generated\n";
    echo "Notifications: Generated\n";
    echo "====================================\n";

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    echo "Seeding failed: " . $e->getMessage() . PHP_EOL;
    exit(1);
}
