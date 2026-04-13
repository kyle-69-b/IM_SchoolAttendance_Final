<?php
if (!isset($skip_auth)) {
    require_once __DIR__ . '/auth.php';
    if (basename($_SERVER['PHP_SELF']) != 'login.php') {
        requireLogin();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>School Attendance System</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="app-container">
        <?php if (isset($_SESSION['user_id']) && basename($_SERVER['PHP_SELF']) != 'login.php'): ?>
        <nav class="sidebar">
            <div class="sidebar-header">
                <h2><i class="fas fa-graduation-cap"></i> Attendance</h2>
                <p>Monitoring System</p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="../index.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li class="menu-divider">Management</li>
                <li><a href="../students/"><i class="fas fa-users"></i> Students</a></li>
                <li><a href="../subjects/"><i class="fas fa-book"></i> Subjects</a></li>
                <li><a href="../sections/"><i class="fas fa-chalkboard"></i> Sections</a></li>
                <li class="menu-divider">Attendance</li>
                <li><a href="../attendance/mark.php"><i class="fas fa-check-circle"></i> Mark Attendance</a></li>
                <li><a href="../attendance/view.php"><i class="fas fa-eye"></i> View Records</a></li>
                <li><a href="../attendance/reports.php"><i class="fas fa-chart-bar"></i> Reports</a></li>
                <li class="menu-divider"></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
            <div class="sidebar-footer">
                <small>Logged in as <strong><?php echo htmlspecialchars($_SESSION['full_name'] ?? ''); ?></strong></small>
            </div>
        </nav>
        <?php endif; ?>
        
        <main class="main-content">
            <div class="content-wrapper">
                <?php 
                $flash = getFlashMessage();
                if ($flash): 
                ?>
                <div class="alert alert-<?php echo $flash['type']; ?>">
                    <i class="fas <?php echo $flash['type'] == 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                    <?php echo htmlspecialchars($flash['message']); ?>
                </div>
                <?php endif; ?>