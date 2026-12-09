
<?php

$notifications = getNotifications(
    $pdo,
    (int) $_SESSION['user_id']
);

$unreadCount = getUnreadCount(
    $pdo,
    (int) $_SESSION['user_id']
);

$warningCount = count(array_filter(
    $notifications,
    fn($notification) =>
        $notification['type'] === 'warning'
));

$notificationIcons = [
    'info' => 'info',
    'warning' => 'alert-triangle',
    'success' => 'check-circle',
    'danger' => 'circle-x'
];

?>

<section class="notification-stats">

    <?php foreach ([
        ['Total Notifications', count($notifications), 'bell', 'blue'],
        ['Unread Notifications', $unreadCount, 'mail', 'orange'],
        ['Warning Notifications', $warningCount, 'alert-triangle', 'red']
    ] as $stat): ?>

        <article class="stat-card">

            <div class="stat-top">

                <span><?= escape($stat[0]) ?></span>

                <div class="stat-icon <?= $stat[3] ?>">
                    <i data-lucide="<?= $stat[2] ?>"></i>
                </div>

            </div>

            <h2><?= $stat[1] ?></h2>

        </article>

    <?php endforeach; ?>

</section>

<section class="dashboard-card">

    <div class="card-heading">

        <div>
            <h3>Recent Notifications</h3>
            <p>Stay updated with important information.</p>
        </div>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= escape(csrfToken()) ?>"
            >

            <button
                type="submit"
                name="action"
                value="read_all"
                class="secondary-button"
            >
                <i data-lucide="check-check"></i>
                Mark all as read
            </button>

        </form>

    </div>

    <div class="notification-list">

        <?php if (!$notifications): ?>

            <div class="empty-state">
                No notifications yet.
            </div>

        <?php endif; ?>

        <?php foreach ($notifications as $notification): ?>

            <article class="notification-item
                <?= !$notification['is_read'] ? 'unread' : '' ?>">

                <div class="notification-type-icon
                    <?= escape($notification['type']) ?>">

                    <i data-lucide="<?=
                        $notificationIcons[$notification['type']]
                        ?? 'bell'
                    ?>"></i>

                </div>

                <div class="notification-content">

                    <h4>
                        <?= escape($notification['title']) ?>
                    </h4>

                    <p>
                        <?= nl2br(escape($notification['message'])) ?>
                    </p>

                    <small>

                        <?= date(
                            'd M Y, h:i A',
                            strtotime($notification['created_at'])
                        ) ?>

                    </small>

                </div>

                <?php if (!$notification['is_read']): ?>

                    <form method="POST">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= escape(csrfToken()) ?>"
                        >

                        <input
                            type="hidden"
                            name="notification_id"
                            value="<?= (int) $notification['id'] ?>"
                        >

                        <button
                            type="submit"
                            name="action"
                            value="read_one"
                            class="notification-read-button"
                            title="Mark as read"
                            aria-label="Mark as read"
                        >
                            <i data-lucide="check"></i>
                        </button>

                    </form>

                <?php endif; ?>

            </article>

        <?php endforeach; ?>

    </div>

</section>
