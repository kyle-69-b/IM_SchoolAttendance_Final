<?php
require_once '../includes/auth.php';
requireLogin();
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Get sections and subjects for dropdowns
$sections = $db->query("SELECT * FROM sections ORDER BY section_name")->fetchAll();
$subjects = $db->query("SELECT * FROM subjects ORDER BY subject_name")->fetchAll();

$selected_section = isset($_POST['section_id']) ? (int)$_POST['section_id'] : (isset($_GET['section_id']) ? (int)$_GET['section_id'] : 0);
$selected_subject = isset($_POST['subject_id']) ? (int)$_POST['subject_id'] : (isset($_GET['subject_id']) ? (int)$_GET['subject_id'] : 0);
$attendance_date = isset($_POST['attendance_date']) ? $_POST['attendance_date'] : (isset($_GET['date']) ? $_GET['date'] : date('Y-m-d'));
$students = [];

// Get students in selected section
if ($selected_section > 0) {
    $student_query = "SELECT s.* FROM students s
                      JOIN student_section ss ON s.id = ss.student_id
                      WHERE ss.section_id = :section_id
                      ORDER BY s.last_name, s.first_name";
    $stmt = $db->prepare($student_query);
    $stmt->bindParam(':section_id', $selected_section);
    $stmt->execute();
    $students = $stmt->fetchAll();
}

