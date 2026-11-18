<?php
/**
 * Admin Delete Student Handler (POST + CSRF Only)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

requireAdminLogin($pdo);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/dashboard.php');
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlash('danger', 'Security verification failed. Record was not deleted.');
    redirect('admin/dashboard.php');
}

$studentId = filter_input(INPUT_POST, 'student_id', FILTER_VALIDATE_INT);
if (!$studentId || $studentId <= 0) {
    setFlash('danger', 'Invalid student record selected for deletion.');
    redirect('admin/dashboard.php');
}

$stmt = $pdo->prepare('SELECT full_name FROM students WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $studentId]);
$student = $stmt->fetch();

if (!$student) {
    setFlash('warning', 'Student record was not found or already deleted.');
    redirect('admin/dashboard.php');
}

$delStmt = $pdo->prepare('DELETE FROM students WHERE id = :id LIMIT 1');
$delStmt->execute([':id' => $studentId]);

setFlash('success', 'Student record for ' . $student['full_name'] . ' has been permanently deleted.');
redirect('admin/dashboard.php');
