<?php
/**
 * Core Application Configuration, Session Security, CSRF & Domain Helpers
 * Acropolis Institute of Technology and Research, Indore
 */

declare(strict_types=1);

// Application identity constants
define('APP_NAME', 'Acropolis Student Registration Portal');
define('APP_SHORT_NAME', 'Acropolis');
define('INSTITUTE_NAME', 'Acropolis Institute of Technology and Research');
define('INSTITUTE_LOCATION', 'Indore, Madhya Pradesh, India');
define('INSTITUTE_ADDRESS', 'Bypass Road, Manglia Square, Indore, Madhya Pradesh 453771');
define('PORTAL_EMAIL', 'admissions.portal@acropolis.in');

// MySQL Database Configuration (XAMPP defaults)
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'acropolis_registration');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Remember-me cookie configuration
define('REMEMBER_COOKIE_NAME', 'acropolis_student_remember');
define('REMEMBER_COOKIE_DAYS', 14);

// Auto-detect BASE_URL relative to document root for seamless XAMPP deployment
if (!defined('BASE_URL')) {
    $docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
    $appRoot = realpath(dirname(__DIR__)) ?: '';
    $docRootNorm = str_replace('\\', '/', $docRoot);
    $appRootNorm = str_replace('\\', '/', $appRoot);

    $basePath = '';
    if ($docRootNorm !== '' && strpos($appRootNorm, $docRootNorm) === 0) {
        $basePath = substr($appRootNorm, strlen($docRootNorm));
    }
    $basePath = '/' . trim($basePath, '/');
    if ($basePath === '/') {
        $basePath = '';
    }
    define('BASE_URL', $basePath);
}

// Start secure PHP session
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);

    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => BASE_URL !== '' ? BASE_URL : '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

/**
 * Build an application URL relative to BASE_URL.
 */
function url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    return ($clean === '') ? (BASE_URL !== '' ? BASE_URL . '/' : '/') : (BASE_URL . '/' . $clean);
}

/**
 * Build an asset URL inside /assets/.
 */
function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

/**
 * Escape HTML output safely to prevent XSS.
 */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Trim and normalize incoming user input.
 */
function cleanInput(?string $value): string
{
    return trim((string)$value);
}

/**
 * Redirect cleanly and terminate script execution.
 */
function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

/**
 * Generate or return the active CSRF token.
 */
function generateCsrfToken(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Render a hidden CSRF input field for HTML forms.
 */
function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(generateCsrfToken()) . '">';
}

/**
 * Verify submitted CSRF token in constant time.
 */
function verifyCsrfToken(?string $submittedToken): bool
{
    if (empty($_SESSION['csrf_token']) || empty($submittedToken)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $submittedToken);
}

/**
 * Store a one-time flash notification in the session.
 */
function setFlash(string $type, string $message): void
{
    $_SESSION['flash_message'] = [
        'type'    => $type, // success | danger | warning | info
        'message' => $message,
    ];
}

/**
 * Retrieve and clear the current flash notification.
 */
function getFlash(): ?array
{
    if (empty($_SESSION['flash_message'])) {
        return null;
    }
    $flash = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);
    return $flash;
}

/**
 * Authoritative list of courses and departments offered for portal registration.
 */
function getCourseCatalog(): array
{
    return [
        'B.Tech' => [
            'Computer Science & Engineering (CSE)',
            'CSE - Artificial Intelligence & Machine Learning',
            'CSE - Data Science',
            'Information Technology (IT)',
            'Electronics & Communication Engineering (ECE)',
            'Mechanical Engineering (ME)',
            'Civil Engineering (CE)',
        ],
        'M.Tech' => [
            'Computer Science & Engineering',
            'Structural Engineering',
            'VLSI & Embedded Systems',
        ],
        'MCA' => [
            'Master of Computer Applications',
        ],
        'MBA' => [
            'Master of Business Administration',
            'MBA - Marketing & Finance',
            'MBA - Human Resource & Operations',
        ],
        'Diploma' => [
            'Computer Science & Engineering (Diploma)',
            'Mechanical Engineering (Diploma)',
            'Civil Engineering (Diploma)',
        ],
    ];
}

/**
 * Flat list of all unique branch/department options.
 */
