
<?php

require __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    redirectToDashboard();
}

header('Location: /login.php');
exit;

