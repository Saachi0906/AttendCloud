
<?php

require __DIR__ . '/../includes/auth.php';
requireRole('student');

require __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/notifications.php';

$pageTitle = 'My Notifications';

$userId = (int) $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {

        http_response_code(403);
        exit('Invalid security token.');
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'read_one') {

        markNotificationRead(
            $pdo,
            (int) ($_POST['notification_id'] ?? 0),
            $userId
        );

    } elseif ($action === 'read_all') {

        markAllNotificationsRead(
            $pdo,
            $userId
        );

    } else {

        http_response_code(400);
        exit('Invalid action.');
    }

    header('Location: /student/notifications.php');
    exit;
}

require __DIR__ . '/../includes/header.php';

?>

<section class="welcome-section">

    <div>

        <span class="section-eyebrow">
            STUDENT COMMUNICATION
        </span>

        <h1>My Notifications</h1>

        <p>
            View attendance alerts and important announcements.
        </p>

    </div>

</section>

<?php require __DIR__
    . '/../includes/notification-panel.php'; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
