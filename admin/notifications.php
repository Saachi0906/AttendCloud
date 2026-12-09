
<?php

require __DIR__ . '/../includes/auth.php';
requireRole('admin');

require __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/attendance.php';
require_once __DIR__ . '/../includes/reports.php';
require_once __DIR__ . '/../includes/notifications.php';

$pageTitle = 'Notifications';

$userId = (int) $_SESSION['user_id'];

$error = '';

$success = $_SESSION['notification_success'] ?? '';

unset($_SESSION['notification_success']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {

            throw new RuntimeException(
                'Invalid security token.'
            );
        }

        $action = $_POST['action'] ?? '';

        if ($action === 'read_one') {

            markNotificationRead(
                $pdo,
                (int) ($_POST['notification_id'] ?? 0),
                $userId
            );

        } elseif ($action === 'read_all') {

            markAllNotificationsRead($pdo, $userId);

        } elseif ($action === 'generate_alerts') {

            $count = generateAttendanceAlerts($pdo);

            $_SESSION['notification_success'] =
                $count . ' new attendance notifications generated.';

        } elseif ($action === 'send_announcement') {

            $recipient = $_POST['recipient'] ?? '';
            $title = trim($_POST['title'] ?? '');
            $message = trim($_POST['message'] ?? '');
            $type = $_POST['type'] ?? 'info';

            if (
                $title === ''
                || $message === ''
                || strlen($title) > 150
                || strlen($message) > 5000
            ) {

                throw new RuntimeException(
                    'Please enter a valid title and message.'
                );
            }

            if (!in_array(
                $type,
                ['info', 'warning', 'success', 'danger'],
                true
            )) {

                throw new RuntimeException(
                    'Invalid notification type.'
                );
            }

            if ($recipient === 'all') {

                $recipients = $pdo->query("
                    SELECT id
                    FROM users
                    WHERE role = 'student'
                    AND is_active = 1
                ")->fetchAll(PDO::FETCH_COLUMN);

            } else {

                $stmt = $pdo->prepare("
                    SELECT id
                    FROM users
                    WHERE id = ?
                    AND role = 'student'
                    AND is_active = 1
                ");

                $stmt->execute([(int) $recipient]);

                $recipients = $stmt->fetchAll(
                    PDO::FETCH_COLUMN
                );
            }

            if (!$recipients) {

                throw new RuntimeException(
                    'No valid recipients found.'
                );
            }

            $pdo->beginTransaction();

            foreach ($recipients as $recipientId) {

                createNotification(
                    $pdo,
                    (int) $recipientId,
                    $title,
                    $message,
                    $type
                );
            }

            $pdo->commit();

            $_SESSION['notification_success'] =
                'Announcement sent to '
                . count($recipients)
                . ' student(s).';

        } else {

            throw new RuntimeException(
                'Invalid notification action.'
            );
        }

        header('Location: /admin/notifications.php');
        exit;

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log($e->getMessage());

        $error = $e instanceof RuntimeException
            && !($e instanceof PDOException)
            ? $e->getMessage()
            : 'Unable to process the notification.';
    }
}

$students = $pdo->query("
    SELECT id, name, roll_number
    FROM users
    WHERE role = 'student'
    AND is_active = 1
    ORDER BY name
")->fetchAll();

require __DIR__ . '/../includes/header.php';

?>

<section class="welcome-section">

    <div>

        <span class="section-eyebrow">
            COMMUNICATION CENTER
        </span>

        <h1>Notification Center</h1>

        <p>
            Manage attendance alerts and student announcements.
        </p>

    </div>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= escape(csrfToken()) ?>"
        >

        <button
            class="primary-button"
            name="action"
            value="generate_alerts"
        >

            <i data-lucide="bell-ring"></i>
            Generate Attendance Alerts

        </button>

    </form>

</section>

<?php if ($success): ?>

    <div class="feedback-banner success">
        <?= escape($success) ?>
    </div>

<?php endif; ?>

<?php if ($error): ?>

    <div class="feedback-banner error">
        <?= escape($error) ?>
    </div>

<?php endif; ?>

<div class="notification-layout">

    <div>

        <?php require __DIR__
            . '/../includes/notification-panel.php'; ?>

    </div>

    <article class="dashboard-card announcement-card">

        <div class="card-heading">

            <div>

                <h3>Send Announcement</h3>

                <p>Send a notification to students.</p>

            </div>

            <div class="stat-icon blue">
                <i data-lucide="megaphone"></i>
            </div>

        </div>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= escape(csrfToken()) ?>"
            >

            <div class="form-group">

                <label>Recipient</label>

                <select name="recipient" required>

                    <option value="all">
                        All Students
                    </option>

                    <?php foreach ($students as $student): ?>

                        <option value="<?= (int) $student['id'] ?>">

                            <?= escape($student['name']) ?>

                            (<?= escape($student['roll_number']) ?>)

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="form-group">

                <label>Notification Type</label>

                <select name="type">

                    <option value="info">Information</option>
                    <option value="warning">Warning</option>
                    <option value="success">Success</option>
                    <option value="danger">Urgent</option>

                </select>

            </div>

            <div class="form-group">

                <label>Title</label>

                <input
                    name="title"
                    maxlength="150"
                    placeholder="Announcement title"
                    required
                >

            </div>

            <div class="form-group">

                <label>Message</label>

                <textarea
                    name="message"
                    rows="5"
                    maxlength="5000"
                    placeholder="Write your announcement..."
                    required
                ></textarea>

            </div>

            <button
                class="primary-button full-width-button"
                name="action"
                value="send_announcement"
            >

                <i data-lucide="send"></i>

                Send Notification

            </button>

        </form>

    </article>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
