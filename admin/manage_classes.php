<?php
require_once '../config.php';
require_once '../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $class_name = $_POST['class_name'];
    $class_code = generateRandomCode(6);
    $lecturer_id = $_SESSION['user_id'];

    $stmt = $pdo->prepare("INSERT INTO classes (class_name, class_code, lecturer_id) VALUES (?, ?, ?)");
    if ($stmt->execute([$class_name, $class_code, $lecturer_id])) {
        $success = "Class created successfully. Class code: $class_code";
    } else {
        $error = "Failed to create class";
    }
}
?>

<?php include '../includes/header.php'; ?>
<h2>Manage Classes</h2>

<?php if(isset($success)): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
<?php if(isset($error)): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

<div class="card mt-3">
    <div class="card-header">Create New Class</div>
    <div class="card-body">
        <form method="POST">
            <div class="mb-3">
                <label>Class Name</label>
                <input type="text" name="class_name" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary">Create Class</button>
        </form>
    </div>
</div>

<h3 class="mt-5">Existing Classes</h3>
<table class="table table-bordered">
    <thead> <tr><th>Class Name</th><th>Class Code</th><th>Created At</th></tr> </thead>
    <tbody>
        <?php
        $stmt = $pdo->prepare("SELECT * FROM classes WHERE lecturer_id = ? ORDER BY created_at DESC");
        $stmt->execute([$_SESSION['user_id']]);
        while($row = $stmt->fetch()): ?>
          <tr>
            <td><?= htmlspecialchars($row['class_name']) ?></td>
            <td><?= $row['class_code'] ?></td>
            <td><?= $row['created_at'] ?></td>
          </tr>
        <?php endwhile; ?>
    </tbody>
</table>
<?php include '../includes/footer.php'; ?>