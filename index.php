<?php
require_once 'includes/auth.php';
requireLogin();
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

// Get statistics
$stats = [];
$stats['students'] = $db->query("SELECT COUNT(*) FROM students")->fetchColumn();
$stats['subjects'] = $db->query("SELECT COUNT(*) FROM subjects")->fetchColumn();
$stats['sections'] = $db->query("SELECT COUNT(*) FROM sections")->fetchColumn();
$stats['today_attendance'] = $db->query("SELECT COUNT(*) FROM attendance WHERE attendance_date = CURDATE()")->fetchColumn();
$stats['total_attendance'] = $db->query("SELECT COUNT(*) FROM attendance")->fetchColumn();

// Get recent attendance records
$recent_query = "SELECT a.*, s.first_name, s.last_name, s.student_id, sub.subject_name, sec.section_name 
                 FROM attendance a
                 JOIN students s ON a.student_id = s.id
                 JOIN subjects sub ON a.subject_id = sub.id
                 JOIN sections sec ON a.section_id = sec.id
                 ORDER BY a.attendance_date DESC
                 LIMIT 10";
$recent = $db->query($recent_query)->fetchAll();

include 'includes/header.php';
?>

<div class="page-header">
    <h1>Dashboard</h1>
    <p>Welcome back, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</p>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <i class="fas fa-users"></i>
        <h3><?php echo $stats['students']; ?></h3>
        <p>Total Students</p>
    </div>
    <div class="stat-card">
        <i class="fas fa-book"></i>
        <h3><?php echo $stats['subjects']; ?></h3>
        <p>Subjects</p>
    </div>
    <div class="stat-card">
        <i class="fas fa-chalkboard"></i>
        <h3><?php echo $stats['sections']; ?></h3>
        <p>Sections</p>
    </div>
    <div class="stat-card">
        <i class="fas fa-calendar-check"></i>
        <h3><?php echo $stats['today_attendance']; ?></h3>
        <p>Today's Records</p>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-clock"></i> Recent Attendance Records</h2>
        <a href="attendance/view.php" class="btn btn-primary btn-sm">View All</a>
    </div>
    <?php if (count($recent) > 0): ?>
    <table class="data-table">
        <thead>
            <tr>
                <th>Date</th>
                <th>Student</th>
                <th>Subject</th>
                <th>Section</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($recent as $record): ?>
            <tr>
                <td><?php echo date('M d, Y', strtotime($record['attendance_date'])); ?></td>
                <td><?php echo htmlspecialchars($record['first_name'] . ' ' . $record['last_name']); ?></td>
                <td><?php echo htmlspecialchars($record['subject_name']); ?></td>
                <td><?php echo htmlspecialchars($record['section_name']); ?></td>
                <td><span class="status-badge status-<?php echo strtolower($record['status']); ?>"><?php echo $record['status']; ?></span></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
    <p style="text-align: center; padding: 40px;">No attendance records yet.</p>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>