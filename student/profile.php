
<?php

require __DIR__ . '/../includes/auth.php';
requireRole('student');

require __DIR__ . '/../config/database.php';

$pageTitle = 'My Profile';

$userId = (int) $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT
        u.id,
        u.name,
        u.email,
        u.roll_number,
        u.department,
        u.semester,
        u.phone,
        u.created_at,
        r.card_number,
        r.is_active AS card_active
    FROM users u
    LEFT JOIN rfid_cards r ON r.user_id = u.id
    WHERE u.id = ?
    AND u.role = 'student'
    AND u.is_active = 1
");

$stmt->execute([$userId]);

$student = $stmt->fetch();

if (!$student) {
    http_response_code(404);
    exit('Student account not found.');
}

require __DIR__ . '/../includes/header.php';

?>

<section class="welcome-section">

    <div>

        <span class="section-eyebrow">
            ACCOUNT INFORMATION
        </span>

        <h1>My Profile</h1>

        <p>
            View your personal and academic information.
        </p>

    </div>

</section>

<section class="profile-banner">

    <div class="profile-avatar">
        <?= escape(strtoupper(substr($student['name'], 0, 1))) ?>
    </div>

    <div>

        <h1><?= escape($student['name']) ?></h1>

        <p>
            <?= escape($student['department']) ?>
            &bull;
            Semester <?= escape((string) $student['semester']) ?>
        </p>

        <span class="profile-role">
            Student
        </span>

    </div>

</section>

<section class="student-info-grid">

    <article class="dashboard-card">

        <div class="card-heading">

            <div>
                <h3>Personal Information</h3>
                <p>Your registered account details</p>
            </div>

            <i data-lucide="user-round"></i>

        </div>

        <div class="profile-details">

            <div>
                <span>Full Name</span>
                <strong><?= escape($student['name']) ?></strong>
            </div>

            <div>
                <span>Email Address</span>
                <strong><?= escape($student['email']) ?></strong>
            </div>

            <div>
                <span>Phone Number</span>
                <strong><?= escape($student['phone'] ?? 'Not provided') ?></strong>
            </div>

            <div>
                <span>Member Since</span>
                <strong>
                    <?= date(
                        'd M Y',
                        strtotime($student['created_at'])
                    ) ?>
                </strong>
            </div>

        </div>

    </article>

    <article class="dashboard-card">

        <div class="card-heading">

            <div>
                <h3>Academic Information</h3>
                <p>Your institutional details</p>
            </div>

            <i data-lucide="graduation-cap"></i>

        </div>

        <div class="profile-details">

            <div>
                <span>Roll Number</span>
                <strong><?= escape($student['roll_number']) ?></strong>
            </div>

            <div>
                <span>Department</span>
                <strong><?= escape($student['department']) ?></strong>
            </div>

            <div>
                <span>Semester</span>
                <strong><?= escape((string) $student['semester']) ?></strong>
            </div>

            <div>
                <span>Account Status</span>
                <strong style="color: #27866b;">Active</strong>
            </div>

        </div>

    </article>

</section>

<section class="dashboard-card">

    <div class="card-heading">

        <div>
            <h3>RFID Card Information</h3>
            <p>Your assigned simulated attendance card</p>
        </div>

    </div>

    <div class="virtual-rfid-card">

        <div class="rfid-card-top">

            <strong>AttendCloud</strong>

            <i data-lucide="contactless"></i>

        </div>

        <div>

            <span>RFID CARD NUMBER</span>

            <h2>
                <?= escape($student['card_number'] ?? 'Not assigned') ?>
            </h2>

        </div>

        <div class="rfid-card-bottom">

            <span><?= escape($student['name']) ?></span>

            <span>
                <?= $student['card_active']
                    ? 'ACTIVE' : 'INACTIVE' ?>
            </span>

        </div>

    </div>

</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
