
<?php

$role = $_SESSION['role'] ?? '';
$currentPage = basename($_SERVER['PHP_SELF']);

$adminLinks = [
    ['dashboard.php', 'layout-dashboard', 'Overview'],
    ['students.php', 'users', 'Students'],
    ['attendance.php', 'calendar-check', 'Attendance'],
    ['rfid.php', 'scan-line', 'RFID Scanner'],
    ['reports.php', 'chart-no-axes-combined', 'Reports'],
    ['notifications.php', 'bell', 'Notifications'],
    ['settings.php', 'settings', 'Settings']
];

$studentLinks = [
    ['dashboard.php', 'layout-dashboard', 'Overview'],
    ['attendance.php', 'calendar-check', 'My Attendance'],
    ['notifications.php', 'bell', 'Notifications'],
    ['profile.php', 'user-round', 'My Profile']
];

$links = $role === 'admin'
    ? $adminLinks
    : $studentLinks;

?>

<aside class="sidebar" id="sidebar">

    <a href="/<?= escape($role) ?>/dashboard.php"
       class="sidebar-brand">

        <span class="sidebar-logo">
            <i data-lucide="check-check"></i>
        </span>

        AttendCloud

    </a>

    <div class="workspace-label">
        <?= strtoupper(escape($role)) ?> WORKSPACE
    </div>

    <nav class="sidebar-nav">

        <?php foreach ($links as $link): ?>

            <a
                href="/<?= escape($role) ?>/<?= escape($link[0]) ?>"
                class="nav-link <?= $currentPage === $link[0] ? 'active' : '' ?>"
            >
                <i data-lucide="<?= escape($link[1]) ?>"></i>

                <span><?= escape($link[2]) ?></span>
            </a>

        <?php endforeach; ?>

    </nav>

    <div class="sidebar-bottom">

        <div class="sidebar-user">

            <div class="user-avatar">
                <?= escape(strtoupper(substr($_SESSION['name'], 0, 1))) ?>
            </div>

            <div class="sidebar-user-info">

                <strong>
                    <?= escape($_SESSION['name']) ?>
                </strong>

                <span><?= ucfirst(escape($role)) ?></span>

            </div>

        </div>

        <form method="POST" action="/logout.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= escape(csrfToken()) ?>"
            >

            <button type="submit" class="logout-button">
                <i data-lucide="log-out"></i>
                Sign out
            </button>

        </form>

    </div>

</aside>

<div class="sidebar-overlay" id="sidebarOverlay"></div>
