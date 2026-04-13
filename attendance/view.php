<?php
require_once '../includes/auth.php';
requireLogin();
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Get filter parameters
$section_filter = isset($_GET['section']) ? (int)$_GET['section'] : 0;
$subject_filter = isset($_GET['subject']) ? (int)$_GET['subject'] : 0;
$date_filter = isset($_GET['date']) ? $_GET['date'] : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

$sections = $db->query("SELECT * FROM sections ORDER BY section_name")->fetchAll();
$subjects = $db->query("SELECT * FROM subjects ORDER BY subject_name")->fetchAll();

// Build query
$query = "SELECT a.*, s.student_id, s.first_name, s.last_name, 
          sub.subject_name, sub.subject_code, sec.section_name
          FROM attendance a
          JOIN students s ON a.student_id = s.id
          JOIN subjects sub ON a.subject_id = sub.id
          JOIN sections sec ON a.section_id = sec.id
          WHERE 1=1";
$params = [];

if ($section_filter > 0) {
    $query .= " AND a.section_id = :section_id";
    $params[':section_id'] = $section_filter;
}
if ($subject_filter > 0) {
    $query .= " AND a.subject_id = :subject_id";
    $params[':subject_id'] = $subject_filter;
}
if ($date_filter) {
    $query .= " AND a.attendance_date = :attendance_date";
    $params[':attendance_date'] = $date_filter;
}
if ($status_filter) {
    $query .= " AND a.status = :status";
    $params[':status'] = $status_filter;
}

$query .= " ORDER BY a.attendance_date DESC, s.last_name ASC";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$records = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="page-header">
    <h1><i class="fas fa-eye"></i> View Attendance Records</h1>
    <p>Search and filter attendance history</p>
</div>

<div class="card">
    <form method="GET" action="">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
            <div class="form-group">
                <label>Section</label>
                <select name="section">
                    <option value="">All Sections</option>
                    <?php foreach ($sections as $section): ?>
                        <option value="<?php echo $section['id']; ?>" <?php echo $section_filter == $section['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($section['section_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Subject</label>
                <select name="subject">
                    <option value="">All Subjects</option>
                    <?php foreach ($subjects as $subject): ?>
                        <option value="<?php echo $subject['id']; ?>" <?php echo $subject_filter == $subject['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($subject['subject_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Date</label>
                <input type="date" name="date" value="<?php echo htmlspecialchars($date_filter); ?>">
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="status">
                    <option value="">All Status</option>
                    <option value="Present" <?php echo $status_filter == 'Present' ? 'selected' : ''; ?>>Present</option>
                    <option value="Absent" <?php echo $status_filter == 'Absent' ? 'selected' : ''; ?>>Absent</option>
                    <option value="Late" <?php echo $status_filter == 'Late' ? 'selected' : ''; ?>>Late</option>
                </select>
            </div>
        </div>
        <div class="form-actions" style="margin-top: 10px;">
            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="view.php" class="btn btn-secondary">Reset</a>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h2>Attendance Records</h2>
        <div>Total: <?php echo count($records); ?> records</div>
    </div>
    
    <?php if (count($records) > 0): ?>
    <table class="data-table">
        <thead>
            <tr>
                <th>Date</th>
                <th>Student</th>
                <th>Student ID</th>
                <th>Section</th>
                <th>Subject</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($records as $record): ?>
            <tr>
                <td><?php echo date('M d, Y', strtotime($record['attendance_date'])); ?></td>
                <td><?php echo htmlspecialchars($record['first_name'] . ' ' . $record['last_name']); ?></td>
                <td><?php echo htmlspecialchars($record['student_id']); ?></td>
                <td><?php echo htmlspecialchars($record['section_name']); ?></td>
                <td><?php echo htmlspecialchars($record['subject_name']); ?></td>
                <td><span class="status-badge status-<?php echo strtolower($record['status']); ?>"><?php echo $record['status']; ?></span></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
    <p style="text-align: center; padding: 40px;">
        <i class="fas fa-info-circle"></i> No attendance records found.
    </p>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>