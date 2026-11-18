<?php
/**
 * Public Landing Page - Acropolis Student Registration Portal
 */

declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

$pageTitle = 'Welcome to Acropolis';
$pageDescription = 'Online Student Registration Portal for Acropolis Institute of Technology and Research, Indore, Madhya Pradesh.';
$solidNav = false; // Overlay frosted glass navbar on campus hero
$courseCatalog = getCourseCatalog();
$flash = getFlash();

require __DIR__ . '/includes/header.php';
?>

<!-- Hero Section featuring Acropolis Institute Campus Photograph -->
<section class="campus-hero">
    <div class="container-xl position-relative">
        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show mb-4" role="alert">
                <?= e($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="row align-items-center g-5">
            <div class="col-lg-7 fade-up">
                <p class="hero-kicker"><?= e(INSTITUTE_NAME) ?> · Indore, M.P.</p>
                <h1 class="hero-title">Welcome to Acropolis</h1>
                <p class="hero-subtitle">Student Registration Portal</p>
                <p class="hero-lead">
                    Submit your academic and personal enrollment records online, monitor registration verification status, and manage your student profile from one centralized institutional portal.
                </p>

                <div class="d-flex flex-wrap gap-3">
                    <a href="<?= e(url('register.php')) ?>" class="btn btn-acro-gold btn-lg px-4">
                        <i class="bi bi-person-plus me-2"></i>Register Now
                    </a>
                    <a href="<?= e(url('auth/student-login.php')) ?>" class="btn btn-acro-glass btn-lg px-4">
                        <i class="bi bi-box-arrow-in-right me-2"></i>Student Login
                    </a>
                </div>
            </div>

            <div class="col-lg-5 fade-up">
                <div class="hero-glass-panel">
                    <h2 class="h5 fw-bold text-white mb-1">Portal Access Directory</h2>
                    <p class="small text-white-50 mb-3">Direct entry points for applicants, enrolled students, and portal administrators.</p>

                    <div class="hero-glass-item">
                        <div class="hero-glass-icon"><i class="bi bi-journal-check"></i></div>
                        <div>
                            <div class="fw-semibold text-white">New Student Registration</div>
                            <div class="small text-white-50">Complete personal, academic, and portal account setup in one guided form.</div>
                        </div>
                    </div>

                    <div class="hero-glass-item">
                        <div class="hero-glass-icon"><i class="bi bi-person-badge"></i></div>
                        <div>
                            <div class="fw-semibold text-white">Student Dashboard</div>
                            <div class="small text-white-50">Check live registration status, review submitted details, or update contact records.</div>
                        </div>
                    </div>

                    <div class="hero-glass-item">
                        <div class="hero-glass-icon"><i class="bi bi-shield-lock"></i></div>
                        <div>
                            <div class="fw-semibold text-white">Administrative Review</div>
                            <div class="small text-white-50">
                                Authorized staff can <a href="<?= e(url('auth/admin-login.php')) ?>" class="text-gold text-decoration-underline">sign in to the Admin Console</a> to verify records.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- About the Portal Section -->
<section class="section-pad bg-white" id="about">
    <div class="container-xl">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <div class="campus-showcase-frame">
                    <img src="<?= e(asset('images/acropolis-campus.jpg')) ?>" alt="Acropolis Institute of Technology and Research Campus, Indore">
                </div>
            </div>
            <div class="col-lg-6">
                <p class="section-eyebrow">About the Portal</p>
                <h2 class="section-title">Streamlined Digital Registration for Acropolis Indore</h2>
                <p class="text-secondary mb-3">
                    The Acropolis Student Registration Portal provides a structured online workflow for students joining or continuing programs at Acropolis Institute of Technology and Research, Manglia Square, Indore.
                </p>
                <p class="text-secondary mb-4">
                    By unifying personal details, academic department records, and account credentials into a MySQL-backed portal, students can review their application status anytime while administrative staff maintain accurate institutional records.
                </p>
                <div class="row g-3">
                    <div class="col-sm-6">
                        <div class="p-3 rounded-3 border bg-light bg-opacity-50 h-100">
                            <div class="fw-bold text-navy mb-1"><i class="bi bi-check2-circle text-crimson me-2"></i>Structured Intake</div>
                            <div class="small text-secondary">Validated personal, academic, and credential fields prevent incomplete submissions.</div>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="p-3 rounded-3 border bg-light bg-opacity-50 h-100">
                            <div class="fw-bold text-navy mb-1"><i class="bi bi-lock text-crimson me-2"></i>Protected Accounts</div>
                            <div class="small text-secondary">Encrypted password hashing, session verification, and CSRF safeguards on every form.</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Registration Process Section -->
<section class="section-pad" id="process">
    <div class="container-xl">
        <div class="mb-5">
            <p class="section-eyebrow">Registration Process</p>
            <h2 class="section-title">Four Steps to Complete Your Registration</h2>
            <p class="section-lead">Follow this straightforward sequence to create your student record and monitor verification from your dashboard.</p>
        </div>

        <div class="row g-4">
            <div class="col-md-6 col-lg-3">
                <div class="acro-card">
                    <span class="process-step-num">01</span>
                    <h3 class="h5 fw-bold text-navy mb-2">Personal Details</h3>
                    <p class="text-secondary small mb-0">Enter your legal name, date of birth, gender, verified email address, mobile number, and residential address.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="acro-card">
                    <span class="process-step-num">02</span>
                    <h3 class="h5 fw-bold text-navy mb-2">Academic Record</h3>
                    <p class="text-secondary small mb-0">Provide your enrollment or application number, degree program, department branch, academic year, and prior qualification.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="acro-card">
                    <span class="process-step-num">03</span>
                    <h3 class="h5 fw-bold text-navy mb-2">Portal Credentials</h3>
                    <p class="text-secondary small mb-0">Create a unique portal username and strong password to protect your personal registration dashboard.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="acro-card">
                    <span class="process-step-num">04</span>
                    <h3 class="h5 fw-bold text-navy mb-2">Verification &amp; Access</h3>
                    <p class="text-secondary small mb-0">Sign in immediately to view your registration status and update contact information whenever required.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Available Courses Section -->
<section class="section-pad bg-white" id="courses">
    <div class="container-xl">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-5">
            <div>
                <p class="section-eyebrow">Academic Programs</p>
                <h2 class="section-title mb-2">Available Courses &amp; Departments</h2>
                <p class="section-lead mb-0">Select any of the following undergraduate, postgraduate, or diploma streams during online registration.</p>
            </div>
            <a href="<?= e(url('register.php')) ?>" class="btn btn-acro-navy">Proceed to Registration</a>
        </div>

        <div class="row g-4">
            <?php foreach ($courseCatalog as $courseName => $branches): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="acro-card">
                        <div class="course-card-code"><?= e($courseName) ?></div>
                        <h3 class="h5 fw-bold text-navy mb-3"><?= e($courseName) ?> Programs</h3>
                        <ul class="list-unstyled mb-0 d-flex flex-column gap-2">
                            <?php foreach ($branches as $branch): ?>
                                <li class="small text-secondary d-flex align-items-start gap-2">
                                    <i class="bi bi-dot text-gold fs-5 lh-1"></i>
                                    <span><?= e($branch) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Portal Features / Benefits Section -->
<section class="section-pad" id="features">
    <div class="container-xl">
        <div class="mb-5">
            <p class="section-eyebrow">Portal Capabilities</p>
            <h2 class="section-title">Designed for Accuracy, Security, and Clarity</h2>
            <p class="section-lead">Built with Core PHP, PDO prepared statements, and MySQL to deliver reliable student and administrative workflows.</p>
        </div>

        <div class="row g-4">
            <div class="col-md-6 col-lg-4">
                <div class="acro-card">
                    <div class="fs-4 text-navy mb-3"><i class="bi bi-shield-check"></i></div>
                    <h3 class="h5 fw-bold text-navy mb-2">Duplicate Prevention</h3>
                    <p class="text-secondary small mb-0">Unique constraints across email addresses, usernames, and enrollment numbers prevent accidental duplicate student profiles.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="acro-card">
                    <div class="fs-4 text-navy mb-3"><i class="bi bi-sliders"></i></div>
                    <h3 class="h5 fw-bold text-navy mb-2">Self-Service Profile Control</h3>
                    <p class="text-secondary small mb-0">Registered students can update personal contact details, academic year, and account passwords directly from their dashboard.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="acro-card">
                    <div class="fs-4 text-navy mb-3"><i class="bi bi-search"></i></div>
                    <h3 class="h5 fw-bold text-navy mb-2">Administrative Oversight</h3>
                    <p class="text-secondary small mb-0">Administrators can search records, filter by course and department, update verification statuses, and manage student entries.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
