<?php
/**
 * Reusable 3-Zone Top Navigation Bar
 * Adapts cleanly for Public, Student, and Admin contexts.
 */

$currentScript = str_replace('\\', '/', $_SERVER['PHP_SELF'] ?? '');
$isStudentLoggedIn = !empty($_SESSION['student_id']);
$isAdminLoggedIn = !empty($_SESSION['admin_id']);
$isLanding = empty($solidNav);
?>
<header class="acro-navbar <?= $isLanding ? 'acro-navbar-overlay' : 'acro-navbar-solid' ?>" id="mainNavbar">
    <div class="container-xl acro-nav-inner">
        <!-- Zone 1: Brand Mark -->
        <a href="<?= e(url('index.php')) ?>" class="acro-brand" aria-label="Acropolis Portal Home">
            <span class="acro-crest" aria-hidden="true">
                <svg width="28" height="28" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M16 3L28 8.5V16.5C28 23.2 22.8 28.4 16 30C9.2 28.4 4 23.2 4 16.5V8.5L16 3Z" fill="rgba(212,160,23,0.16)" stroke="#D4A017" stroke-width="1.75"/>
                    <path d="M16 9L22 22H19.3L18.1 19H13.9L12.7 22H10L16 9ZM14.7 16.8H17.3L16 13.2L14.7 16.8Z" fill="#FFFFFF"/>
                </svg>
            </span>
            <span class="acro-brand-text">Acropolis</span>
        </a>

        <!-- Mobile Menu Toggle -->
        <button class="acro-nav-toggle d-lg-none" type="button" id="navToggleBtn" aria-expanded="false" aria-controls="acroNavLinks" aria-label="Toggle navigation menu">
            <i class="bi bi-list"></i>
        </button>

        <!-- Zone 2: Concise Single-Line Navigation Links -->
        <nav class="acro-nav-links" id="acroNavLinks" aria-label="Primary navigation">
            <?php if ($isAdminLoggedIn && strpos($currentScript, '/admin/') !== false): ?>
                <a href="<?= e(url('admin/dashboard.php')) ?>" class="acro-nav-link <?= strpos($currentScript, 'admin/dashboard.php') !== false ? 'active' : '' ?>">Dashboard</a>
                <a href="<?= e(url('index.php')) ?>" class="acro-nav-link">Public Portal</a>
                <a href="<?= e(url('register.php')) ?>" class="acro-nav-link">New Student</a>
                <a href="<?= e(url('auth/logout.php')) ?>" class="acro-nav-link">Logout</a>
            <?php elseif ($isStudentLoggedIn && strpos($currentScript, '/student/') !== false): ?>
                <a href="<?= e(url('student/dashboard.php')) ?>" class="acro-nav-link <?= strpos($currentScript, 'student/dashboard.php') !== false ? 'active' : '' ?>">Overview</a>
                <a href="<?= e(url('student/edit-profile.php')) ?>" class="acro-nav-link <?= strpos($currentScript, 'edit-profile.php') !== false ? 'active' : '' ?>">Edit Profile</a>
                <a href="<?= e(url('student/change-password.php')) ?>" class="acro-nav-link <?= strpos($currentScript, 'change-password.php') !== false ? 'active' : '' ?>">Security</a>
                <a href="<?= e(url('index.php')) ?>" class="acro-nav-link">Home</a>
            <?php else: ?>
                <a href="<?= e(url('index.php')) ?>" class="acro-nav-link <?= basename($currentScript) === 'index.php' ? 'active' : '' ?>">Home</a>
                <a href="<?= e(url('index.php#about')) ?>" class="acro-nav-link">About</a>
                <a href="<?= e(url('index.php#courses')) ?>" class="acro-nav-link">Courses</a>
                <a href="<?= e(url('auth/student-login.php')) ?>" class="acro-nav-link <?= strpos($currentScript, 'student-login.php') !== false ? 'active' : '' ?>">Student Login</a>
                <a href="<?= e(url('auth/admin-login.php')) ?>" class="acro-nav-link <?= strpos($currentScript, 'admin-login.php') !== false ? 'active' : '' ?>">Admin</a>
            <?php endif; ?>

            <!-- Mobile-only primary CTA inside drawer -->
            <div class="d-lg-none mt-3 pt-3 border-top border-light border-opacity-10">
                <?php if ($isAdminLoggedIn): ?>
                    <a href="<?= e(url('auth/logout.php')) ?>" class="btn btn-acro-gold w-100">Sign Out</a>
                <?php elseif ($isStudentLoggedIn): ?>
                    <a href="<?= e(url('auth/logout.php')) ?>" class="btn btn-acro-gold w-100">Sign Out</a>
                <?php else: ?>
                    <a href="<?= e(url('register.php')) ?>" class="btn btn-acro-gold w-100">Register Now</a>
                <?php endif; ?>
            </div>
        </nav>

        <!-- Zone 3: Single Primary Action -->
        <div class="acro-nav-cta d-none d-lg-flex">
            <?php if ($isAdminLoggedIn && strpos($currentScript, '/admin/') !== false): ?>
                <a href="<?= e(url('auth/logout.php')) ?>" class="btn btn-acro-outline-light btn-sm-nav">
                    <i class="bi bi-box-arrow-right me-1"></i>Logout
                </a>
            <?php elseif ($isStudentLoggedIn && strpos($currentScript, '/student/') !== false): ?>
                <a href="<?= e(url('auth/logout.php')) ?>" class="btn btn-acro-outline-light btn-sm-nav">
                    <i class="bi bi-box-arrow-right me-1"></i>Logout
                </a>
            <?php elseif ($isAdminLoggedIn): ?>
                <a href="<?= e(url('admin/dashboard.php')) ?>" class="btn btn-acro-gold btn-sm-nav">Admin Console</a>
            <?php elseif ($isStudentLoggedIn): ?>
                <a href="<?= e(url('student/dashboard.php')) ?>" class="btn btn-acro-gold btn-sm-nav">Student Portal</a>
            <?php else: ?>
                <a href="<?= e(url('register.php')) ?>" class="btn btn-acro-gold btn-sm-nav">Register Now</a>
            <?php endif; ?>
        </div>
    </div>
</header>
