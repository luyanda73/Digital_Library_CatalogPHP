<?php
/**
 * Student Registration Page
 */
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    redirect(isAdmin() ? 'admin/dashboard.php' : 'student/dashboard.php');
}

$errors    = [];
$fullName  = '';
$studentId = '';
$email     = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $errors[] = 'Invalid form submission. Please try again.';
    } else {
        $fullName        = trim($_POST['full_name'] ?? '');
        $studentId       = trim($_POST['student_id'] ?? '');
        $email           = trim($_POST['email'] ?? '');
        $password        = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if ($fullName === '' || mb_strlen($fullName) < 2) {
            $errors[] = 'Please enter your full name (at least 2 characters).';
        }
        if ($studentId === '') {
            $errors[] = 'Please enter your Student ID (e.g., STU-2026-001).';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        if (strlen($password) < 6) {
            $errors[] = 'Password must be at least 6 characters long.';
        }
        if ($password !== $confirmPassword) {
            $errors[] = 'Passwords do not match.';
        }

        if (empty($errors)) {
            $pdo = getDB();

            // Check duplicate email or student ID
            $check = $pdo->prepare("SELECT id, email, student_id FROM users WHERE email = ? OR student_id = ? LIMIT 1");
            $check->execute([$email, $studentId]);
            $existing = $check->fetch();

            if ($existing) {
                if (strcasecmp($existing['email'], $email) === 0) {
                    $errors[] = 'An account with this email address already exists.';
                }
                if ($existing['student_id'] !== null && strcasecmp($existing['student_id'], $studentId) === 0) {
                    $errors[] = 'This Student ID is already registered.';
                }
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $pdo->prepare("
                    INSERT INTO users (full_name, email, student_id, password_hash, role)
                    VALUES (?, ?, ?, ?, 'student')
                ");
                $stmt->execute([$fullName, $email, $studentId, $hash]);

                $newUser = [
                    'id'         => (int) $pdo->lastInsertId(),
                    'full_name'  => $fullName,
                    'email'      => $email,
                    'role'       => 'student',
                    'student_id' => $studentId,
                ];

                loginUser($newUser);
                setFlash('success', 'Registration successful! Welcome to LibriShelf, ' . $fullName . '.');
                redirect('student/dashboard.php');
            }
        }
    }
}

$pageTitle = 'Student Registration';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                <div class="card-header bg-primary text-white text-center py-4 border-0">
                    <i class="bi bi-person-plus fs-1 d-block mb-2"></i>
                    <h4 class="mb-0 fw-bold">Student Registration</h4>
                    <p class="small text-white-50 mb-0">Create your library account to reserve books</p>
                </div>

                <div class="card-body p-4">
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <ul class="mb-0 ps-3">
                                <?php foreach ($errors as $err): ?>
                                    <li><?= e($err) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="" novalidate>
                        <?= csrfField() ?>

                        <div class="mb-3">
                            <label for="full_name" class="form-label fw-semibold">Full Name</label>
                            <input type="text" id="full_name" name="full_name" class="form-control" value="<?= e($fullName) ?>" placeholder="e.g., Jane Doe" required>
                        </div>

                        <div class="mb-3">
                            <label for="student_id" class="form-label fw-semibold">Student ID</label>
                            <input type="text" id="student_id" name="student_id" class="form-control" value="<?= e($studentId) ?>" placeholder="e.g., STU-2026-010" required>
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label fw-semibold">Email Address</label>
                            <input type="email" id="email" name="email" class="form-control" value="<?= e($email) ?>" placeholder="jane.doe@library.edu" required>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label fw-semibold">Password</label>
                            <input type="password" id="password" name="password" class="form-control" placeholder="Minimum 6 characters" required>
                        </div>

                        <div class="mb-4">
                            <label for="confirm_password" class="form-label fw-semibold">Confirm Password</label>
                            <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="Re-enter your password" required>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                            <i class="bi bi-check-circle me-1"></i>Register Account
                        </button>
                    </form>

                    <hr class="my-4">
                    <p class="text-center text-muted small mb-0">
                        Already have an account?
                        <a href="<?= e(baseUrl('login.php')) ?>" class="fw-semibold text-decoration-none">Sign in here</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
