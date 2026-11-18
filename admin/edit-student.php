<?php
/**
 * Admin Edit Student Record Page
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

requireAdminLogin($pdo);

$studentId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$studentId || $studentId <= 0) {
    setFlash('danger', 'Invalid student record ID.');
    redirect('admin/dashboard.php');
}

$stmt = $pdo->prepare('SELECT * FROM students WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $studentId]);
$student = $stmt->fetch();

if (!$student) {
    setFlash('danger', 'Student record not found.');
    redirect('admin/dashboard.php');
}

$courseCatalog = getCourseCatalog();
$academicYears = getAcademicYears();
$allowedGenders = ['Male', 'Female', 'Other', 'Prefer not to say'];
$allowedStatuses = getRegistrationStatuses();
$errors = [];

$formData = [
    'full_name'              => $student['full_name'],
    'dob'                    => $student['dob'],
    'gender'                 => $student['gender'],
    'email'                  => $student['email'],
    'mobile'                 => $student['mobile'],
    'address'                => $student['address'],
    'enrollment_no'          => $student['enrollment_no'],
    'course'                 => $student['course'],
    'branch'                 => $student['branch'],
    'academic_year'          => $student['academic_year'],
    'previous_qualification' => $student['previous_qualification'],
    'username'               => $student['username'],
    'registration_status'    => $student['registration_status'],
    'admin_remarks'          => (string)($student['admin_remarks'] ?? ''),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Security verification failed. Please reload and try again.';
    } else {
        foreach ($formData as $key => $_) {
            $formData[$key] = cleanInput($_POST[$key] ?? '');
        }

        if (mb_strlen($formData['full_name']) < 3) {
            $errors[] = 'Full name must be at least 3 characters.';
        }
        $dobObj = DateTime::createFromFormat('Y-m-d', $formData['dob']);
        if (!$dobObj || $dobObj->format('Y-m-d') !== $formData['dob']) {
            $errors[] = 'Please enter a valid date of birth.';
        }
        if (!in_array($formData['gender'], $allowedGenders, true)) {
            $errors[] = 'Please select a valid gender.';
        }
        if (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        if (!preg_match('/^[6-9]\d{9}$/', $formData['mobile'])) {
            $errors[] = 'Please enter a valid 10-digit mobile number.';
        }
        if (mb_strlen($formData['address']) < 10) {
            $errors[] = 'Residential address must be at least 10 characters.';
        }
        if (!preg_match('/^[A-Za-z0-9\/-]{4,35}$/', $formData['enrollment_no'])) {
            $errors[] = 'Enrollment number must be 4–35 alphanumeric characters (letters, digits, /, -).';
        }
        if (!array_key_exists($formData['course'], $courseCatalog)) {
            $errors[] = 'Please select a valid course.';
        } elseif (!in_array($formData['branch'], $courseCatalog[$formData['course']], true)) {
            $errors[] = 'Please select a valid branch for the chosen course.';
        }
        if (!in_array($formData['academic_year'], $academicYears, true)) {
            $errors[] = 'Please select a valid academic year.';
        }
        if (mb_strlen($formData['previous_qualification']) < 2) {
            $errors[] = 'Previous qualification is required.';
        }
        if (!preg_match('/^[A-Za-z0-9_.-]{4,30}$/', $formData['username'])) {
            $errors[] = 'Username must be 4–30 valid characters.';
        }
        if (!in_array($formData['registration_status'], $allowedStatuses, true)) {
            $errors[] = 'Invalid registration status selected.';
        }

        if (empty($errors)) {
            $dupStmt = $pdo->prepare(
                'SELECT email, username, enrollment_no FROM students
                 WHERE (email = :email OR username = :username OR enrollment_no = :enrollment_no)
                   AND id != :id
                 LIMIT 1'
            );
            $dupStmt->execute([
                ':email'         => strtolower($formData['email']),
                ':username'      => $formData['username'],
                ':enrollment_no' => strtoupper($formData['enrollment_no']),
                ':id'            => $studentId,
            ]);
            $dup = $dupStmt->fetch();
            if ($dup) {
                if (strcasecmp($dup['email'], $formData['email']) === 0) {
                    $errors[] = 'Another student already uses this email address.';
                }
                if (strcasecmp($dup['username'], $formData['username']) === 0) {
                    $errors[] = 'Another student already uses this username.';
                }
                if (strcasecmp($dup['enrollment_no'], $formData['enrollment_no']) === 0) {
                    $errors[] = 'Another student already uses this enrollment number.';
                }
            }
        }

        if (empty($errors)) {
            $updateSql = 'UPDATE students SET
                full_name = :full_name,
                dob = :dob,
                gender = :gender,
                email = :email,
                mobile = :mobile,
                address = :address,
                enrollment_no = :enrollment_no,
                course = :course,
                branch = :branch,
                academic_year = :academic_year,
                previous_qualification = :previous_qualification,
                username = :username,
                registration_status = :registration_status,
                admin_remarks = :admin_remarks
             WHERE id = :id';

            $pdo->prepare($updateSql)->execute([
                ':full_name'              => $formData['full_name'],
                ':dob'                    => $formData['dob'],
                ':gender'                 => $formData['gender'],
                ':email'                  => strtolower($formData['email']),
                ':mobile'                 => $formData['mobile'],
                ':address'                => $formData['address'],
                ':enrollment_no'          => strtoupper($formData['enrollment_no']),
                ':course'                 => $formData['course'],
                ':branch'                 => $formData['branch'],
                ':academic_year'          => $formData['academic_year'],
                ':previous_qualification' => $formData['previous_qualification'],
                ':username'               => $formData['username'],
                ':registration_status'    => $formData['registration_status'],
                ':admin_remarks'          => $formData['admin_remarks'] !== '' ? $formData['admin_remarks'] : null,
                ':id'                     => $studentId,
            ]);

            setFlash('success', 'Student record updated for ' . $formData['full_name'] . '.');
            redirect('admin/view-student.php?id=' . $studentId);
        }
    }
}

$pageTitle = 'Edit Student: ' . $student['full_name'];
$solidNav = true;
require dirname(__DIR__) . '/includes/header.php';
?>

<section class="dashboard-banner">
    <div class="container-xl">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <div class="small text-gold fw-semibold mb-1">Administrator Edit</div>
                <h1 class="h2 fw-bold text-white mb-0">Edit Student #<?= (int)$student['id'] ?></h1>
            </div>
            <a href="<?= e(url('admin/view-student.php?id=' . (int)$student['id'])) ?>" class="btn btn-acro-glass btn-sm-nav">
                <i class="bi bi-arrow-left me-1"></i>Back to Student Record
            </a>
        </div>
    </div>
</section>

<main class="py-5">
    <div class="container-xl">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="dash-panel p-4 p-md-5">
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger mb-4" role="alert">
                            <ul class="mb-0 ps-3 small">
                                <?php foreach ($errors as $error): ?>
                                    <li><?= e($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="<?= e(url('admin/edit-student.php?id=' . (int)$student['id'])) ?>">
                        <?= csrfField() ?>

                        <h2 class="form-section-title mb-3">Personal Information</h2>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label for="full_name" class="form-label">Full Name</label>
                                <input type="text" class="form-control" id="full_name" name="full_name" value="<?= e($formData['full_name']) ?>" required>
                            </div>
                            <div class="col-md-3">
                                <label for="dob" class="form-label">Date of Birth</label>
                                <input type="date" class="form-control" id="dob" name="dob" value="<?= e($formData['dob']) ?>" required>
                            </div>
                            <div class="col-md-3">
                                <label for="gender" class="form-label">Gender</label>
                                <select class="form-select" id="gender" name="gender" required>
                                    <?php foreach ($allowedGenders as $g): ?>
                                        <option value="<?= e($g) ?>" <?= $formData['gender'] === $g ? 'selected' : '' ?>><?= e($g) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="email" class="form-label">Email Address</label>
                                <input type="email" class="form-control" id="email" name="email" value="<?= e($formData['email']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="mobile" class="form-label">Mobile Number</label>
                                <input type="tel" class="form-control font-mono-tabular" id="mobile" name="mobile" maxlength="10" value="<?= e($formData['mobile']) ?>" required>
                            </div>
                            <div class="col-12">
                                <label for="address" class="form-label">Residential Address</label>
                                <textarea class="form-control" id="address" name="address" rows="2" required><?= e($formData['address']) ?></textarea>
                            </div>
                        </div>

                        <h2 class="form-section-title mb-3">Academic &amp; Portal Details</h2>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label for="enrollment_no" class="form-label">Enrollment / Application Number</label>
                                <input type="text" class="form-control font-mono-tabular" id="enrollment_no" name="enrollment_no" value="<?= e($formData['enrollment_no']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="username" class="form-label">Portal Username</label>
                                <input type="text" class="form-control font-mono-tabular" id="username" name="username" value="<?= e($formData['username']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="courseSelect" class="form-label">Course</label>
                                <select class="form-select" id="courseSelect" name="course" required>
                                    <?php foreach (array_keys($courseCatalog) as $courseKey): ?>
                                        <option value="<?= e($courseKey) ?>" <?= $formData['course'] === $courseKey ? 'selected' : '' ?>><?= e($courseKey) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="branchSelect" class="form-label">Branch / Department</label>
                                <select class="form-select" id="branchSelect" name="branch" data-selected="<?= e($formData['branch']) ?>" required>
                                    <?php foreach (getAllBranches() as $b): ?>
                                        <option value="<?= e($b) ?>" <?= $formData['branch'] === $b ? 'selected' : '' ?>><?= e($b) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="academic_year" class="form-label">Academic Year</label>
                                <select class="form-select" id="academic_year" name="academic_year" required>
                                    <?php foreach ($academicYears as $yr): ?>
                                        <option value="<?= e($yr) ?>" <?= $formData['academic_year'] === $yr ? 'selected' : '' ?>><?= e($yr) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="previous_qualification" class="form-label">Previous Qualification</label>
                                <input type="text" class="form-control" id="previous_qualification" name="previous_qualification" value="<?= e($formData['previous_qualification']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="registration_status" class="form-label">Registration Status</label>
                                <select class="form-select" id="registration_status" name="registration_status" required>
                                    <?php foreach ($allowedStatuses as $st): ?>
                                        <option value="<?= e($st) ?>" <?= $formData['registration_status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="admin_remarks" class="form-label">Admin Remarks</label>
                                <input type="text" class="form-control" id="admin_remarks" name="admin_remarks" value="<?= e($formData['admin_remarks']) ?>" placeholder="Optional notes">
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                            <a href="<?= e(url('admin/dashboard.php')) ?>" class="btn btn-light border">Cancel</a>
                            <button type="submit" class="btn btn-acro-navy">
                                <i class="bi bi-save me-1"></i>Save Student Record
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
    window.ACROPOLIS_COURSE_MAP = <?= json_encode($courseCatalog, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
