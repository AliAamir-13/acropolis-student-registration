<?php
/**
 * Student Forgot Password & Reset Workflow
 * Uses MySQL password_resets table with hashed one-time tokens + identity verification.
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';

$step = 'verify'; // verify | reset
$errors = [];
$verifiedResetToken = '';
$verifiedStudentEmail = '';

// Step A: If arriving via reset token query parameter
$queryToken = cleanInput($_GET['token'] ?? '');
$queryEmail = strtolower(cleanInput($_GET['email'] ?? ''));

if ($queryToken !== '' && $queryEmail !== '') {
    $step = 'reset';
    $verifiedResetToken = $queryToken;
    $verifiedStudentEmail = $queryEmail;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid security token. Please refresh and try again.';
    } else {
        $action = cleanInput($_POST['action'] ?? 'verify_identity');

        if ($action === 'verify_identity') {
            $email = strtolower(cleanInput($_POST['email'] ?? ''));
            $enrollmentNo = strtoupper(cleanInput($_POST['enrollment_no'] ?? ''));
            $dob = cleanInput($_POST['dob'] ?? '');

            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $enrollmentNo === '' || $dob === '') {
                $errors[] = 'Please provide your registered email, enrollment number, and date of birth.';
            } else {
                $stmt = $pdo->prepare(
                    'SELECT id, full_name, email FROM students
                     WHERE email = :email AND enrollment_no = :enrollment_no AND dob = :dob
                     LIMIT 1'
                );
                $stmt->execute([
                    ':email'         => $email,
                    ':enrollment_no' => $enrollmentNo,
                    ':dob'           => $dob,
                ]);
                $student = $stmt->fetch();

                if (!$student) {
                    $errors[] = 'No matching student record was found with those details.';
                } else {
                    // Generate secure one-time token valid for 30 minutes
                    $rawToken = bin2hex(random_bytes(24));
                    $tokenHash = hash('sha256', $rawToken);
                    $expiresAt = (new DateTime('+30 minutes'))->format('Y-m-d H:i:s');

                    $pdo->prepare('DELETE FROM password_resets WHERE student_id = :student_id')
                        ->execute([':student_id' => (int)$student['id']]);

                    $pdo->prepare(
                        'INSERT INTO password_resets (student_id, token_hash, expires_at)
                         VALUES (:student_id, :token_hash, :expires_at)'
                    )->execute([
                        ':student_id' => (int)$student['id'],
                        ':token_hash' => $tokenHash,
                        ':expires_at' => $expiresAt,
                    ]);

                    $step = 'reset';
                    $verifiedResetToken = $rawToken;
                    $verifiedStudentEmail = $student['email'];
                }
            }
        } elseif ($action === 'reset_password') {
            $step = 'reset';
            $verifiedStudentEmail = strtolower(cleanInput($_POST['email'] ?? ''));
            $verifiedResetToken = cleanInput($_POST['token'] ?? '');
            $newPassword = (string)($_POST['new_password'] ?? '');
            $confirmPassword = (string)($_POST['confirm_password'] ?? '');

            if (strlen($newPassword) < 8) {
                $errors[] = 'New password must be at least 8 characters long.';
            }
            if ($newPassword !== $confirmPassword) {
                $errors[] = 'New password and confirmation do not match.';
            }

            if (empty($errors)) {
                $tokenHash = hash('sha256', $verifiedResetToken);
                $stmt = $pdo->prepare(
                    'SELECT pr.id AS reset_id, pr.student_id
                     FROM password_resets pr
                     INNER JOIN students s ON s.id = pr.student_id
                     WHERE s.email = :email
                       AND pr.token_hash = :token_hash
                       AND pr.used_at IS NULL
                       AND pr.expires_at >= NOW()
                     LIMIT 1'
                );
                $stmt->execute([
                    ':email'      => $verifiedStudentEmail,
                    ':token_hash' => $tokenHash,
                ]);
                $resetRecord = $stmt->fetch();

                if (!$resetRecord) {
                    $errors[] = 'This reset session has expired or is invalid. Please verify your details again.';
                    $step = 'verify';
                } else {
                    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);

                    $pdo->beginTransaction();
                    try {
                        $pdo->prepare('UPDATE students SET password_hash = :hash, remember_token_hash = NULL WHERE id = :id')
                            ->execute([
                                ':hash' => $newHash,
                                ':id'   => (int)$resetRecord['student_id'],
                            ]);

                        $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = :reset_id')
                            ->execute([':reset_id' => (int)$resetRecord['reset_id']]);

                        $pdo->commit();
                    } catch (Throwable $e) {
                        $pdo->rollBack();
                        throw $e;
                    }

                    setFlash('success', 'Your password has been reset successfully. You can now sign in.');
                    redirect('auth/student-login.php');
                }
            }
        }
    }
}

$pageTitle = 'Forgot Password';
$solidNav = true;
require __DIR__ . '/includes/header.php';
?>

<section class="campus-auth-bg py-5">
    <div class="container-xl">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-5">
                <div class="glass-auth-card p-4 p-md-5 bg-white">
                    <div class="mb-4">
                        <div class="small fw-semibold text-crimson mb-1">Student Account Recovery</div>
                        <h1 class="h3 fw-bold text-navy mb-2">Reset Your Password</h1>
                        <p class="small text-secondary mb-0">
                            <?= $step === 'verify'
                                ? 'Verify your registered email, enrollment number, and date of birth to set a new password.'
                                : 'Identity verified for ' . e($verifiedStudentEmail) . '. Choose your new portal password below.' ?>
                        </p>
                    </div>

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger small" role="alert">
                            <?php foreach ($errors as $error): ?>
                                <div><?= e($error) ?></div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($step === 'verify'): ?>
                        <form method="POST" action="<?= e(url('forgot-password.php')) ?>">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="verify_identity">

                            <div class="mb-3">
                                <label for="email" class="form-label">Registered Email Address</label>
                                <input type="email" class="form-control" id="email" name="email" required placeholder="student@example.com">
                            </div>

                            <div class="mb-3">
                                <label for="enrollment_no" class="form-label">Enrollment / Application Number</label>
                                <input type="text" class="form-control font-mono-tabular" id="enrollment_no" name="enrollment_no" required placeholder="e.g., 0827CS241001">
                            </div>

                            <div class="mb-4">
                                <label for="dob" class="form-label">Date of Birth</label>
                                <input type="date" class="form-control" id="dob" name="dob" required>
                            </div>

                            <button type="submit" class="btn btn-acro-navy w-100 mb-3">
                                Verify Identity &amp; Continue
                            </button>
                        </form>
                    <?php else: ?>
                        <form method="POST" action="<?= e(url('forgot-password.php')) ?>" data-validate-password-match>
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="reset_password">
                            <input type="hidden" name="email" value="<?= e($verifiedStudentEmail) ?>">
                            <input type="hidden" name="token" value="<?= e($verifiedResetToken) ?>">

                            <div class="mb-3">
                                <label for="new_password" class="form-label">New Password</label>
                                <div class="password-wrapper">
                                    <input type="password" class="form-control" id="new_password" name="new_password" minlength="8" required placeholder="Minimum 8 characters">
                                    <button type="button" class="password-toggle-btn" data-toggle-password="new_password" aria-label="Show password">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                                <div class="invalid-feedback">Password must be at least 8 characters.</div>
                            </div>

                            <div class="mb-4">
                                <label for="confirm_password" class="form-label">Confirm New Password</label>
                                <div class="password-wrapper">
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" minlength="8" required placeholder="Re-enter new password">
                                    <button type="button" class="password-toggle-btn" data-toggle-password="confirm_password" aria-label="Show confirm password">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                                <div class="invalid-feedback">Passwords must match.</div>
                            </div>

                            <button type="submit" class="btn btn-acro-navy w-100 mb-3">
                                Update Password
                            </button>
                        </form>
                    <?php endif; ?>

                    <div class="text-center small pt-2 border-top">
                        <a href="<?= e(url('auth/student-login.php')) ?>" class="text-navy fw-semibold text-decoration-none">
                            <i class="bi bi-arrow-left me-1"></i>Back to Student Login
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
