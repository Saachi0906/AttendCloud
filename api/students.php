<?php
declare(strict_types=1);

require __DIR__ . '/../includes/auth.php';
requireRole('admin');

require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/student-management.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    exit('Invalid request.');
}

$action = $_POST['action'] ?? '';
$id = (int) ($_POST['student_id'] ?? 0);

try {

    // =====================================
    // ADD OR UPDATE STUDENT
    // =====================================

    if (in_array($action, ['create', 'update'], true)) {

        $name = trim($_POST['name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $rollNumber = strtoupper(trim($_POST['roll_number'] ?? ''));
        $department = trim($_POST['department'] ?? '');
        $semester = (int) ($_POST['semester'] ?? 0);
        $phone = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $cardNumber = strtoupper(trim($_POST['card_number'] ?? ''));

        $formUrl = '/admin/student-form.php';

        if ($action === 'update') {
            $formUrl .= '?id=' . $id;
        }

        if (
            $name === ''
            || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || $rollNumber === ''
            || $department === ''
            || $semester < 1
            || $semester > 8
            || strlen($name) > 100
            || strlen($email) > 150
            || strlen($rollNumber) > 30
            || strlen($department) > 100
            || strlen($phone) > 20
            || strlen($cardNumber) > 50
        ) {

            studentFlash(
                'Please enter valid student information.',
                'error'
            );

            header('Location: ' . $formUrl);
            exit;
        }

        if (
            ($action === 'create' || $password !== '')
            && (strlen($password) < 8 || strlen($password) > 72)
        ) {

            studentFlash(
                'Password must contain between 8 and 72 bytes.',
                'error'
            );

            header('Location: ' . $formUrl);
            exit;
        }

        $pdo->beginTransaction();

        if ($action === 'update') {

            $stmt = $pdo->prepare("
                SELECT id
                FROM users
                WHERE id = ?
                AND role = 'student'
                FOR UPDATE
            ");

            $stmt->execute([$id]);

            if (!$stmt->fetchColumn()) {
                throw new RuntimeException('Student not found.');
            }
        }

        // Check for duplicate email or roll number.

        $stmt = $pdo->prepare("
            SELECT id
            FROM users
            WHERE (email = ? OR roll_number = ?)
            AND id != ?
            LIMIT 1
        ");

        $stmt->execute([
            $email,
            $rollNumber,
            $action === 'update' ? $id : 0
        ]);

        if ($stmt->fetch()) {

            $pdo->rollBack();

            studentFlash(
                'Email or roll number already exists.',
                'error'
            );

            header('Location: ' . $formUrl);
            exit;
        }

        if ($action === 'create') {

            $stmt = $pdo->prepare("
                INSERT INTO users
                (
                    name,
                    email,
                    password_hash,
                    role,
                    roll_number,
                    department,
                    semester,
                    phone
                )
                VALUES (?, ?, ?, 'student', ?, ?, ?, ?)
            ");

            $stmt->execute([
                $name,
                $email,
                password_hash($password, PASSWORD_DEFAULT),
                $rollNumber,
                $department,
                $semester,
                $phone ?: null
            ]);

            $id = (int) $pdo->lastInsertId();

        } else {

            $stmt = $pdo->prepare("
                UPDATE users
                SET
                    name = ?,
                    email = ?,
                    roll_number = ?,
                    department = ?,
                    semester = ?,
                    phone = ?
                WHERE id = ?
                AND role = 'student'
            ");

            $stmt->execute([
                $name,
                $email,
                $rollNumber,
                $department,
                $semester,
                $phone ?: null,
                $id
            ]);

            if ($password !== '') {

                $stmt = $pdo->prepare("
                    UPDATE users
                    SET password_hash = ?
                    WHERE id = ?
                    AND role = 'student'
                ");

                $stmt->execute([
                    password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    ),
                    $id
                ]);
            }
        }

        // =====================================
        // ASSIGN RFID CARD
        // =====================================

        $assignRFID = isset($_POST['assign_rfid']);

        if ($assignRFID) {

            if ($cardNumber === '') {
                $cardNumber = generateRFID($pdo);
            }

            $stmt = $pdo->prepare("
                SELECT id
                FROM rfid_cards
                WHERE card_number = ?
                AND user_id != ?
            ");

            $stmt->execute([$cardNumber, $id]);

            if ($stmt->fetch()) {

                $pdo->rollBack();

                studentFlash(
                    'This RFID card is already assigned.',
                    'error'
                );

                header('Location: ' . $formUrl);
                exit;
            }

            $stmt = $pdo->prepare("
                SELECT id
                FROM rfid_cards
                WHERE user_id = ?
            ");

            $stmt->execute([$id]);

            $existingCard = $stmt->fetchColumn();

            if ($existingCard) {

                $stmt = $pdo->prepare("
                    UPDATE rfid_cards
                    SET card_number = ?, is_active = 1
                    WHERE user_id = ?
                ");

                $stmt->execute([
                    $cardNumber,
                    $id
                ]);

            } else {

                $stmt = $pdo->prepare("
                    INSERT INTO rfid_cards
                    (user_id, card_number, is_active)
                    VALUES (?, ?, 1)
                ");

                $stmt->execute([
                    $id,
                    $cardNumber
                ]);
            }

        } else {

            $stmt = $pdo->prepare("
                UPDATE rfid_cards
                SET is_active = 0
                WHERE user_id = ?
            ");

            $stmt->execute([$id]);
        }

        // Welcome notification for new students.

        if ($action === 'create') {

            $stmt = $pdo->prepare("
                INSERT INTO notifications
                (user_id, title, message, type)
                VALUES (?, ?, ?, 'success')
            ");

            $stmt->execute([
                $id,
                'Welcome to AttendCloud',
                'Your student account has been created. You can now track your attendance.'
            ]);
        }

        $pdo->commit();

        studentFlash(
            $action === 'create'
                ? 'Student added successfully.'
                : 'Student updated successfully.',
            'success'
        );

        redirectStudents();
    }

    // =====================================
    // ACTIVATE OR DEACTIVATE ACCOUNT
    // =====================================

    if (in_array($action, ['activate', 'deactivate'], true)) {

        $active = $action === 'activate' ? 1 : 0;

        $pdo->beginTransaction();

        $stmt = $pdo->prepare("
            SELECT id
            FROM users
            WHERE id = ?
            AND role = 'student'
            FOR UPDATE
        ");

        $stmt->execute([$id]);

        if (!$stmt->fetchColumn()) {
            throw new RuntimeException('Student not found.');
        }

        $stmt = $pdo->prepare("
            UPDATE users
            SET is_active = ?
            WHERE id = ?
            AND role = 'student'
        ");

        $stmt->execute([$active, $id]);

        $pdo->commit();

        studentFlash(
            $active
                ? 'Student account activated.'
                : 'Student account deactivated.',
            'success'
        );

        redirectStudents();
    }

    studentFlash('Invalid action.', 'error');
    redirectStudents();

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    studentFlash(
        'Unable to save changes. Please check the information and try again.',
        'error'
    );

    if ($action === 'create' || $action === 'update') {

        header(
            'Location: /admin/student-form.php'
            . ($action === 'update' ? '?id=' . $id : '')
        );

        exit;
    }

    redirectStudents();
}
