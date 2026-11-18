<?php
/**
 * Student Dashboard
 * Displays personalized welcome, registration status, personal profile, and academic record.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

$student = requireStudentLogin($pdo);
$flash = getFlash();

$statusClass = getStatusClass($student['registration_status']);
$statusIcon = match ($student['registration_status']) {
    'Approved'     => 'bi-check-circle-fill',
    'Verified'     => 'bi-patch-check-fill',
    'Under Review' => 'bi-hourglass-split',
    'Rejected'     => 'bi-x-circle-fill',
    default        => 'bi-clock-history',
};

$pageTitle = 'Student Dashboard';
$solidNav = true;
require dirname(__DIR__) . '/includes/header.php';
?>

<!-- Campus-Themed Welcome Banner -->
<section class="dashboard-banner">
    <div class="container-xl">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <div class="small text-gold fw-semibold mb-1">Student Registration Portal · <?= e(INSTITUTE_NAME) ?></div>
                <h1 class="h2 fw-bold text-white mb-1">Welcome, <?= e($student['full_name']) ?></h1>
                <div class="small text-white-50 d-flex flex-wrap align-items-center gap-2">
                    <span class="font-mono-tabular text-white">Enrollment: <?= e($student['enrollment_no']) ?></span>
                    <span aria-hidden="true">·</span>
                    <span><?= e($student['course']) ?> — <?= e($student['branch']) ?></span>
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <a href="<?= e(url('student/edit-profile.php')) ?>" class="btn btn-acro-gold btn-sm-nav">
                    <i class="bi bi-pencil-square me-1"></i>Edit Profile
                </a>
                <a href="<?= e(url('student/change-password.php')) ?>" class="btn btn-acro-glass btn-sm-nav">
                    <i class="bi bi-key me-1"></i>Change Password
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

        <!-- Registration Status Overview Row -->
        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="stat-tile">
                    <div class="detail-label">Registration Status</div>
                    <div class="mt-2">
                        <span class="status-label fs-5 <?= e($statusClass) ?>">
                            <i class="bi <?= e($statusIcon) ?>"></i>
                            <span><?= e($student['registration_status']) ?></span>
                        </span>
                    </div>
                    <?php if (!empty($student['admin_remarks'])): ?>
                        <div class="small text-secondary mt-2">Note: <?= e($student['admin_remarks']) ?></div>
                    <?php else: ?>
                        <div class="small text-secondary mt-2">Tracked live from institutional records.</div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-md-4">
                <div class="stat-tile">
                    <div class="detail-label">Program &amp; Academic Year</div>
                    <div class="h5 fw-bold text-navy mt-2 mb-1"><?= e($student['course']) ?></div>
                    <div class="small text-secondary"><?= e($student['academic_year']) ?></div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="stat-tile">
                    <div class="detail-label">Registration Submitted</div>
                    <div class="h5 fw-bold text-navy mt-2 mb-1 tabular-nums">
                        <?= e(date('d M Y', strtotime($student['created_at']))) ?>
                    </div>
                    <div class="small text-secondary tabular-nums">
                        Last updated: <?= e(date('d M Y, h:i A', strtotime($student['updated_at']))) ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Detailed Profile & Academic Panels -->
        <div class="row g-4">
            <div class="col-lg-6">
                <div class="dash-panel h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                        <h2 class="h5 fw-bold text-navy mb-0">Personal Information</h2>
                        <a href="<?= e(url('student/edit-profile.php')) ?>" class="small text-crimson fw-semibold text-decoration-none">Update</a>
                    </div>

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
                    <div class="detail-row">
                        <span class="detail-label">Email Address</span>
                        <span class="detail-value"><?= e($student['email']) ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Mobile Number</span>
                        <span class="detail-value font-mono-tabular"><?= e($student['mobile']) ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Residential Address</span>
                        <span class="detail-value"><?= nl2br(e($student['address'])) ?></span>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="dash-panel h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                        <h2 class="h5 fw-bold text-navy mb-0">Academic &amp; Account Information</h2>
                        <span class="small text-secondary font-mono-tabular">ID #<?= (int)$student['id'] ?></span>
                    </div>

                    <div class="detail-row">
                        <span class="detail-label">Enrollment / Application Number</span>
                        <span class="detail-value font-mono-tabular fw-semibold"><?= e($student['enrollment_no']) ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Course</span>
                        <span class="detail-value"><?= e($student['course']) ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Branch / Department</span>
                        <span class="detail-value"><?= e($student['branch']) ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Academic Year</span>
                        <span class="detail-value"><?= e($student['academic_year']) ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Previous Qualification</span>
                        <span class="detail-value"><?= e($student['previous_qualification']) ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Portal Username</span>
                        <span class="detail-value font-mono-tabular"><?= e($student['username']) ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
