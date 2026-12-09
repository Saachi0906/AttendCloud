<?php
declare(strict_types=1);

function getStudentById(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare("
        SELECT
            u.*,
            r.card_number,
            r.is_active AS card_active
        FROM users u
        LEFT JOIN rfid_cards r ON r.user_id = u.id
        WHERE u.id = ?
        AND u.role = 'student'
    ");

    $stmt->execute([$id]);

    return $stmt->fetch() ?: null;
}

function studentFlash(string $message, string $type): void
{
    $_SESSION['student_flash'] = [
        'message' => $message,
        'type' => $type
    ];
}

function redirectStudents(): void
{
    header('Location: /admin/students.php');
    exit;
}

function generateRFID(PDO $pdo): string
{
    do {

        $cardNumber = 'RFID-' . strtoupper(
            bin2hex(random_bytes(4))
        );

        $stmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM rfid_cards
            WHERE card_number = ?
        ");

        $stmt->execute([$cardNumber]);

    } while ((int) $stmt->fetchColumn() > 0);

    return $cardNumber;
}
