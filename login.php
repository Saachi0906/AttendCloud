
<?php

require __DIR__ . '/includes/auth.php';
require __DIR__ . '/config/database.php';

if (isLoggedIn()) {
    redirectToDashboard();
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $token = $_POST['csrf_token'] ?? '';

    if (!verifyCsrfToken($token)) {
        $error = 'Invalid request. Please try again.';

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)
        || $password === '') {

        $error = 'Please enter a valid email and password.';

    } else {

        $stmt = $pdo->prepare("
            SELECT id, name, email, password_hash, role
            FROM users
            WHERE email = ? AND is_active = 1
            LIMIT 1
        ");

        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify(
            $password,
            $user['password_hash']
        )) {

            session_regenerate_id(true);

            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];

            unset($_SESSION['csrf_token']);

            redirectToDashboard();

        } else {
            $error = 'Incorrect email or password.';
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Sign In | AttendCloud</title>

    <link rel="stylesheet" href="/assets/css/style.css">
</head>

<body class="login-page">

    <main class="login-layout">

        <section class="login-brand">

            <div class="brand-logo">
                <span class="brand-icon">&#10003;</span>
                AttendCloud
            </div>

            <div class="brand-content">

                <span class="eyebrow">
                    SMART ATTENDANCE MANAGEMENT
                </span>

                <h1>
                    Attendance,<br>
                    made simple.
                </h1>

                <p>
                    A smarter way to manage, track
                    and understand attendance.
                    Everything you need in one place.
                </p>

                <div class="preview-card">

                    <div class="preview-label">
                        Attendance overview
                    </div>

                    <div class="preview-content">

                        <div>
                            <h2>92.5%</h2>
                            <span>Illustrative overview</span>
                        </div>

                        <div class="mini-chart">
                            <span style="height: 35%"></span>
                            <span style="height: 60%"></span>
                            <span style="height: 45%"></span>
                            <span style="height: 80%"></span>
                            <span style="height: 65%"></span>
                            <span style="height: 95%"></span>
                            <span style="height: 85%"></span>
                        </div>

                    </div>
                </div>
            </div>

            <footer class="brand-footer">
                AttendCloud &copy; <?= date('Y') ?>
            </footer>

        </section>

        <section class="login-form-section">

            <div class="login-form-wrapper">

                <span class="form-eyebrow">
                    YOUR ATTENDANCE WORKSPACE
                </span>

                <h2>Welcome back</h2>

                <p class="form-subtitle">
                    Sign in to your AttendCloud account.
                </p>

                <?php if ($error !== ''): ?>

                    <div class="error-message">
                        <?= escape($error) ?>
                    </div>

                <?php endif; ?>

                <form method="POST" action="/login.php">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= escape(csrfToken()) ?>"
                    >

                    <div class="form-group">

                        <label for="email">
                            Email address
                        </label>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            placeholder="Enter your email"
                            value="<?= escape($email) ?>"
                            autocomplete="username"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label for="password">
                            Password
                        </label>

                        <div class="password-wrapper">

                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="Enter your password"
                                autocomplete="current-password"
                                required
                            >

                            <button
                                type="button"
                                class="password-toggle"
                                id="togglePassword"
                            >
                                Show
                            </button>

                        </div>
                    </div>

                    <button type="submit" class="login-button">
                        Sign in
                    </button>

                </form>

                <div class="demo-section">

                    <p>Explore our demo accounts</p>

                    <div class="demo-buttons">

                        <button
                            type="button"
                            class="demo-button"
                            data-email="admin@attendcloud.local"
                            data-password="Admin@123"
                        >
                            Admin demo
                        </button>

                        <button
                            type="button"
                            class="demo-button"
                            data-email="ananya@attendcloud.local"
                            data-password="Student@123"
                        >
                            Student demo
                        </button>

                    </div>

                </div>

                <p class="login-footer">
                    Secure access for students and administrators.
                </p>

            </div>

        </section>

    </main>

    <script src="/assets/js/main.js"></script>

</body>
</html>
