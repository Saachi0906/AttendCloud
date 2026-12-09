
<?php

require __DIR__ . '/../includes/auth.php';
requireRole('admin');

require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/student-management.php';
require __DIR__ . '/../includes/attendance.php';

$id = (int) ($_GET['id'] ?? 0);
$isEditing = $id > 0;

$pageTitle = $isEditing
    ? 'Edit Student'
    : 'Add Student';

$student = [
    'name' => '',
    'email' => '',
    'roll_number' => '',
    'department' => '',
    'semester' => 1,
    'phone' => '',
    'card_number' => '',
    'card_active' => 1,
    'is_active' => 1
];

$stats = null;

if ($isEditing) {

    $student = getStudentById($pdo, $id);

    if (!$student) {
        http_response_code(404);
        exit('Student not found.');
    }

    $stats = getStudentStats($pdo, $id);
}

$flash = $_SESSION['student_flash'] ?? null;
unset($_SESSION['student_flash']);

require __DIR__ . '/../includes/header.php';

?>

<section class="welcome-section">

    <div>

        <span class="section-eyebrow">
            STUDENT ADMINISTRATION
        </span>

        <h1><?= escape($pageTitle) ?></h1>

        <p>

            <?= $isEditing
                ? 'Update student account and academic information.'
                : 'Create a new student account in AttendCloud.' ?>

        </p>

    </div>

    <a href="/admin/students.php" class="secondary-button">

        <i data-lucide="arrow-left"></i>
        Back to Students

    </a>

</section>

<?php if ($flash): ?>

    <div class="feedback-banner <?= escape($flash['type']) ?>">

        <i data-lucide="info"></i>
        <?= escape($flash['message']) ?>

    </div>

<?php endif; ?>

<?php if ($isEditing): ?>

    <section class="profile-banner">

        <div class="profile-avatar">

            <?= escape(strtoupper(
                substr($student['name'], 0, 1)
            )) ?>

        </div>

        <div>

            <h1><?= escape($student['name']) ?></h1>

            <p>

                <?= escape($student['roll_number']) ?>
                &bull;
                <?= escape($student['department']) ?>

            </p>

            <span class="profile-role">

                <?= $student['is_active']
                    ? 'Active Student'
                    : 'Inactive Student' ?>

            </span>

        </div>

    </section>

    <section class="stats-grid">

        <article class="stat-card">

            <div class="stat-top">
                <span>Attendance Rate</span>
            </div>

            <h2>

                <?= $stats['percentage'] !== null
                    ? $stats['percentage'] . '%'
                    : 'N/A' ?>

            </h2>

        </article>

        <article class="stat-card">

            <div class="stat-top">
                <span>Days Attended</span>
            </div>

            <h2><?= $stats['attended'] ?></h2>

        </article>

        <article class="stat-card">

            <div class="stat-top">
                <span>Days Absent</span>
            </div>

            <h2><?= $stats['absent'] ?></h2>

        </article>

        <article class="stat-card">

            <div class="stat-top">
                <span>Late Arrivals</span>
            </div>

            <h2><?= $stats['late'] ?></h2>

        </article>

    </section>

<?php endif; ?>

