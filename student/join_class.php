<?php
require_once '../config.php';
require_once '../includes/auth.php';

$student_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $class_code = $_POST['class_code'];

    $stmt = $pdo->prepare("SELECT id FROM classes WHERE class_code = ?");
    $stmt->execute([$class_code]);
    $class = $stmt->fetch();

    if ($class) {
        $stmt = $pdo->prepare("SELECT id FROM enrollments WHERE student_id = ? AND class_id = ?");
        $stmt->execute([$student_id, $class['id']]);
        if (!$stmt->fetch()) {
            $stmt = $pdo->prepare("INSERT INTO enrollments (student_id, class_id) VALUES (?, ?)");
            if ($stmt->execute([$student_id, $class['id']])) {
                $success = "Successfully joined class!";
            } else {
                $error = "Failed to join class.";
            }
        } else {
            $error = "You are already enrolled in this class.";
        }
    } else {
        $error = "Invalid class code.";
    }
}
?>

<?php include '../includes/header.php'; ?>
<h2>Join a Class</h2>

<?php if(isset($success)): ?>
    <div class="alert alert-success"><?= $success ?></div>
<?php endif; ?>
<?php if(isset($error)): ?>
    <div class="alert alert-danger"><?= $error ?></div>
<?php endif; ?>

<div class="card mt-3">
    <div class="card-body">
        <form method="POST">
            <div class="mb-3">
                <label>Class Code</label>
                <input type="text" name="class_code" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary">Join</button>
            <a href="index.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</div>
<?php include '../includes/footer.php'; ?>