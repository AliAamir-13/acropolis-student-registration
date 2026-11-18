<?php
/**
 * Reusable Footer Component & Scripts
 */
?>
<footer class="acro-footer" id="contact">
    <div class="container-xl">
        <div class="row g-4 pb-4 border-bottom border-light border-opacity-10">
            <div class="col-lg-5">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <span class="acro-crest" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M16 3L28 8.5V16.5C28 23.2 22.8 28.4 16 30C9.2 28.4 4 23.2 4 16.5V8.5L16 3Z" fill="rgba(212,160,23,0.16)" stroke="#D4A017" stroke-width="1.75"/>
                            <path d="M16 9L22 22H19.3L18.1 19H13.9L12.7 22H10L16 9ZM14.7 16.8H17.3L16 13.2L14.7 16.8Z" fill="#FFFFFF"/>
                        </svg>
                    </span>
                    <span class="fw-bold text-white fs-5 font-display"><?= e(INSTITUTE_NAME) ?></span>
                </div>
                <p class="footer-muted mb-3" style="max-width: 44ch;">
                    Student Registration Portal for prospective and enrolled students at Acropolis Institute of Technology and Research, Indore.
                </p>
                <div class="footer-contact-list">
                    <div><i class="bi bi-geo-alt me-2 text-gold"></i><?= e(INSTITUTE_ADDRESS) ?></div>
                    <div><i class="bi bi-envelope me-2 text-gold"></i><?= e(PORTAL_EMAIL) ?></div>
                </div>
            </div>

            <div class="col-6 col-lg-2 offset-lg-1">
                <h3 class="footer-heading">Portal</h3>
                <ul class="footer-links">
                    <li><a href="<?= e(url('index.php')) ?>">Home</a></li>
                    <li><a href="<?= e(url('index.php#about')) ?>">About Portal</a></li>
                    <li><a href="<?= e(url('index.php#process')) ?>">Registration Steps</a></li>
                    <li><a href="<?= e(url('index.php#courses')) ?>">Available Courses</a></li>
                </ul>
            </div>

            <div class="col-6 col-lg-2">
                <h3 class="footer-heading">Student Access</h3>
                <ul class="footer-links">
                    <li><a href="<?= e(url('register.php')) ?>">New Registration</a></li>
                    <li><a href="<?= e(url('auth/student-login.php')) ?>">Student Login</a></li>
                    <li><a href="<?= e(url('forgot-password.php')) ?>">Reset Password</a></li>
                    <li><a href="<?= e(url('student/dashboard.php')) ?>">Student Dashboard</a></li>
                </ul>
            </div>

            <div class="col-12 col-lg-2">
                <h3 class="footer-heading">Administration</h3>
                <ul class="footer-links">
                    <li><a href="<?= e(url('auth/admin-login.php')) ?>">Admin Login</a></li>
                    <li><a href="<?= e(url('admin/dashboard.php')) ?>">Admin Dashboard</a></li>
                </ul>
            </div>
        </div>

        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 pt-3 footer-bottom">
            <span>&copy; <?= date('Y') ?> <?= e(INSTITUTE_NAME) ?>, Indore. Student Registration Portal.</span>
            <span>Bypass Road, Manglia Square, Indore (M.P.)</span>
        </div>
    </div>
</footer>

<!-- Bootstrap 5 Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<!-- Portal Interaction & Validation Scripts -->
<script src="<?= e(asset('js/main.js')) ?>"></script>
</body>
</html>