// Load existing attendance
$existing_attendance = [];
if ($selected_section > 0 && $selected_subject > 0) {
    $att_query = "SELECT student_id, status FROM attendance 
                  WHERE subject_id = :subject_id AND section_id = :section_id AND attendance_date = :attendance_date";
    $att_stmt = $db->prepare($att_query);
    $att_stmt->bindParam(':subject_id', $selected_subject);
    $att_stmt->bindParam(':section_id', $selected_section);
    $att_stmt->bindParam(':attendance_date', $attendance_date);
    $att_stmt->execute();
    while ($row = $att_stmt->fetch()) {
        $existing_attendance[$row['student_id']] = $row['status'];
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_attendance'])) {
    $section_id = (int)$_POST['section_id'];
    $subject_id = (int)$_POST['subject_id'];
    $date = $_POST['attendance_date'];
    $attendance_data = $_POST['attendance'] ?? [];
    
    try {
        $db->beginTransaction();
        
        foreach ($attendance_data as $student_id => $status) {
            $student_id = (int)$student_id;
            $status = in_array($status, ['Present', 'Absent', 'Late']) ? $status : 'Present';
            
            // Check if record exists
            $check_query = "SELECT id FROM attendance 
                           WHERE student_id = :student_id AND subject_id = :subject_id 
                           AND section_id = :section_id AND attendance_date = :attendance_date";
            $check_stmt = $db->prepare($check_query);
            $check_stmt->bindParam(':student_id', $student_id);
            $check_stmt->bindParam(':subject_id', $subject_id);
            $check_stmt->bindParam(':section_id', $section_id);
            $check_stmt->bindParam(':attendance_date', $date);
            $check_stmt->execute();
            
            if ($check_stmt->fetch()) {
                // Update existing
                $update_query = "UPDATE attendance SET status = :status 
                                WHERE student_id = :student_id AND subject_id = :subject_id 
                                AND section_id = :section_id AND attendance_date = :attendance_date";
                $update_stmt = $db->prepare($update_query);
                $update_stmt->bindParam(':status', $status);
                $update_stmt->bindParam(':student_id', $student_id);
                $update_stmt->bindParam(':subject_id', $subject_id);
                $update_stmt->bindParam(':section_id', $section_id);
                $update_stmt->bindParam(':attendance_date', $date);
                $update_stmt->execute();
            } else {
                // Insert new
                $insert_query = "INSERT INTO attendance (student_id, subject_id, section_id, attendance_date, status) 
                                VALUES (:student_id, :subject_id, :section_id, :attendance_date, :status)";
                $insert_stmt = $db->prepare($insert_query);
                $insert_stmt->bindParam(':student_id', $student_id);
                $insert_stmt->bindParam(':subject_id', $subject_id);
                $insert_stmt->bindParam(':section_id', $section_id);
                $insert_stmt->bindParam(':attendance_date', $date);
                $insert_stmt->bindParam(':status', $status);
                $insert_stmt->execute();
            }
        }
        
        $db->commit();
        setFlashMessage('success', 'Attendance saved successfully!');
        header("Location: mark.php?section_id=$section_id&subject_id=$subject_id&date=$date");
        exit();
        
    } catch (Exception $e) {
        $db->rollBack();
        $error = "Error saving attendance: " . $e->getMessage();
    }
}

include '../includes/header.php';
?>

<div class="page-header">
    <h1><i class="fas fa-check-circle"></i> Mark Attendance</h1>
    <p>Record student attendance for a specific class</p>
</div>

<div class="card">
    <form method="GET" action="" class="attendance-form">
        <div class="form-group">
            <label>Select Section</label>
            <select name="section_id" required onchange="this.form.submit()">
                <option value="">-- Select Section --</option>
                <?php foreach ($sections as $section): ?>
                    <option value="<?php echo $section['id']; ?>" <?php echo $selected_section == $section['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($section['section_name'] . ' (' . $section['academic_year'] . ')'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label>Select Subject</label>
            <select name="subject_id" required onchange="this.form.submit()">
                <option value="">-- Select Subject --</option>
                <?php foreach ($subjects as $subject): ?>
                    <option value="<?php echo $subject['id']; ?>" <?php echo $selected_subject == $subject['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($subject['subject_code'] . ' - ' . $subject['subject_name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label>Attendance Date</label>
            <input type="date" name="date" value="<?php echo $attendance_date; ?>" required onchange="this.form.submit()">
        </div>
    </form>
</div>

<?php if ($selected_section > 0 && $selected_subject > 0 && count($students) > 0): ?>
    <div class="card">
        <h3 style="margin-bottom: 20px;">
            Marking Attendance for: 
            <?php 
            $section_name = '';
            foreach ($sections as $s) { if ($s['id'] == $selected_section) { $section_name = $s['section_name']; break; } }
            $subject_name = '';
            foreach ($subjects as $sub) { if ($sub['id'] == $selected_subject) { $subject_name = $sub['subject_name']; break; } }
            echo htmlspecialchars($section_name . ' - ' . $subject_name);
            ?>
            <br>
            <small>Date: <?php echo date('F d, Y', strtotime($attendance_date)); ?></small>
        </h3>
        
        <form method="POST" action="">
            <input type="hidden" name="section_id" value="<?php echo $selected_section; ?>">
            <input type="hidden" name="subject_id" value="<?php echo $selected_subject; ?>">
            <input type="hidden" name="attendance_date" value="<?php echo $attendance_date; ?>">
            
            <table class="data-table attendance-table">
                <thead>
                    <tr>
                        <th>Student ID</th>
                        <th>Student Name</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $student): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                        <td><?php echo htmlspecialchars($student['last_name'] . ', ' . $student['first_name']); ?></td>
                        <td class="attendance-radio-group">
                            <?php 
                            $current = isset($existing_attendance[$student['id']]) ? $existing_attendance[$student['id']] : 'Present';
                            ?>
                            <label>
                                <input type="radio" name="attendance[<?php echo $student['id']; ?>]" value="Present" <?php echo $current == 'Present' ? 'checked' : ''; ?> required>
                                <span class="status-badge status-present">Present</span>
                            </label>
                            <label>
                                <input type="radio" name="attendance[<?php echo $student['id']; ?>]" value="Absent" <?php echo $current == 'Absent' ? 'checked' : ''; ?>>
                                <span class="status-badge status-absent">Absent</span>
                            </label>
                            <label>
                                <input type="radio" name="attendance[<?php echo $student['id']; ?>]" value="Late" <?php echo $current == 'Late' ? 'checked' : ''; ?>>
                                <span class="status-badge status-late">Late</span>
                            </label>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <div class="form-actions" style="margin-top: 20px;">
                <button type="submit" name="mark_attendance" class="btn btn-success">
                    <i class="fas fa-save"></i> Save Attendance
                </button>
            </div>
        </form>
    </div>
<?php elseif ($selected_section > 0 && $selected_subject > 0): ?>
    <div class="alert alert-error">
        <i class="fas fa-exclamation-circle"></i> No students found in this section.
    </div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>