<form method="POST"
      action="/api/students.php"
      class="student-edit-form">

    <input
        type="hidden"
        name="csrf_token"
        value="<?= escape(csrfToken()) ?>"
    >

    <input
        type="hidden"
        name="action"
        value="<?= $isEditing ? 'update' : 'create' ?>"
    >

    <input
        type="hidden"
        name="student_id"
        value="<?= $id ?>"
    >

    <!-- PERSONAL INFORMATION -->

    <section class="dashboard-card form-section">

        <div class="card-heading">

            <div>
                <h3>Personal Information</h3>
                <p>Student account and contact details</p>
            </div>

            <div class="stat-icon blue">
                <i data-lucide="user-round"></i>
            </div>

        </div>

        <div class="form-grid">

            <div class="form-group">

                <label for="name">Full Name *</label>

                <input
                    type="text"
                    id="name"
                    name="name"
                    maxlength="100"
                    placeholder="Enter full name"
                    value="<?= escape($student['name']) ?>"
                    required
                >

            </div>

            <div class="form-group">

                <label for="email">Email Address *</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    maxlength="150"
                    placeholder="student@example.com"
                    value="<?= escape($student['email']) ?>"
                    required
                >

            </div>

            <div class="form-group">

                <label for="phone">Phone Number</label>

                <input
                    type="tel"
                    id="phone"
                    name="phone"
                    maxlength="20"
                    placeholder="Enter phone number"
                    value="<?= escape($student['phone']) ?>"
                >

            </div>

            <div class="form-group">

                <label for="password">

                    <?= $isEditing
                        ? 'New Password (optional)'
                        : 'Password *' ?>

                </label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    minlength="8"
                    maxlength="72"
                    autocomplete="new-password"
                    placeholder="<?= $isEditing
                        ? 'Leave blank to keep existing password'
                        : 'Minimum 8 characters' ?>"
                    <?= !$isEditing ? 'required' : '' ?>
                >

                <small class="field-hint">

                    <?= $isEditing
                        ? 'Only enter a password if you want to reset it.'
                        : 'The student will use this password to sign in.' ?>

                </small>

            </div>

        </div>

    </section>

    <!-- ACADEMIC INFORMATION -->

    <section class="dashboard-card form-section">

        <div class="card-heading">

            <div>
                <h3>Academic Information</h3>
                <p>Institutional and academic details</p>
            </div>

            <div class="stat-icon green">
                <i data-lucide="graduation-cap"></i>
            </div>

        </div>

        <div class="form-grid">

            <div class="form-group">

                <label for="roll_number">Roll Number *</label>

                <input
                    type="text"
                    id="roll_number"
                    name="roll_number"
                    maxlength="30"
                    placeholder="Example: ST011"
                    value="<?= escape($student['roll_number']) ?>"
                    required
                >

            </div>

            <div class="form-group">

                <label for="department">Department *</label>

                <input
                    type="text"
                    id="department"
                    name="department"
                    list="departmentOptions"
                    maxlength="100"
                    placeholder="Select or enter department"
                    value="<?= escape($student['department']) ?>"
                    required
                >

                <datalist id="departmentOptions">

                    <option value="Computer Science">
                    <option value="Information Technology">
                    <option value="Electronics Engineering">
                    <option value="Mechanical Engineering">
                    <option value="Civil Engineering">
                    <option value="Artificial Intelligence">
                    <option value="Data Science">

                </datalist>

            </div>

            <div class="form-group">

                <label for="semester">Semester *</label>

                <select name="semester"
                        id="semester"
                        required>

                    <?php for ($i = 1; $i <= 8; $i++): ?>

                        <option
                            value="<?= $i ?>"
                            <?= (int) $student['semester'] === $i
                                ? 'selected' : '' ?>
                        >

                            Semester <?= $i ?>

                        </option>

                    <?php endfor; ?>

                </select>

            </div>

        </div>

    </section>

    <!-- RFID CARD INFORMATION -->

    <section class="dashboard-card form-section">

        <div class="card-heading">

            <div>
                <h3>RFID Card Assignment</h3>
                <p>Configure a simulated attendance card</p>
            </div>

            <div class="stat-icon orange">
                <i data-lucide="credit-card"></i>
            </div>

        </div>

        <label class="checkbox-row">

            <input
                type="checkbox"
                name="assign_rfid"
                id="assignRFID"
                value="1"
                <?= $student['card_active']
                    ? 'checked' : '' ?>
            >

            <div>

                <strong>Assign an active RFID card</strong>

                <small>
                    Enable simulated RFID attendance for this student.
                </small>

            </div>

        </label>

        <div class="form-group" id="rfidInputGroup">

            <label for="card_number">RFID Card Number</label>

            <input
                type="text"
                id="card_number"
                name="card_number"
                maxlength="50"
                placeholder="Leave blank to generate automatically"
                value="<?= escape($student['card_number']) ?>"
            >

            <small class="field-hint">

                Each RFID card must have a unique identifier.

            </small>

        </div>

    </section>

    <div class="form-actions">

        <a href="/admin/students.php"
           class="secondary-button">

            Cancel

        </a>

        <button type="submit" class="primary-button">

            <i data-lucide="save"></i>

            <?= $isEditing
                ? 'Save Changes'
                : 'Create Student' ?>

        </button>

    </div>

</form>

<script>

document.addEventListener('DOMContentLoaded', () => {

    const checkbox = document.getElementById('assignRFID');

    const group = document.getElementById('rfidInputGroup');

    function updateRFIDField() {

        group.style.display = checkbox.checked
            ? 'block'
            : 'none';

    }

    checkbox.addEventListener('change', updateRFIDField);

    updateRFIDField();

});

</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
