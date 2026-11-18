<?php
/**
 * Administrator Dashboard
 * Live MySQL statistics, course breakdown, recent registrations, and searchable/filterable student directory.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

$admin = requireAdminLogin($pdo);
$flash = getFlash();

// 1. Live Aggregate Statistics from MySQL
$statsStmt = $pdo->query(
    "SELECT
        COUNT(*) AS total_students,
        SUM(CASE WHEN registration_status = 'Approved' THEN 1 ELSE 0 END) AS approved_count,
        SUM(CASE WHEN registration_status = 'Verified' THEN 1 ELSE 0 END) AS verified_count,
        SUM(CASE WHEN registration_status IN ('Pending', 'Under Review') THEN 1 ELSE 0 END) AS pending_count,
        COUNT(DISTINCT branch) AS active_branches
     FROM students"
);
$stats = $statsStmt->fetch() ?: [
    'total_students'  => 0,
    'approved_count'  => 0,
    'verified_count'  => 0,
    'pending_count'   => 0,
    'active_branches' => 0,
];

// 2. Course-wise Enrollment Breakdown from MySQL
$courseBreakdownStmt = $pdo->query(
    'SELECT course, COUNT(*) AS student_count
     FROM students
     GROUP BY course
     ORDER BY student_count DESC, course ASC'
);
$courseBreakdown = $courseBreakdownStmt->fetchAll();

// 3. Recent Registrations (Latest 5)
$recentStmt = $pdo->query(
    'SELECT id, full_name, enrollment_no, course, branch, registration_status, created_at
     FROM students
     ORDER BY created_at DESC
     LIMIT 5'
);
$recentStudents = $recentStmt->fetchAll();

// 4. Search & Filter Query for Student Directory
$searchQuery = cleanInput($_GET['q'] ?? '');
$filterCourse = cleanInput($_GET['course'] ?? '');
$filterBranch = cleanInput($_GET['branch'] ?? '');
$filterStatus = cleanInput($_GET['status'] ?? '');

$whereClauses = [];
$params = [];

if ($searchQuery !== '') {
    $whereClauses[] = '(full_name LIKE :q_name OR email LIKE :q_email OR enrollment_no LIKE :q_enroll OR username LIKE :q_user)';
    $likeValue = '%' . $searchQuery . '%';
    $params[':q_name'] = $likeValue;
    $params[':q_email'] = $likeValue;
    $params[':q_enroll'] = $likeValue;
    $params[':q_user'] = $likeValue;
}

if ($filterCourse !== '') {
    $whereClauses[] = 'course = :course';
    $params[':course'] = $filterCourse;
}

if ($filterBranch !== '') {
    $whereClauses[] = 'branch = :branch';
    $params[':branch'] = $filterBranch;
}

if ($filterStatus !== '') {
    $whereClauses[] = 'registration_status = :status';
    $params[':status'] = $filterStatus;
}

$sql = 'SELECT id, full_name, email, mobile, enrollment_no, course, branch, academic_year, registration_status, created_at
        FROM students';
if (!empty($whereClauses)) {
    $sql .= ' WHERE ' . implode(' AND ', $whereClauses);
}
$sql .= ' ORDER BY created_at DESC';

$listStmt = $pdo->prepare($sql);
$listStmt->execute($params);
$students = $listStmt->fetchAll();

$courseOptions = array_keys(getCourseCatalog());
$branchOptions = getAllBranches();
$statusOptions = getRegistrationStatuses();
$hasActiveFilters = ($searchQuery !== '' || $filterCourse !== '' || $filterBranch !== '' || $filterStatus !== '');

$pageTitle = 'Admin Dashboard';
$solidNav = true;
require dirname(__DIR__) . '/includes/header.php';
?>

<!-- Admin Header Banner -->
<section class="dashboard-banner">
    <div class="container-xl">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <div class="small text-gold fw-semibold mb-1"><?= e($admin['role']) ?> · <?= e(INSTITUTE_NAME) ?></div>
                <h1 class="h2 fw-bold text-white mb-1">Administrator Dashboard</h1>
                <div class="small text-white-50">
                    Signed in as <strong class="text-white"><?= e($admin['full_name']) ?></strong> (<?= e($admin['username']) ?>)
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?= e(url('register.php')) ?>" class="btn btn-acro-gold btn-sm-nav">
                    <i class="bi bi-person-plus me-1"></i>Register Student
                </a>
                <a href="<?= e(url('auth/logout.php')) ?>" class="btn btn-acro-glass btn-sm-nav">
                    <i class="bi bi-box-arrow-right me-1"></i>Logout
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

        <!-- Real-Time Database Statistics -->
        <div class="row g-4 mb-4">
            <div class="col-6 col-lg-3">
                <div class="stat-tile">
                    <div class="stat-value"><?= (int)$stats['total_students'] ?></div>
                    <div class="stat-label">Total Registered Students</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-tile">
                    <div class="stat-value text-success"><?= (int)$stats['approved_count'] + (int)$stats['verified_count'] ?></div>
                    <div class="stat-label">Verified &amp; Approved</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-tile">
                    <div class="stat-value" style="color:#b45309;"><?= (int)$stats['pending_count'] ?></div>
                    <div class="stat-label">Pending / Under Review</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-tile">
                    <div class="stat-value"><?= (int)$stats['active_branches'] ?></div>
                    <div class="stat-label">Departments Represented</div>
                </div>
            </div>
        </div>

        <!-- Course Breakdown & Recent Registrations -->
        <div class="row g-4 mb-4">
            <div class="col-lg-5">
                <div class="dash-panel h-100">
                    <h2 class="h5 fw-bold text-navy mb-3 pb-2 border-bottom">Registrations by Course</h2>
                    <?php if (empty($courseBreakdown)): ?>
                        <p class="small text-secondary mb-0">No student registrations recorded in the database yet.</p>
                    <?php else: ?>
                        <div class="d-flex flex-column gap-3">
                            <?php
                            $totalForPct = max(1, (int)$stats['total_students']);
                            foreach ($courseBreakdown as $row):
                                $count = (int)$row['student_count'];
                                $pct = round(($count / $totalForPct) * 100);
                            ?>
                                <div>
                                    <div class="d-flex justify-content-between small fw-semibold mb-1">
                                        <span><?= e($row['course']) ?></span>
                                        <span class="tabular-nums text-navy"><?= $count ?> (<?= $pct ?>%)</span>
                                    </div>
                                    <div class="progress" style="height: 7px;">
                                        <div class="progress-bar" role="progressbar" style="width: <?= $pct ?>%; background-color: var(--acro-navy);" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="dash-panel h-100">
                    <h2 class="h5 fw-bold text-navy mb-3 pb-2 border-bottom">Recent Registrations</h2>
                    <?php if (empty($recentStudents)): ?>
                        <p class="small text-secondary mb-0">Recent student submissions will appear here once students register.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm acro-table mb-0">
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Enrollment No.</th>
                                        <th>Program</th>
                                        <th>Status</th>
                                        <th>Submitted</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentStudents as $recent): ?>
                                        <tr>
                                            <td>
                                                <a href="<?= e(url('admin/view-student.php?id=' . (int)$recent['id'])) ?>" class="fw-semibold text-navy text-decoration-none">
                                                    <?= e($recent['full_name']) ?>
                                                </a>
                                            </td>
                                            <td class="font-mono-tabular small"><?= e($recent['enrollment_no']) ?></td>
                                            <td class="small"><?= e($recent['course']) ?></td>
                                            <td>
                                                <span class="status-label <?= e(getStatusClass($recent['registration_status'])) ?>">
                                                    <?= e($recent['registration_status']) ?>
                                                </span>
                                            </td>
                                            <td class="small text-secondary tabular-nums"><?= e(date('d M Y', strtotime($recent['created_at']))) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Searchable & Filterable Student Directory -->
        <div class="dash-panel">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
                <div>
                    <h2 class="h5 fw-bold text-navy mb-0">Student Registration Directory</h2>
                    <div class="small text-secondary tabular-nums">Showing <?= count($students) ?> matching record<?= count($students) === 1 ? '' : 's' ?></div>
                </div>
                <?php if ($hasActiveFilters): ?>
                    <a href="<?= e(url('admin/dashboard.php')) ?>" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-x-circle me-1"></i>Clear Filters
                    </a>
                <?php endif; ?>
            </div>

            <!-- Filter Bar -->
            <form method="GET" action="<?= e(url('admin/dashboard.php')) ?>" class="row g-2 mb-4">
                <div class="col-md-4">
                    <input type="search" class="form-control" name="q" value="<?= e($searchQuery) ?>" placeholder="Search name, email, enrollment, username...">
                </div>
                <div class="col-md-2">
                    <select class="form-select" name="course">
                        <option value="">All Courses</option>
                        <?php foreach ($courseOptions as $c): ?>
                            <option value="<?= e($c) ?>" <?= $filterCourse === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <select class="form-select" name="branch">
                        <option value="">All Departments</option>
                        <?php foreach ($branchOptions as $b): ?>
                            <option value="<?= e($b) ?>" <?= $filterBranch === $b ? 'selected' : '' ?>><?= e($b) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select class="form-select" name="status">
                        <option value="">All Statuses</option>
                        <?php foreach ($statusOptions as $st): ?>
                            <option value="<?= e($st) ?>" <?= $filterStatus === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-1 d-grid">
                    <button type="submit" class="btn btn-acro-navy">
                        <i class="bi bi-search" aria-hidden="true"></i>
                        <span class="d-md-none ms-1">Filter</span>
                    </button>
                </div>
            </form>

            <!-- Student Records Table -->
            <?php if (empty($students)): ?>
                <div class="text-center py-5 border rounded-3 bg-light bg-opacity-50">
                    <p class="fw-semibold text-navy mb-1">No student records match your current criteria.</p>
                    <p class="small text-secondary mb-3">
                        <?= $hasActiveFilters ? 'Try clearing one or more filters to view all registrations.' : 'Registered students will appear in this table once submitted.' ?>
                    </p>
                    <?php if ($hasActiveFilters): ?>
                        <a href="<?= e(url('admin/dashboard.php')) ?>" class="btn btn-sm btn-acro-navy">Reset Search</a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table acro-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Full Name</th>
                                <th>Enrollment No.</th>
                                <th>Course &amp; Department</th>
                                <th>Contact</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($students as $row): ?>
                                <tr>
                                    <td class="font-mono-tabular text-secondary">#<?= (int)$row['id'] ?></td>
                                    <td>
                                        <div class="fw-semibold text-navy"><?= e($row['full_name']) ?></div>
                                        <div class="small text-secondary"><?= e($row['academic_year']) ?></div>
                                    </td>
                                    <td class="font-mono-tabular"><?= e($row['enrollment_no']) ?></td>
                                    <td>
                                        <div class="fw-medium"><?= e($row['course']) ?></div>
                                        <div class="small text-secondary"><?= e($row['branch']) ?></div>
                                    </td>
                                    <td>
                                        <div class="small"><?= e($row['email']) ?></div>
                                        <div class="small font-mono-tabular text-secondary"><?= e($row['mobile']) ?></div>
                                    </td>
                                    <td>
                                        <span class="status-label <?= e(getStatusClass($row['registration_status'])) ?>">
                                            <?= e($row['registration_status']) ?>
                                        </span>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <a href="<?= e(url('admin/view-student.php?id=' . (int)$row['id'])) ?>" class="btn btn-sm btn-outline-secondary" title="View Details">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <a href="<?= e(url('admin/edit-student.php?id=' . (int)$row['id'])) ?>" class="btn btn-sm btn-outline-primary" title="Edit Record">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-danger"
                                            title="Delete Record"
                                            data-delete-student-btn
                                            data-student-id="<?= (int)$row['id'] ?>"
                                            data-student-name="<?= e($row['full_name']) ?>"
                                        >
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteStudentModal" tabindex="-1" aria-labelledby="deleteStudentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="<?= e(url('admin/delete-student.php')) ?>">
                <?= csrfField() ?>
                <input type="hidden" name="student_id" id="deleteStudentIdInput" value="">

                <div class="modal-header">
                    <h3 class="modal-title h5 fw-bold text-navy" id="deleteStudentModalLabel">Confirm Student Record Deletion</h3>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-0">
                        Are you sure you want to permanently delete the registration record for <strong id="deleteStudentName">this student</strong>? This action cannot be undone.
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-acro-crimson">Delete Record</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
