
<?php

require_once __DIR__ . '/notifications.php';

$headerUnreadCount = isset($pdo, $_SESSION['user_id'])
    ? getUnreadCount(
        $pdo,
        (int) $_SESSION['user_id']
    )
    : 0;

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        <?= escape($pageTitle ?? 'Dashboard') ?> | AttendCloud
    </title>

    <link rel="stylesheet" href="/assets/css/style.css">

    <link rel="stylesheet" href="/assets/css/dashboard.css">

    <script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"></script>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>

</head>

<body class="dashboard-body">

<div class="dashboard-layout">

    <?php require __DIR__ . '/sidebar.php'; ?>

    <div class="main-wrapper">

        <header class="topbar">

            <div class="topbar-left">

                <button
                    type="button"
                    class="menu-toggle"
                    id="menuToggle"
                    aria-label="Toggle navigation"
                >
                    <i data-lucide="menu"></i>
                </button>

                <h2>
                    <?= escape($pageTitle ?? 'Dashboard') ?>
                </h2>

            </div>

            <div class="topbar-right">

                <div class="header-date">

                    <i data-lucide="calendar-days"></i>

                    <span>
                        <?= date('D, d M Y') ?>
                    </span>

                </div>

                <a
                    href="/<?= escape($_SESSION['role']) ?>/notifications.php"
                    class="header-icon notification-bell"
                    aria-label="Notifications"
                >

                    <i data-lucide="bell"></i>

                    <?php if ($headerUnreadCount > 0): ?>

                        <span class="notification-counter">

                            <?= $headerUnreadCount > 99
                                ? '99+'
                                : $headerUnreadCount ?>

                        </span>

                    <?php endif; ?>

                </a>

                <div class="header-avatar">

                    <?= escape(strtoupper(
                        substr($_SESSION['name'] ?? 'U', 0, 1)
                    )) ?>

                </div>

            </div>

        </header>

        <main class="dashboard-content">
