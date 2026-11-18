<?php
/**
 * Reusable HTML Document Header
 * Expects optional $pageTitle, $pageDescription, $bodyClass variables.
 */

if (!defined('APP_NAME')) {
    require_once dirname(__DIR__) . '/config/config.php';
}

$resolvedTitle = !empty($pageTitle)
    ? $pageTitle . ' | ' . APP_NAME
    : APP_NAME . ' — AITR Indore';

$resolvedDescription = !empty($pageDescription)
    ? $pageDescription
    : 'Official online Student Registration Portal for Acropolis Institute of Technology and Research, Indore, Madhya Pradesh.';

$resolvedBodyClass = !empty($bodyClass) ? $bodyClass : 'bg-canvas';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= e($resolvedDescription) ?>">
    <title><?= e($resolvedTitle) ?></title>

    <!-- Institutional Typography: Plus Jakarta Sans, DM Sans, JetBrains Mono -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700;1,9..40,400&family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3 & Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- Acropolis Design System -->
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body class="<?= e($resolvedBodyClass) ?>">
<?php
// Render reusable top navigation unless explicitly disabled
if (empty($hideNavbar)) {
    require __DIR__ . '/navbar.php';
}
?>
