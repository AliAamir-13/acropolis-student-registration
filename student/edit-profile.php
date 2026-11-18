<?php
/**
 * Student Edit Profile Page
 * Allows authenticated students to update personal and academic details securely.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

$student = requireStudentLogin($pdo);
$courseCatalog = getCourseCatalog();
$academicYears = getAcademicYears();
$allowedGenders = ['Male', 'Female', 'Other', 'Prefer not to say'];
$errors = [];

$formData = [
    'full_name'              => $student['full_name'],
    'dob'                    => $student['dob'],
    'gender'                 => $student['gender'],
    'email'                  => $student['email'],
    'mobile'                 => $student['mobile'],
    'address'                => $student['address'],
    'course'                 => $student['course'],
    'branch'                 => $student['branch'],
    'academic_year'          => $student['academic_year'],
    'previous_qualification' => $student['previous_qualification'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Security verification failed. Please reload and try again.';
    } else {
        foreach ($formData as $key => $_) {
            $formData[$key] = cleanInput($_POST[$key] ?? '');
        }

        if ($formData['full_name'] === '' || mb_strlen($formData['full_name']) < 3) {
            $errors[] = 'Full name must be at least 3 characters.';
        }
        $dobObj = DateTime::createFromFormat('Y-m-d', $formData['dob']);
        if (!$dobObj || $dobObj->format('Y-m-d') !== $formData['dob'] || $dobObj >= new DateTime('today')) {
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
        if (!array_key_exists($formData['course'], $courseCatalog)) {
            $errors[] = 'Please select a valid course.';
        } elseif (!in_array($formData['branch'], $courseCatalog[$formData['course']], true)) {
            $errors[] = 'Please select a valid branch for the selected course.';
        }
        if (!in_array($formData['academic_year'], $academicYears, true)) {
            $errors[] = 'Please select a valid academic year.';
        }
        if (mb_strlen($formData['previous_qualification']) < 2) {
            $errors[] = 'Previous qualification is required.';
        }

        // Prevent duplicate email collision with other students
        if (empty($errors)) {
            $dupStmt = $pdo->prepare('SELECT id FROM students WHERE email = :email AND id != :id LIMIT 1');
            $dupStmt->execute([
                ':email' => strtolower($formData['email']),
                ':id'    => (int)$student['id'],
            ]);
            if ($dupStmt->fetch()) {
                $errors[] = 'Another student account already uses this email address.';
            }
        }

        if (empty($errors)) {
            $updateStmt = $pdo->prepare(
                'UPDATE students SET
                    full_name = :full_name,
                    dob = :dob,
                    gender = :gender,
                    email = :email,
                    mobile = :mobile,
                    address = :address,
                    course = :course,
                    branch = :branch,
                    academic_year = :academic_year,
                    previous_qualification = :previous_qualification
                 WHERE id = :id'
            );
            $updateStmt->execute([
                ':full_name'              => $formData['full_name'],
                ':dob'                    => $formData['dob'],
                ':gender'                 => $formData['gender'],
                ':email'                  => strtolower($formData['email']),
                ':mobile'                 => $formData['mobile'],
                ':address'                => $formData['address'],
                ':course'                 => $formData['course'],
                ':branch'                 => $formData['branch'],
                ':academic_year'          => $formData['academic_year'],
                ':previous_qualification' => $formData['previous_qualification'],
                ':id'                     => (int)$student['id'],
            ]);

            $_SESSION['student_name'] = $formData['full_name'];
            setFlash('success', 'Your student profile has been updated.');
            redirect('student/dashboard.php');
        }
    }
}

$pageTitle = 'Edit Student Profile';
$solidNav = true;
require dirname(__DIR__) . '/includes/header.php';
?>

<section class="dashboard-banner">
    <div class="container-xl">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <div class="small text-gold fw-semibold mb-1">Student Self-Service</div>
                <h1 class="h2 fw-bold text-white mb-0">Edit Profile Details</h1>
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
            <div class="col-lg-9">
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

                    <form method="POST" action="<?= e(url('student/edit-profile.php')) ?>">
                        <?= csrfField() ?>

                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label">Enrollment Number (Locked)</label>
                                <input type="text" class="form-control font-mono-tabular bg-light" value="<?= e($student['enrollment_no']) ?>" disabled>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Portal Username (Locked)</label>
                                <input type="text" class="form-control font-mono-tabular bg-light" value="<?= e($student['username']) ?>" disabled>
                            </div>
                        </div>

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

                        <h2 class="form-section-title mb-3">Academic Details</h2>
                        <div class="row g-3 mb-4">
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
                        </div>

                        <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                            <a href="<?= e(url('student/dashboard.php')) ?>" class="btn btn-light border">Cancel</a>
                            <button type="submit" class="btn btn-acro-navy">
                                <i class="bi bi-save me-1"></i>Save Changes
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
