<?php
/**
 * Administrator Login Page
 * Separate authentication flow against the MySQL `admins` table.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

if (!empty($_SESSION['admin_id'])) {
    redirect('admin/dashboard.php');
}

$errors = [];
$identifier = '';
$flash = getFlash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = cleanInput($_POST['identifier'] ?? '');
    $password = (string)($_POST['password'] ?? '');

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Security verification failed. Please reload and try again.';
    } elseif ($identifier === '' || $password === '') {
        $errors[] = 'Please enter both your administrator username/email and password.';
    } else {
        $stmt = $pdo->prepare(
            'SELECT id, full_name, username, email, password_hash, role
             FROM admins
             WHERE username = :username OR email = :email
             LIMIT 1'
        );
        $stmt->execute([
            ':username' => $identifier,
            ':email'    => strtolower($identifier),
        ]);
        $admin = $stmt->fetch();

        if (!$admin || !password_verify($password, $admin['password_hash'])) {
            $errors[] = 'Invalid administrator credentials.';
        } else {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int)$admin['id'];
            $_SESSION['admin_name'] = $admin['full_name'];
            $_SESSION['admin_username'] = $admin['username'];
            $_SESSION['admin_role'] = $admin['role'];

            $pdo->prepare('UPDATE admins SET last_login_at = NOW() WHERE id = :id')
                ->execute([':id' => (int)$admin['id']]);

            redirect('admin/dashboard.php');
        }
    }
}

$pageTitle = 'Admin Login';
$solidNav = true;
require dirname(__DIR__) . '/includes/header.php';
?>

<section class="campus-auth-bg py-5">
    <div class="container-xl">
        <div class="row justify-content-center">
            <div class="col-lg-9 col-xl-8">
                <div class="glass-auth-card">
                    <div class="row g-0">
                        <div class="col-md-5 glass-auth-side admin-auth-side">
                            <div>
                                <div class="small text-gold fw-semibold mb-2"><?= e(INSTITUTE_NAME) ?></div>
                                <h1 class="h3 fw-bold text-white mb-3">Administrator Console</h1>
                                <p class="small text-white-50 mb-4">
                                    Authorized admissions and academic coordinators can review registered student profiles, verify documents, and manage portal records.
                                </p>
                            </div>

                            <div class="pt-4 border-top border-light border-opacity-10">
                                <div class="small text-white-50 mb-2">Looking for your student profile?</div>
                                <a href="<?= e(url('auth/student-login.php')) ?>" class="btn btn-acro-glass btn-sm w-100">
                                    Switch to Student Login
                                </a>
                            </div>
                        </div>

                        <div class="col-md-7 p-4 p-md-5 bg-white">
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <i class="bi bi-shield-lock text-crimson fs-5"></i>
                                <h2 class="h4 fw-bold text-navy mb-0">Admin Sign In</h2>
                            </div>
                            <p class="small text-secondary mb-4">Sign in with your administrator credentials.</p>

                            <?php if ($flash): ?>
                                <div class="alert alert-<?= e($flash['type']) ?> small" role="alert">
                                    <?= e($flash['message']) ?>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($errors)): ?>
                                <div class="alert alert-danger small" role="alert">
                                    <?php foreach ($errors as $error): ?>
                                        <div><i class="bi bi-exclamation-circle me-1"></i><?= e($error) ?></div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <form method="POST" action="<?= e(url('auth/admin-login.php')) ?>">
                                <?= csrfField() ?>

                                <div class="mb-3">
                                    <label for="admin_identifier" class="form-label">Admin Username or Email</label>
                                    <input type="text" class="form-control" id="admin_identifier" name="identifier" value="<?= e($identifier) ?>" placeholder="e.g., admin" required autofocus>
                                </div>

                                <div class="mb-4">
                                    <label for="adminPassword" class="form-label">Password</label>
                                    <div class="password-wrapper">
                                        <input type="password" class="form-control" id="adminPassword" name="password" placeholder="Enter administrator password" required>
                                        <button type="button" class="password-toggle-btn" data-toggle-password="adminPassword" aria-label="Show password">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-acro-crimson w-100 mb-3">
                                    <i class="bi bi-shield-check me-2"></i>Access Admin Dashboard
                                </button>
                            </form>

                            <div class="text-center small text-secondary pt-3 border-top">
                                <a href="<?= e(url('index.php')) ?>" class="text-navy text-decoration-none">
                                    <i class="bi bi-arrow-left me-1"></i>Return to Portal Home
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
