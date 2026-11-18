<?php
/**
 * Admin View Student Details & Quick Status Update
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

requireAdminLogin($pdo);

$studentId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$studentId || $studentId <= 0) {
    setFlash('danger', 'Invalid student record ID.');
    redirect('admin/dashboard.php');
}

$allowedStatuses = getRegistrationStatuses();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('danger', 'Security verification failed.');
        redirect('admin/view-student.php?id=' . $studentId);
    }

    $newStatus = cleanInput($_POST['registration_status'] ?? '');
    $remarks = cleanInput($_POST['admin_remarks'] ?? '');

    if (!in_array($newStatus, $allowedStatuses, true)) {
        setFlash('danger', 'Invalid registration status selected.');
        redirect('admin/view-student.php?id=' . $studentId);
    }

    $pdo->prepare('UPDATE students SET registration_status = :status, admin_remarks = :remarks WHERE id = :id')
        ->execute([
            ':status'  => $newStatus,
            ':remarks' => $remarks !== '' ? $remarks : null,
            ':id'      => $studentId,
        ]);

    setFlash('success', 'Registration status updated to "' . $newStatus . '".');
    redirect('admin/view-student.php?id=' . $studentId);
}

$stmt = $pdo->prepare('SELECT * FROM students WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $studentId]);
$student = $stmt->fetch();

if (!$student) {
    setFlash('danger', 'Student record not found.');
    redirect('admin/dashboard.php');
}

$flash = getFlash();
$pageTitle = 'Student Record: ' . $student['full_name'];
$solidNav = true;
require dirname(__DIR__) . '/includes/header.php';
?>

<section class="dashboard-banner">
    <div class="container-xl">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <div class="small text-gold fw-semibold mb-1">Student Registration Record #<?= (int)$student['id'] ?></div>
                <h1 class="h2 fw-bold text-white mb-1"><?= e($student['full_name']) ?></h1>
                <div class="small text-white-50 font-mono-tabular">
                    <?= e($student['enrollment_no']) ?> · <?= e($student['course']) ?> — <?= e($student['branch']) ?>
                </div>
            </div>
            <div class="d-flex gap-2">
                <a href="<?= e(url('admin/edit-student.php?id=' . (int)$student['id'])) ?>" class="btn btn-acro-gold btn-sm-nav">
                    <i class="bi bi-pencil me-1"></i>Edit Record
                </a>
                <a href="<?= e(url('admin/dashboard.php')) ?>" class="btn btn-acro-glass btn-sm-nav">
                    <i class="bi bi-arrow-left me-1"></i>Back to Directory
                </a>
            </div>
        </div>
    </div>
</section>

<main class="py-5">
    <div class="container-xl">
        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show mb-4" role="alert">
                <?= e($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-4">
                <div class="dash-panel mb-4">
                    <h2 class="h5 fw-bold text-navy mb-3 pb-2 border-bottom">Verification Status</h2>
                    <form method="POST" action="<?= e(url('admin/view-student.php?id=' . (int)$student['id'])) ?>">
                        <?= csrfField() ?>

                        <div class="mb-3">
                            <label for="registration_status" class="form-label">Current Status</label>
                            <select class="form-select" id="registration_status" name="registration_status" required>
                                <?php foreach ($allowedStatuses as $st): ?>
                                    <option value="<?= e($st) ?>" <?= $student['registration_status'] === $st ? 'selected' : '' ?>>
                                        <?= e($st) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="admin_remarks" class="form-label">Administrative Remarks</label>
                            <textarea class="form-control" id="admin_remarks" name="admin_remarks" rows="3" placeholder="Optional verification notes for the student"><?= e($student['admin_remarks'] ?? '') ?></textarea>
                        </div>

                        <button type="submit" class="btn btn-acro-navy w-100">Update Verification Status</button>
                    </form>
                </div>

                <div class="dash-panel">
                    <h2 class="h6 fw-bold text-navy mb-3">Record Timestamps</h2>
                    <div class="detail-row">
                        <span class="detail-label">Created At</span>
                        <span class="detail-value tabular-nums"><?= e(date('d M Y, h:i A', strtotime($student['created_at']))) ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Last Updated</span>
                        <span class="detail-value tabular-nums"><?= e(date('d M Y, h:i A', strtotime($student['updated_at']))) ?></span>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="dash-panel mb-4">
                    <h2 class="h5 fw-bold text-navy mb-3 pb-2 border-bottom">Personal Information</h2>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="detail-row">
                                <span class="detail-label">Full Name</span>
                                <span class="detail-value"><?= e($student['full_name']) ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Date of Birth</span>
                                <span class="detail-value tabular-nums"><?= e(date('d M Y', strtotime($student['dob']))) ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Gender</span>
                                <span class="detail-value"><?= e($student['gender']) ?></span>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="detail-row">
                                <span class="detail-label">Email Address</span>
                                <span class="detail-value"><?= e($student['email']) ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Mobile Number</span>
                                <span class="detail-value font-mono-tabular"><?= e($student['mobile']) ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Portal Username</span>
                                <span class="detail-value font-mono-tabular"><?= e($student['username']) ?></span>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="detail-row">
                                <span class="detail-label">Residential Address</span>
                                <span class="detail-value"><?= nl2br(e($student['address'])) ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="dash-panel">
                    <h2 class="h5 fw-bold text-navy mb-3 pb-2 border-bottom">Academic Details</h2>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="detail-row">
                                <span class="detail-label">Enrollment / Application Number</span>
                                <span class="detail-value font-mono-tabular fw-semibold"><?= e($student['enrollment_no']) ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Course</span>
                                <span class="detail-value"><?= e($student['course']) ?></span>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="detail-row">
                                <span class="detail-label">Branch / Department</span>
                                <span class="detail-value"><?= e($student['branch']) ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Academic Year</span>
                                <span class="detail-value"><?= e($student['academic_year']) ?></span>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="detail-row">
                                <span class="detail-label">Previous Qualification</span>
                                <span class="detail-value"><?= e($student['previous_qualification']) ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