function getAllBranches(): array
{
    $branches = [];
    foreach (getCourseCatalog() as $courseBranches) {
        foreach ($courseBranches as $branch) {
            if (!in_array($branch, $branches, true)) {
                $branches[] = $branch;
            }
        }
    }
    return $branches;
}

/**
 * Academic year options.
 */
function getAcademicYears(): array
{
    return [
        '2025-2026 (First Year)',
        '2025-2026 (Second Year)',
        '2025-2026 (Third Year)',
        '2025-2026 (Final Year)',
        '2026-2027 (First Year)',
        '2026-2027 (Lateral Entry)',
    ];
}

/**
 * Allowed registration status values.
 */
function getRegistrationStatuses(): array
{
    return [
        'Pending',
        'Under Review',
        'Verified',
        'Approved',
        'Rejected',
    ];
}

/**
 * Clear the remember-me cookie cleanly.
 */
function clearRememberCookie(): void
{
    if (isset($_COOKIE[REMEMBER_COOKIE_NAME])) {
        setcookie(REMEMBER_COOKIE_NAME, '', [
            'expires'  => time() - 3600,
            'path'     => BASE_URL !== '' ? BASE_URL : '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        unset($_COOKIE[REMEMBER_COOKIE_NAME]);
    }
}

/**
 * Attempt automatic student login via persistent remember-me cookie.
 */
function attemptStudentRememberMe(PDO $pdo): void
{
    if (!empty($_SESSION['student_id']) || empty($_COOKIE[REMEMBER_COOKIE_NAME])) {
        return;
    }

    $rawCookie = (string)$_COOKIE[REMEMBER_COOKIE_NAME];
    $parts = explode(':', $rawCookie, 2);
    if (count($parts) !== 2 || !ctype_digit($parts[0]) || $parts[1] === '') {
        clearRememberCookie();
        return;
    }

    $studentId = (int)$parts[0];
    $tokenHash = hash('sha256', $parts[1]);

    $stmt = $pdo->prepare('SELECT id, full_name, username, email, remember_token_hash FROM students WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $studentId]);
    $student = $stmt->fetch();

    if ($student && !empty($student['remember_token_hash']) && hash_equals($student['remember_token_hash'], $tokenHash)) {
        session_regenerate_id(true);
        $_SESSION['student_id'] = (int)$student['id'];
        $_SESSION['student_name'] = $student['full_name'];
        $_SESSION['student_username'] = $student['username'];
    } else {
        clearRememberCookie();
    }
}

/**
 * Ensure the current visitor is an authenticated student; return student record.
 */
function requireStudentLogin(PDO $pdo): array
{
    attemptStudentRememberMe($pdo);

    if (empty($_SESSION['student_id'])) {
        setFlash('warning', 'Please sign in to access your student portal dashboard.');
        redirect('auth/student-login.php');
    }

    $stmt = $pdo->prepare('SELECT * FROM students WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => (int)$_SESSION['student_id']]);
    $student = $stmt->fetch();

    if (!$student) {
        unset($_SESSION['student_id'], $_SESSION['student_name'], $_SESSION['student_username']);
        clearRememberCookie();
        setFlash('danger', 'Your student account session could not be verified. Please sign in again.');
        redirect('auth/student-login.php');
    }

    return $student;
}

/**
 * Ensure the current visitor is an authenticated administrator; return admin record.
 */
function requireAdminLogin(PDO $pdo): array
{
    if (empty($_SESSION['admin_id'])) {
        setFlash('warning', 'Administrator authentication is required to access that page.');
        redirect('auth/admin-login.php');
    }

    $stmt = $pdo->prepare('SELECT id, full_name, username, email, role, last_login_at, created_at FROM admins WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => (int)$_SESSION['admin_id']]);
    $admin = $stmt->fetch();

    if (!$admin) {
        unset($_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['admin_username']);
        setFlash('danger', 'Administrator session expired. Please sign in again.');
        redirect('auth/admin-login.php');
    }

    return $admin;
}

/**
 * Map registration status to clean semantic CSS class suffix.
 */
function getStatusClass(string $status): string
{
    return match ($status) {
        'Approved'     => 'status-approved',
        'Verified'     => 'status-verified',
        'Under Review' => 'status-review',
        'Rejected'     => 'status-rejected',
        default        => 'status-pending',
    };
}
