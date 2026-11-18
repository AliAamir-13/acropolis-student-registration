<?php
/**
 * Student Registration Page & Server-Side PDO Handler
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';

// Redirect already logged-in students to dashboard
if (!empty($_SESSION['student_id'])) {
    redirect('student/dashboard.php');
}

$courseCatalog = getCourseCatalog();
$academicYears = getAcademicYears();
$allowedGenders = ['Male', 'Female', 'Other', 'Prefer not to say'];

$errors = [];
$formData = [
    'full_name'              => '',
    'dob'                    => '',
    'gender'                 => '',
    'email'                  => '',
    'mobile'                 => '',
    'address'                => '',
    'enrollment_no'          => '',
    'course'                 => '',
    'branch'                 => '',
    'academic_year'          => '',
    'previous_qualification' => '',
    'username'               => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Security verification failed. Please reload the page and try again.';
    }

    foreach ($formData as $key => $_) {
        $formData[$key] = cleanInput($_POST[$key] ?? '');
    }

    $password = (string)($_POST['password'] ?? '');
    $confirmPassword = (string)($_POST['confirm_password'] ?? '');

    // Personal Information Validation
    if ($formData['full_name'] === '' || mb_strlen($formData['full_name']) < 3) {
        $errors[] = 'Full name must be at least 3 characters.';
    }
    if ($formData['dob'] === '') {
        $errors[] = 'Date of birth is required.';
    } else {
        $dobObj = DateTime::createFromFormat('Y-m-d', $formData['dob']);
        $today = new DateTime('today');
        if (!$dobObj || $dobObj->format('Y-m-d') !== $formData['dob'] || $dobObj >= $today) {
            $errors[] = 'Please enter a valid date of birth in the past.';
        }
    }
    if (!in_array($formData['gender'], $allowedGenders, true)) {
        $errors[] = 'Please select a valid gender option.';
    }
    if (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (!preg_match('/^[6-9]\d{9}$/', $formData['mobile'])) {
        $errors[] = 'Please enter a valid 10-digit Indian mobile number.';
    }
    if ($formData['address'] === '' || mb_strlen($formData['address']) < 10) {
        $errors[] = 'Please enter your complete residential address (at least 10 characters).';
    }

    // Academic Information Validation
    if ($formData['enrollment_no'] === '' || !preg_match('/^[A-Za-z0-9\/-]{4,35}$/', $formData['enrollment_no'])) {
        $errors[] = 'Enrollment / Application number must be 4–35 alphanumeric characters (letters, digits, /, -).';
    }
    if (!array_key_exists($formData['course'], $courseCatalog)) {
        $errors[] = 'Please select a valid course.';
    } elseif (!in_array($formData['branch'], $courseCatalog[$formData['course']], true)) {
        $errors[] = 'Please select a valid branch/department for the chosen course.';
    }
    if (!in_array($formData['academic_year'], $academicYears, true)) {
        $errors[] = 'Please select a valid academic year.';
    }
    if ($formData['previous_qualification'] === '' || mb_strlen($formData['previous_qualification']) < 2) {
        $errors[] = 'Previous qualification is required.';
    }

    // Account Information Validation
    if (!preg_match('/^[A-Za-z0-9_.-]{4,30}$/', $formData['username'])) {
        $errors[] = 'Username must be 4–30 characters using only letters, numbers, underscores, dots, or hyphens.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    }
    if ($password !== $confirmPassword) {
        $errors[] = 'Password and Confirm Password do not match.';
    }

    // Duplicate Check via PDO Prepared Statements
    if (empty($errors)) {
        $dupStmt = $pdo->prepare(
            'SELECT email, username, enrollment_no FROM students
             WHERE email = :email OR username = :username OR enrollment_no = :enrollment_no
             LIMIT 1'
        );
        $dupStmt->execute([
            ':email'         => strtolower($formData['email']),
            ':username'      => $formData['username'],
            ':enrollment_no' => strtoupper($formData['enrollment_no']),
        ]);
        $existing = $dupStmt->fetch();

        if ($existing) {
            if (strcasecmp($existing['email'], $formData['email']) === 0) {
                $errors[] = 'An account with this email address is already registered.';
            }
            if (strcasecmp($existing['username'], $formData['username']) === 0) {
                $errors[] = 'This username is already taken. Please choose another.';
            }
            if (strcasecmp($existing['enrollment_no'], $formData['enrollment_no']) === 0) {
                $errors[] = 'This Enrollment / Application number is already registered in the portal.';
            }
        }
    }

    // Insert Record into MySQL
    if (empty($errors)) {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        $insertSql = 'INSERT INTO students (
            full_name, dob, gender, email, mobile, address,
            enrollment_no, course, branch, academic_year, previous_qualification,
            username, password_hash, registration_status
        ) VALUES (
            :full_name, :dob, :gender, :email, :mobile, :address,
            :enrollment_no, :course, :branch, :academic_year, :previous_qualification,
            :username, :password_hash, :registration_status
        )';

        $insertStmt = $pdo->prepare($insertSql);
        $insertStmt->execute([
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
            ':password_hash'          => $passwordHash,
            ':registration_status'    => 'Pending',
        ]);

        setFlash(
            'success',
            'Registration completed successfully for ' . $formData['full_name'] . '. Please sign in with your username or email.'
        );
        redirect('auth/student-login.php');
    }
}

$pageTitle = 'Student Registration';
$solidNav = true;
require __DIR__ . '/includes/header.php';
?>

<section class="campus-auth-bg py-5">
    <div class="container-xl">
        <div class="row justify-content-center">
            <div class="col-xl-10">
                <div class="glass-auth-card">
                    <div class="row g-0">
                        <!-- Left Institutional Guidance Panel -->
                        <div class="col-lg-4 glass-auth-side">
                            <div>
                                <div class="small text-gold fw-semibold mb-2"><?= e(INSTITUTE_NAME) ?></div>
                                <h1 class="h3 fw-bold text-white mb-3">Student Registration</h1>
                                <p class="small text-white-50 mb-4">
                                    Complete all three sections accurately. Your enrollment number and email address serve as unique identifiers in the Acropolis portal.
                                </p>

                                <div class="d-flex flex-column gap-3 mt-4">
                                    <div class="d-flex gap-3 align-items-start">
                                        <span class="hero-glass-icon" style="width:32px;height:32px;font-size:0.9rem;">1</span>
                                        <div>
                                            <div class="fw-semibold small text-white">Personal Information</div>
                                            <div class="small text-white-50">Identity, contact number, and residential address.</div>
                                        </div>
                                    </div>
                                    <div class="d-flex gap-3 align-items-start">
                                        <span class="hero-glass-icon" style="width:32px;height:32px;font-size:0.9rem;">2</span>
                                        <div>
                                            <div class="fw-semibold small text-white">Academic Information</div>
                                            <div class="small text-white-50">Course, branch, academic year, and previous qualification.</div>
                                        </div>
                                    </div>
                                    <div class="d-flex gap-3 align-items-start">
                                        <span class="hero-glass-icon" style="width:32px;height:32px;font-size:0.9rem;">3</span>
                                        <div>
                                            <div class="fw-semibold small text-white">Account Credentials</div>
                                            <div class="small text-white-50">Username and encrypted password for student portal access.</div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="pt-4 border-top border-light border-opacity-10 mt-4">
                                <div class="small text-white-50 mb-2">Already registered on the portal?</div>
                                <a href="<?= e(url('auth/student-login.php')) ?>" class="btn btn-acro-glass btn-sm w-100">
                                    Go to Student Login
                                </a>
                            </div>
                        </div>

                        <!-- Right Multi-Section Registration Form -->
                        <div class="col-lg-8 p-4 p-md-5 bg-white">
                            <?php if (!empty($errors)): ?>
                                <div class="alert alert-danger mb-4" role="alert">
                                    <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle me-2"></i>Please correct the following issues:</div>
                                    <ul class="mb-0 ps-3 small">
                                        <?php foreach ($errors as $error): ?>
                                            <li><?= e($error) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>

                            <form id="studentRegistrationForm" method="POST" action="<?= e(url('register.php')) ?>" novalidate>
                                <?= csrfField() ?>

                                <!-- Section 1: Personal Information -->
                                <div class="form-section-block">
                                    <h2 class="form-section-title">1. Personal Information</h2>
                                    <p class="small text-secondary mb-3">Enter details matching your official academic documents.</p>

                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label for="full_name" class="form-label">Full Name <span class="text-crimson">*</span></label>
                                            <input type="text" class="form-control" id="full_name" name="full_name" value="<?= e($formData['full_name']) ?>" placeholder="e.g., Aarav Sharma" required>
                                            <div class="invalid-feedback">Please enter your full name.</div>
                                        </div>

                                        <div class="col-md-3">
                                            <label for="dob" class="form-label">Date of Birth <span class="text-crimson">*</span></label>
                                            <input type="date" class="form-control" id="dob" name="dob" value="<?= e($formData['dob']) ?>" max="<?= date('Y-m-d', strtotime('-14 years')) ?>" required>
                                            <div class="invalid-feedback">Enter a valid date of birth.</div>
                                        </div>

                                        <div class="col-md-3">
                                            <label for="gender" class="form-label">Gender <span class="text-crimson">*</span></label>
                                            <select class="form-select" id="gender" name="gender" required>
                                                <option value="">Select</option>
                                                <?php foreach ($allowedGenders as $genderOption): ?>
                                                    <option value="<?= e($genderOption) ?>" <?= $formData['gender'] === $genderOption ? 'selected' : '' ?>>
                                                        <?= e($genderOption) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <div class="invalid-feedback">Select gender.</div>
                                        </div>

                                        <div class="col-md-6">
                                            <label for="email" class="form-label">Email Address <span class="text-crimson">*</span></label>
                                            <input type="email" class="form-control" id="email" name="email" value="<?= e($formData['email']) ?>" placeholder="student@example.com" required>
                                            <div class="invalid-feedback">Enter a valid email address.</div>
                                        </div>

                                        <div class="col-md-6">
                                            <label for="mobile" class="form-label">Mobile Number <span class="text-crimson">*</span></label>
                                            <input type="tel" class="form-control font-mono-tabular" id="mobile" name="mobile" value="<?= e($formData['mobile']) ?>" maxlength="10" placeholder="10-digit mobile number" required>
                                            <div class="invalid-feedback">Enter a valid 10-digit mobile number.</div>
                                        </div>

                                        <div class="col-12">
                                            <label for="address" class="form-label">Residential Address <span class="text-crimson">*</span></label>
                                            <textarea class="form-control" id="address" name="address" rows="2" placeholder="House/Flat No., Street, City, State, PIN Code" required><?= e($formData['address']) ?></textarea>
                                            <div class="invalid-feedback">Please enter your residential address.</div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Section 2: Academic Information -->
                                <div class="form-section-block">
                                    <h2 class="form-section-title">2. Academic Information</h2>
                                    <p class="small text-secondary mb-3">Specify your Acropolis program, department, and prior qualification.</p>

                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label for="enrollment_no" class="form-label">Enrollment / Application No. <span class="text-crimson">*</span></label>
                                            <input type="text" class="form-control font-mono-tabular" id="enrollment_no" name="enrollment_no" value="<?= e($formData['enrollment_no']) ?>" placeholder="e.g., 0827CS241001" required>
                                            <div class="invalid-feedback">Enter your enrollment or application number.</div>
                                        </div>

                                        <div class="col-md-6">
                                            <label for="courseSelect" class="form-label">Course <span class="text-crimson">*</span></label>
                                            <select class="form-select" id="courseSelect" name="course" required>
                                                <option value="">Select Course</option>
                                                <?php foreach (array_keys($courseCatalog) as $courseKey): ?>
                                                    <option value="<?= e($courseKey) ?>" <?= $formData['course'] === $courseKey ? 'selected' : '' ?>>
                                                        <?= e($courseKey) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <div class="invalid-feedback">Please select a course.</div>
                                        </div>

                                        <div class="col-md-6">
                                            <label for="branchSelect" class="form-label">Branch / Department <span class="text-crimson">*</span></label>
                                            <select class="form-select" id="branchSelect" name="branch" data-selected="<?= e($formData['branch']) ?>" required>
                                                <option value="">Select Branch / Department</option>
                                                <?php foreach (getAllBranches() as $branchOption): ?>
                                                    <option value="<?= e($branchOption) ?>" <?= $formData['branch'] === $branchOption ? 'selected' : '' ?>>
                                                        <?= e($branchOption) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <div class="invalid-feedback">Please select your branch or department.</div>
                                        </div>

                                        <div class="col-md-6">
                                            <label for="academic_year" class="form-label">Academic Year <span class="text-crimson">*</span></label>
                                            <select class="form-select" id="academic_year" name="academic_year" required>
                                                <option value="">Select Academic Year</option>
                                                <?php foreach ($academicYears as $yearOption): ?>
                                                    <option value="<?= e($yearOption) ?>" <?= $formData['academic_year'] === $yearOption ? 'selected' : '' ?>>
                                                        <?= e($yearOption) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <div class="invalid-feedback">Please select your academic year.</div>
                                        </div>

                                        <div class="col-12">
                                            <label for="previous_qualification" class="form-label">Previous Qualification <span class="text-crimson">*</span></label>
                                            <input type="text" class="form-control" id="previous_qualification" name="previous_qualification" value="<?= e($formData['previous_qualification']) ?>" placeholder="e.g., 12th CBSE (PCM) - 86%, or B.Sc. Computer Science" required>
                                            <div class="invalid-feedback">Enter your previous qualification.</div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Section 3: Account Information -->
                                <div class="form-section-block">
                                    <h2 class="form-section-title">3. Account Credentials</h2>
                                    <p class="small text-secondary mb-3">Choose a username and secure password for future portal sign-in.</p>

                                    <div class="row g-3">
                                        <div class="col-12">
                                            <label for="username" class="form-label">Portal Username <span class="text-crimson">*</span></label>
                                            <input type="text" class="form-control font-mono-tabular" id="username" name="username" value="<?= e($formData['username']) ?>" placeholder="4–30 characters (letters, numbers, _, ., -)" required>
                                            <div class="invalid-feedback">Username must be 4–30 valid characters.</div>
                                        </div>

                                        <div class="col-md-6">
                                            <label for="password" class="form-label">Password <span class="text-crimson">*</span></label>
                                            <div class="password-wrapper">
                                                <input type="password" class="form-control" id="password" name="password" minlength="8" placeholder="Minimum 8 characters" required>
                                                <button type="button" class="password-toggle-btn" data-toggle-password="password" aria-label="Show password">
                                                    <i class="bi bi-eye"></i>
                                                </button>
                                            </div>
                                            <div class="password-strength-track">
                                                <div class="password-strength-bar" id="passwordStrengthBar"></div>
                                            </div>
                                            <div class="small text-secondary mt-1" id="passwordStrengthText">Enter at least 8 characters</div>
                                            <div class="invalid-feedback">Password must be at least 8 characters.</div>
                                        </div>

                                        <div class="col-md-6">
                                            <label for="confirm_password" class="form-label">Confirm Password <span class="text-crimson">*</span></label>
                                            <div class="password-wrapper">
                                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" minlength="8" placeholder="Re-enter password" required>
                                                <button type="button" class="password-toggle-btn" data-toggle-password="confirm_password" aria-label="Show confirm password">
                                                    <i class="bi bi-eye"></i>
                                                </button>
                                            </div>
                                            <div class="invalid-feedback">Passwords do not match.</div>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 pt-2">
                                    <span class="small text-secondary">All fields marked <span class="text-crimson">*</span> are required.</span>
                                    <button type="submit" class="btn btn-acro-navy btn-lg px-4">
                                        <i class="bi bi-check2-circle me-2"></i>Submit Registration
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
    window.ACROPOLIS_COURSE_MAP = <?= json_encode($courseCatalog, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
