<?php
/**
 * Login Page (Shared for Admin & Student Accounts)
 */
require_once __DIR__ . '/includes/auth.php';

// Redirect already logged-in users to their respective dashboards
if (isLoggedIn()) {
    redirect(isAdmin() ? 'admin/dashboard.php' : 'student/dashboard.php');
}

$errors = [];
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $errors[] = 'Invalid form submission. Please try again.';
    } else {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($email === '' || $password === '') {
            $errors[] = 'Please enter both your email address and password.';
        } else {
            $pdo  = getDB();
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                loginUser($user);
                setFlash('success', 'Welcome back, ' . $user['full_name'] . '!');
                redirect($user['role'] === 'admin' ? 'admin/dashboard.php' : 'student/dashboard.php');
            } else {
                $errors[] = 'Invalid email address or password.';
            }
        }
    }
}

$pageTitle = 'Login';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                <div class="card-header bg-primary text-white text-center py-4 border-0">
                    <i class="bi bi-book-half fs-1 d-block mb-2"></i>
                    <h4 class="mb-0 fw-bold">Sign In to LibriShelf</h4>
                    <p class="small text-white-50 mb-0">Admin &amp; Student Portal</p>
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
                            <label for="email" class="form-label fw-semibold">Email Address</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                <input type="email" id="email" name="email" class="form-control" value="<?= e($email) ?>" placeholder="you@library.edu" required autofocus>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="password" class="form-label fw-semibold">Password</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                <input type="password" id="password" name="password" class="form-control" placeholder="Enter your password" required>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                            <i class="bi bi-box-arrow-in-right me-1"></i>Login
                        </button>
                    </form>

                    <hr class="my-4">

                    <p class="text-center text-muted small mb-3">
                        New student?
                        <a href="<?= e(baseUrl('register.php')) ?>" class="fw-semibold text-decoration-none">Create a student account</a>
                    </p>

                    <!-- Demo Credentials Helper -->
                    <div class="bg-light border rounded-3 p-3 small">
                        <div class="fw-semibold text-dark mb-1"><i class="bi bi-info-circle text-primary me-1"></i>Demo Accounts</div>
                        <div class="text-muted"><strong>Admin:</strong> <code>admin@library.edu</code> / <code>admin123</code></div>
                        <div class="text-muted"><strong>Student:</strong> <code>student@library.edu</code> / <code>student123</code></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
