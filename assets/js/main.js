/**
 * Acropolis Student Registration Portal - Client-Side Interactions & Validation
 * Vanilla JavaScript (ES6+)
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Sticky Navbar Scroll State
    const navbar = document.getElementById('mainNavbar');
    if (navbar && navbar.classList.contains('acro-navbar-overlay')) {
        const updateNavbarScroll = () => {
            if (window.scrollY > 36) {
                navbar.classList.add('is-scrolled');
            } else {
                navbar.classList.remove('is-scrolled');
            }
        };
        updateNavbarScroll();
        window.addEventListener('scroll', updateNavbarScroll, { passive: true });
    }

    // 2. Mobile Navigation Drawer Toggle
    const navToggleBtn = document.getElementById('navToggleBtn');
    const navLinks = document.getElementById('acroNavLinks');
    if (navToggleBtn && navLinks) {
        navToggleBtn.addEventListener('click', () => {
            const isOpen = navLinks.classList.toggle('is-open');
            navToggleBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });

        navLinks.querySelectorAll('a').forEach((link) => {
            link.addEventListener('click', () => {
                navLinks.classList.remove('is-open');
                navToggleBtn.setAttribute('aria-expanded', 'false');
            });
        });
    }

    // 3. Password Show / Hide Toggle Buttons
    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-toggle-password');
            const input = document.getElementById(targetId);
            if (!input) return;

            const icon = btn.querySelector('i');
            if (input.type === 'password') {
                input.type = 'text';
                btn.setAttribute('aria-label', 'Hide password');
                if (icon) {
                    icon.classList.remove('bi-eye');
                    icon.classList.add('bi-eye-slash');
                }
            } else {
                input.type = 'password';
                btn.setAttribute('aria-label', 'Show password');
                if (icon) {
                    icon.classList.remove('bi-eye-slash');
                    icon.classList.add('bi-eye');
                }
            }
        });
    });

    // 4. Dynamic Course -> Branch Filtering (on Registration & Edit forms)
    const courseSelect = document.getElementById('courseSelect');
    const branchSelect = document.getElementById('branchSelect');
    if (courseSelect && branchSelect && window.ACROPOLIS_COURSE_MAP) {
        const populateBranches = (selectedCourse, preservedBranch = '') => {
            const branches = window.ACROPOLIS_COURSE_MAP[selectedCourse] || [];
            branchSelect.innerHTML = '<option value="">Select Branch / Department</option>';

            if (branches.length === 0) {
                Object.values(window.ACROPOLIS_COURSE_MAP).flat().forEach((b) => {
                    const opt = document.createElement('option');
                    opt.value = b;
                    opt.textContent = b;
                    if (b === preservedBranch) opt.selected = true;
                    branchSelect.appendChild(opt);
                });
                return;
            }

            branches.forEach((branch) => {
                const opt = document.createElement('option');
                opt.value = branch;
                opt.textContent = branch;
                if (branch === preservedBranch) opt.selected = true;
                branchSelect.appendChild(opt);
            });
        };

        const initialBranch = branchSelect.getAttribute('data-selected') || branchSelect.value;
        if (courseSelect.value) {
            populateBranches(courseSelect.value, initialBranch);
        }

        courseSelect.addEventListener('change', () => {
            populateBranches(courseSelect.value, '');
        });
    }

    // 5. Password Strength Indicator
    const passwordInput = document.getElementById('password');
    const strengthBar = document.getElementById('passwordStrengthBar');
    const strengthText = document.getElementById('passwordStrengthText');
    if (passwordInput && strengthBar && strengthText) {
        passwordInput.addEventListener('input', () => {
            const val = passwordInput.value;
            let score = 0;
            if (val.length >= 8) score++;
            if (/[A-Z]/.test(val)) score++;
            if (/[a-z]/.test(val)) score++;
            if (/[0-9]/.test(val)) score++;
            if (/[^A-Za-z0-9]/.test(val)) score++;

            const stages = [
                { width: '0%', color: '#e2e8f0', label: 'Enter at least 8 characters' },
                { width: '25%', color: '#dc2626', label: 'Weak password' },
                { width: '50%', color: '#d97706', label: 'Fair password' },
                { width: '75%', color: '#0284c7', label: 'Good password' },
                { width: '100%', color: '#16a34a', label: 'Strong password' },
            ];

            const stage = val.length === 0 ? stages[0] : stages[Math.min(4, Math.max(1, score - 1))];
            strengthBar.style.width = stage.width;
            strengthBar.style.backgroundColor = stage.color;
            strengthText.textContent = stage.label;
        });
    }

    // 6. Client-Side Validation for Registration, Login, and Password Forms
    const registrationForm = document.getElementById('studentRegistrationForm');
    if (registrationForm) {
        const setFieldValidity = (el, isValid, message = '') => {
            const feedback = el.closest('.col-md-6, .col-md-4, .col-12, .mb-3')?.querySelector('.invalid-feedback');
            if (isValid) {
                el.classList.remove('is-invalid');
                el.classList.add('is-valid');
            } else {
                el.classList.remove('is-valid');
                el.classList.add('is-invalid');
                if (feedback && message) {
                    feedback.textContent = message;
                }
            }
            return isValid;
        };

        registrationForm.addEventListener('submit', (event) => {
            let valid = true;

            const requiredFields = registrationForm.querySelectorAll('[required]');
            requiredFields.forEach((field) => {
                if (!field.value.trim()) {
                    valid = setFieldValidity(field, false, 'This field is required.') && valid;
                } else {
                    setFieldValidity(field, true);
                }
            });

            const emailEl = document.getElementById('email');
            if (emailEl && emailEl.value.trim()) {
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                valid = setFieldValidity(emailEl, emailRegex.test(emailEl.value.trim()), 'Enter a valid email address.') && valid;
            }

            const mobileEl = document.getElementById('mobile');
            if (mobileEl && mobileEl.value.trim()) {
                const mobileRegex = /^[6-9]\d{9}$/;
                valid = setFieldValidity(mobileEl, mobileRegex.test(mobileEl.value.trim()), 'Enter a valid 10-digit Indian mobile number.') && valid;
            }

            const usernameEl = document.getElementById('username');
            if (usernameEl && usernameEl.value.trim()) {
                const userRegex = /^[A-Za-z0-9_.-]{4,30}$/;
                valid = setFieldValidity(usernameEl, userRegex.test(usernameEl.value.trim()), 'Username must be 4-30 characters (letters, numbers, _, ., -).') && valid;
            }

            const passEl = document.getElementById('password');
            const confirmEl = document.getElementById('confirm_password');
            if (passEl && passEl.value.length < 8) {
                valid = setFieldValidity(passEl, false, 'Password must be at least 8 characters.') && valid;
            }
            if (passEl && confirmEl) {
                if (confirmEl.value !== passEl.value || !confirmEl.value) {
                    valid = setFieldValidity(confirmEl, false, 'Passwords do not match.') && valid;
                } else if (passEl.value.length >= 8) {
                    setFieldValidity(confirmEl, true);
                }
            }

            if (!valid) {
                event.preventDefault();
                const firstInvalid = registrationForm.querySelector('.is-invalid');
                if (firstInvalid) {
                    firstInvalid.focus();
                }
            }
        });
    }

    // Generic confirm password validation for Change Password & Reset Password forms
    document.querySelectorAll('[data-validate-password-match]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const newPass = form.querySelector('[name="new_password"]');
            const confirmPass = form.querySelector('[name="confirm_password"]');
            if (!newPass || !confirmPass) return;

            let valid = true;
            if (newPass.value.length < 8) {
                newPass.classList.add('is-invalid');
                valid = false;
            } else {
                newPass.classList.remove('is-invalid');
            }

            if (confirmPass.value !== newPass.value) {
                confirmPass.classList.add('is-invalid');
                valid = false;
            } else {
                confirmPass.classList.remove('is-invalid');
            }

            if (!valid) {
                event.preventDefault();
            }
        });
    });

    // 7. Admin Delete Student Confirmation Modal
    const deleteModalEl = document.getElementById('deleteStudentModal');
    if (deleteModalEl) {
        const deleteStudentNameEl = document.getElementById('deleteStudentName');
        const deleteStudentIdInput = document.getElementById('deleteStudentIdInput');
        const deleteModal = new bootstrap.Modal(deleteModalEl);

        document.querySelectorAll('[data-delete-student-btn]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const studentId = btn.getAttribute('data-student-id');
                const studentName = btn.getAttribute('data-student-name');
                if (deleteStudentIdInput) deleteStudentIdInput.value = studentId || '';
                if (deleteStudentNameEl) deleteStudentNameEl.textContent = studentName || 'this student';
                deleteModal.show();
            });
        });
    }
});
