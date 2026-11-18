<?php
/**
 * Student Change Password Page
 * Verifies current password via password_verify() and saves new bcrypt hash.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

$student = requireStudentLogin($pdo);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Security verification failed. Please reload and try again.';
    } else {
        $currentPassword = (string)($_POST['current_password'] ?? '');
        $newPassword = (string)($_POST['new_password'] ?? '');
        $confirmPassword = (string)($_POST['confirm_password'] ?? '');

        if (!password_verify($currentPassword, $student['password_hash'])) {
            $errors[] = 'Your current password is incorrect.';
        }
        if (strlen($newPassword) < 8) {
            $errors[] = 'New password must be at least 8 characters long.';
        }
        if ($newPassword !== $confirmPassword) {
            $errors[] = 'New password and confirmation do not match.';
        }
        if ($currentPassword === $newPassword && strlen($newPassword) >= 8) {
            $errors[] = 'Your new password must differ from your current password.';
        }

        if (empty($errors)) {
            $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $pdo->prepare('UPDATE students SET password_hash = :hash WHERE id = :id')
                ->execute([
                    ':hash' => $newHash,
                    ':id'   => (int)$student['id'],
                ]);

            setFlash('success', 'Your account password has been updated successfully.');
            redirect('student/dashboard.php');
        }
    }
}

$pageTitle = 'Change Password';
$solidNav = true;
require dirname(__DIR__) . '/includes/header.php';
?>

<section class="dashboard-banner">
    <div class="container-xl">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <div class="small text-gold fw-semibold mb-1">Account Security</div>
                <h1 class="h2 fw-bold text-white mb-0">Change Password</h1>
            </div>
            <a href="<?= e(url('student/dashboard.php')) ?>" class="btn btn-acro-glass btn-sm-nav">
                <i class="bi bi-arrow-left me-1"></i>Back to Dashboard
            </a>
        </div>
    </div>
</section>

<main class="py-5">
    <div class="container-xl">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-5">
                <div class="dash-panel p-4 p-md-5">
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger small mb-4" role="alert">
                            <?php foreach ($errors as $error): ?>
                                <div><?= e($error) ?></div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="<?= e(url('student/change-password.php')) ?>" data-validate-password-match>
                        <?= csrfField() ?>

                        <div class="mb-3">
                            <label for="current_password" class="form-label">Current Password</label>
                            <div class="password-wrapper">
                                <input type="password" class="form-control" id="current_password" name="current_password" required>
                                <button type="button" class="password-toggle-btn" data-toggle-password="current_password" aria-label="Show current password">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="new_password" class="form-label">New Password</label>
                            <div class="password-wrapper">
                                <input type="password" class="form-control" id="new_password" name="new_password" minlength="8" required>
                                <button type="button" class="password-toggle-btn" data-toggle-password="new_password" aria-label="Show new password">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            <div class="invalid-feedback">Password must be at least 8 characters.</div>
                        </div>

                        <div class="mb-4">
                            <label for="confirm_password" class="form-label">Confirm New Password</label>
                            <div class="password-wrapper">
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" minlength="8" required>
                                <button type="button" class="password-toggle-btn" data-toggle-password="confirm_password" aria-label="Show confirm password">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            <div class="invalid-feedback">Passwords do not match.</div>
                        </div>

                        <button type="submit" class="btn btn-acro-navy w-100">
                            <i class="bi bi-shield-lock me-2"></i>Update Password
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
