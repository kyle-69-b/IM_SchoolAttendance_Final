<?php
require_once '../includes/auth.php';
requireLogin();
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

$stmt = $db->query("SELECT * FROM subjects ORDER BY subject_code");
include '../includes/header.php';
?>

<div class="page-header">
    <h1><i class="fas fa-book"></i> Subject Management</h1>
    <p>Manage academic subjects</p>
</div>

<div class="card">
    <div class="card-header">
        <a href="create.php" class="btn btn-primary"><i class="fas fa-plus"></i> Add New Subject</a>
    </div>
    
    <table class="data-table">
        <thead>
            <tr>
                <th>Subject Code</th>
                <th>Subject Name</th>
                <th>Description</th>
                <th>Units</th>
                <th width="150">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = $stmt->fetch()): ?>
            <tr>
                <td><?php echo htmlspecialchars($row['subject_code']); ?></td>
                <td><?php echo htmlspecialchars($row['subject_name']); ?></td>
                <td><?php echo htmlspecialchars(substr($row['description'], 0, 50) ?: '—'); ?></td>
                <td><?php echo $row['units']; ?></td>
                <td class="action-buttons">
                    <a href="edit.php?id=<?php echo $row['id']; ?>" class="btn btn-warning btn-sm">Edit</a>
                    <a href="delete.php?id=<?php echo $row['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this subject?')">Delete</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php include '../includes/footer.php'; ?>