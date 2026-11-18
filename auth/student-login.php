<?php
/**
 * Student Login Page
 * Supports email or username sign-in, show/hide password, remember-me cookie, and CSRF protection.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

attemptStudentRememberMe($pdo);

if (!empty($_SESSION['student_id'])) {
    redirect('student/dashboard.php');
}

$errors = [];
$identifier = '';
$rememberChecked = false;
$flash = getFlash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = cleanInput($_POST['identifier'] ?? '');
    $password = (string)($_POST['password'] ?? '');
    $rememberChecked = !empty($_POST['remember_me']);

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Security verification failed. Please reload and try again.';
    } elseif ($identifier === '' || $password === '') {
        $errors[] = 'Please enter both your email/username and password.';
    } else {
        $stmt = $pdo->prepare(
            'SELECT id, full_name, username, email, password_hash
             FROM students
             WHERE email = :email OR username = :username
             LIMIT 1'
        );
        $stmt->execute([
            ':email'    => strtolower($identifier),
            ':username' => $identifier,
        ]);
        $student = $stmt->fetch();

        if (!$student || !password_verify($password, $student['password_hash'])) {
            $errors[] = 'Invalid email/username or password.';
        } else {
            session_regenerate_id(true);
            $_SESSION['student_id'] = (int)$student['id'];
            $_SESSION['student_name'] = $student['full_name'];
            $_SESSION['student_username'] = $student['username'];

            if ($rememberChecked) {
                $rawToken = bin2hex(random_bytes(32));
                $tokenHash = hash('sha256', $rawToken);

                $pdo->prepare('UPDATE students SET remember_token_hash = :token_hash WHERE id = :id')
                    ->execute([
                        ':token_hash' => $tokenHash,
                        ':id'         => (int)$student['id'],
                    ]);

                $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                    || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);

                setcookie(
                    REMEMBER_COOKIE_NAME,
                    $student['id'] . ':' . $rawToken,
                    [
                        'expires'  => time() + (REMEMBER_COOKIE_DAYS * 86400),
                        'path'     => BASE_URL !== '' ? BASE_URL : '/',
                        'secure'   => $isHttps,
                        'httponly' => true,
                        'samesite' => 'Lax',
                    ]
                );
            } else {
                clearRememberCookie();
            }

            redirect('student/dashboard.php');
        }
    }
}

$pageTitle = 'Student Login';
$solidNav = true;
require dirname(__DIR__) . '/includes/header.php';
?>

<section class="campus-auth-bg py-5">
    <div class="container-xl">
        <div class="row justify-content-center">
            <div class="col-lg-9 col-xl-8">
                <div class="glass-auth-card">
                    <div class="row g-0">
                        <div class="col-md-5 glass-auth-side">
                            <div>
                                <div class="small text-gold fw-semibold mb-2"><?= e(INSTITUTE_NAME) ?></div>
                                <h1 class="h3 fw-bold text-white mb-3">Student Portal Sign In</h1>
                                <p class="small text-white-50 mb-4">
                                    Access your Acropolis student registration record, view verification updates, and keep your contact details current.
                                </p>
                            </div>

                            <div class="pt-4 border-top border-light border-opacity-10">
                                <div class="small text-white-50 mb-2">New to the portal?</div>
                                <a href="<?= e(url('register.php')) ?>" class="btn btn-acro-gold btn-sm w-100">
                                    Create Student Registration
                                </a>
                            </div>
                        </div>

                        <div class="col-md-7 p-4 p-md-5 bg-white">
                            <h2 class="h4 fw-bold text-navy mb-1">Welcome Back</h2>
                            <p class="small text-secondary mb-4">Sign in using your registered email address or username.</p>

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

                            <form method="POST" action="<?= e(url('auth/student-login.php')) ?>">
                                <?= csrfField() ?>

                                <div class="mb-3">
                                    <label for="identifier" class="form-label">Email or Username</label>
                                    <input type="text" class="form-control" id="identifier" name="identifier" value="<?= e($identifier) ?>" placeholder="Enter email or username" required autofocus>
                                </div>

                                <div class="mb-3">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <label for="loginPassword" class="form-label mb-0">Password</label>
                                        <a href="<?= e(url('forgot-password.php')) ?>" class="small text-crimson text-decoration-none fw-semibold">Forgot password?</a>
                                    </div>
                                    <div class="password-wrapper">
                                        <input type="password" class="form-control" id="loginPassword" name="password" placeholder="Enter your password" required>
                                        <button type="button" class="password-toggle-btn" data-toggle-password="loginPassword" aria-label="Show password">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="form-check mb-4">
                                    <input class="form-check-input" type="checkbox" id="remember_me" name="remember_me" value="1" <?= $rememberChecked ? 'checked' : '' ?>>
                                    <label class="form-check-label small text-secondary" for="remember_me">
                                        Remember me on this device for <?= REMEMBER_COOKIE_DAYS ?> days
                                    </label>
                                </div>

                                <button type="submit" class="btn btn-acro-navy w-100 mb-3">
                                    <i class="bi bi-box-arrow-in-right me-2"></i>Sign In to Student Dashboard
                                </button>
                            </form>

                            <div class="text-center small text-secondary pt-3 border-top">
                                Portal administrator? <a href="<?= e(url('auth/admin-login.php')) ?>" class="text-navy fw-semibold text-decoration-none">Go to Admin Login</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
