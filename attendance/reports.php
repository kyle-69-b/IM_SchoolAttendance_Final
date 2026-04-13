<?php
require_once '../includes/auth.php';
requireLogin();
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Get summary statistics
$total_students = $db->query("SELECT COUNT(*) FROM students")->fetchColumn();
$total_attendance = $db->query("SELECT COUNT(*) FROM attendance")->fetchColumn();

// Get attendance summary by status
$status_summary = $db->query("SELECT status, COUNT(*) as count FROM attendance GROUP BY status")->fetchAll();

// Get monthly attendance trends
$monthly_trend = $db->query("SELECT DATE_FORMAT(attendance_date, '%Y-%m') as month, COUNT(*) as count 
                             FROM attendance 
                             GROUP BY month 
                             ORDER BY month DESC 
                             LIMIT 6")->fetchAll();

// Get top performing students (most present)
$top_students = $db->query("SELECT s.student_id, s.first_name, s.last_name, 
                            COUNT(CASE WHEN a.status = 'Present' THEN 1 END) as present_count,
                            COUNT(*) as total_count
                            FROM students s
                            JOIN attendance a ON s.id = a.student_id
                            GROUP BY s.id
                            ORDER BY present_count DESC
                            LIMIT 10")->fetchAll();

include '../includes/header.php';
?>

<div class="page-header">
    <h1><i class="fas fa-chart-bar"></i> Attendance Reports</h1>
    <p>View attendance analytics and statistics</p>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <i class="fas fa-users"></i>
        <h3><?php echo $total_students; ?></h3>
        <p>Total Students</p>
    </div>
    <div class="stat-card">
        <i class="fas fa-calendar-check"></i>
        <h3><?php echo $total_attendance; ?></h3>
        <p>Total Records</p>
    </div>
    <?php foreach ($status_summary as $status): ?>
    <div class="stat-card">
        <i class="fas <?php echo $status['status'] == 'Present' ? 'fa-check-circle' : ($status['status'] == 'Absent' ? 'fa-times-circle' : 'fa-clock'); ?>"></i>
        <h3><?php echo $status['count']; ?></h3>
        <p><?php echo $status['status']; ?></p>
    </div>
    <?php endforeach; ?>
</div>

<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-chart-line"></i> Monthly Attendance Trend</h2>
    </div>
    <?php if (count($monthly_trend) > 0): ?>
    <table class="data-table">
        <thead>
            <tr>
                <th>Month</th>
                <th>Total Attendance Records</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($monthly_trend as $trend): ?>
            <tr>
                <td><?php echo date('F Y', strtotime($trend['month'] . '-01')); ?></td>
                <td><?php echo $trend['count']; ?> records</td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
    <p style="text-align: center; padding: 40px;">No data available</p>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-trophy"></i> Top 10 Students (Most Presents)</h2>
    </div>
    <?php if (count($top_students) > 0): ?>
    <table class="data-table">
        <thead>
            <tr>
                <th>Student ID</th>
                <th>Student Name</th>
                <th>Present Count</th>
                <th>Attendance Rate</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($top_students as $student): ?>
            <tr>
                <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                <td><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></td>
                <td><?php echo $student['present_count']; ?> / <?php echo $student['total_count']; ?></td>
                <td><?php echo round(($student['present_count'] / $student['total_count']) * 100, 1); ?>%</td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
    <p style="text-align: center; padding: 40px;">No data available</p>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>