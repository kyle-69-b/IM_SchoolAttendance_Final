<?php
require_once '../includes/auth.php';
requireLogin();
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header('Location: index.php');
    exit();
}

// Get student data
$query = "SELECT * FROM students WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $id);
$stmt->execute();

if ($stmt->rowCount() == 0) {
    setFlashMessage('error', 'Student not found');
    header('Location: index.php');
    exit();
}

$student = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = trim($_POST['student_id']);
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    
    $errors = [];
    
    if (empty($student_id)) $errors[] = "Student ID is required";
    if (empty($first_name)) $errors[] = "First name is required";
    if (empty($last_name)) $errors[] = "Last name is required";
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email format";
    
    if (empty($errors)) {
        try {
            $query = "UPDATE students SET student_id = :student_id, first_name = :first_name, 
                      last_name = :last_name, email = :email WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':student_id', $student_id);
            $stmt->bindParam(':first_name', $first_name);
            $stmt->bindParam(':last_name', $last_name);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            
            setFlashMessage('success', 'Student updated successfully!');
            header('Location: index.php');
            exit();
        } catch (PDOException $e) {
            if ($e->errorInfo[1] == 1062) {
                $errors[] = "Student ID already exists";
            } else {
                $errors[] = "Database error: " . $e->getMessage();
            }
        }
    }
}

include '../includes/header.php';
?>

<div class="page-header">
    <h1><i class="fas fa-user-edit"></i> Edit Student</h1>
    <p>Update student information</p>
</div>

<div class="form-container">
    <?php if (!empty($errors)): ?>
        <?php foreach ($errors as $error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endforeach; ?>
    <?php endif; ?>
    
    <form method="POST" action="">
        <div class="form-group">
            <label>Student ID *</label>
            <input type="text" name="student_id" required maxlength="20" value="<?php echo htmlspecialchars($_POST['student_id'] ?? $student['student_id']); ?>">
        </div>
        <div class="form-group">
            <label>First Name *</label>
            <input type="text" name="first_name" required maxlength="50" value="<?php echo htmlspecialchars($_POST['first_name'] ?? $student['first_name']); ?>">
        </div>
        <div class="form-group">
            <label>Last Name *</label>
            <input type="text" name="last_name" required maxlength="50" value="<?php echo htmlspecialchars($_POST['last_name'] ?? $student['last_name']); ?>">
        </div>
        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" maxlength="100" value="<?php echo htmlspecialchars($_POST['email'] ?? $student['email']); ?>">
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-success">Update Student</button>
            <a href="index.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php include '../includes/footer.php'; ?>