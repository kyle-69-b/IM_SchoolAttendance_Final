<?php
require_once '../includes/auth.php';
requireLogin();
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Handle search
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$query = "SELECT * FROM students";
if ($search) {
    $query .= " WHERE student_id LIKE :search OR first_name LIKE :search OR last_name LIKE :search OR email LIKE :search";
}
$query .= " ORDER BY last_name, first_name";

$stmt = $db->prepare($query);
if ($search) {
    $searchParam = "%$search%";
    $stmt->bindParam(':search', $searchParam);
}
$stmt->execute();

include '../includes/header.php';
?>

<div class="page-header">
    <h1><i class="fas fa-users"></i> Student Management</h1>
    <p>Manage student records</p>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <a href="create.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> Add New Student
            </a>
        </div>
        <form method="GET" action="" style="display: flex; gap: 10px;">
            <input type="text" name="search" placeholder="Search students..." value="<?php echo htmlspecialchars($search); ?>" style="padding: 8px 12px; border: 1px solid #e2e8f0; border-radius: 6px;">
            <button type="submit" class="btn btn-primary">Search</button>
            <?php if ($search): ?>
                <a href="index.php" class="btn btn-secondary">Clear</a>
            <?php endif; ?>
        </form>
    </div>
    
    <table class="data-table">
        <thead>
            <tr>
                <th>Student ID</th>
                <th>Full Name</th>
                <th>Email</th>
                <th width="150">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($stmt->rowCount() > 0): ?>
                <?php while ($row = $stmt->fetch()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['student_id']); ?></td>
                    <td><?php echo htmlspecialchars($row['last_name'] . ', ' . $row['first_name']); ?></td>
                    <td><?php echo htmlspecialchars($row['email'] ?: '—'); ?></td>
                    <td class="action-buttons">
                        <a href="edit.php?id=<?php echo $row['id']; ?>" class="btn btn-warning btn-sm">
                            <i class="fas fa-edit"></i> Edit
                        </a>
                        <a href="delete.php?id=<?php echo $row['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this student? This will also remove all attendance records.')">
                            <i class="fas fa-trash"></i> Delete
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="4" style="text-align: center; padding: 40px;">
                        <i class="fas fa-info-circle"></i> No students found
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include '../includes/footer.php'; ?>