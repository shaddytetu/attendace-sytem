<?php
require_once '../config.php';
require_once '../includes/auth.php';

$class_id = $_GET['class_id'] ?? 0;

// Verify class
$stmt = $pdo->prepare("SELECT * FROM classes WHERE id = ? AND lecturer_id = ?");
$stmt->execute([$class_id, $_SESSION['user_id']]);
$class = $stmt->fetch();
if(!$class) redirect('manage_classes.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $session_code = generateRandomCode(6);
    $date = date('Y-m-d');
    
    // Start the session
    $stmt = $pdo->prepare("INSERT INTO attendance_sessions (class_id, session_code, date, status) VALUES (?, ?, ?, 'active')");
    if ($stmt->execute([$class_id, $session_code, $date])) {
        $session_id = $pdo->lastInsertId();
        
        // Get all enrolled students
        $stmt = $pdo->prepare("SELECT student_id FROM enrollments WHERE class_id = ?");
        $stmt->execute([$class_id]);
        $students = $stmt->fetchAll();
        
        // Create notifications for all enrolled students
        $stmt = $pdo->prepare("INSERT INTO student_notifications (student_id, session_id) VALUES (?, ?)");
        foreach ($students as $student) {
            $stmt->execute([$student['student_id'], $session_id]);
        }
        
        $success = "Session started! Students will now receive notifications.";
        $session_id = $session_id;
    } else {
        $error = "Failed to start session";
    }
}
?>

<?php include '../includes/header.php'; ?>
<h2>Start Attendance Session for <?= htmlspecialchars($class['class_name']) ?></h2>

<?php if(isset($success)): ?>
    <div class="alert alert-success">
        <?= $success ?>
        <div class="mt-3">
            <a href="session_attendance.php?session_id=<?= $session_id ?>" class="btn btn-primary">View Real-time Attendance</a>
            <a href="sessions.php" class="btn btn-secondary">Back to Sessions</a>
        </div>
    </div>
<?php endif; ?>

<?php if(isset($error)): ?>
    <div class="alert alert-danger"><?= $error ?></div>
    <a href="sessions.php" class="btn btn-secondary">Back to Sessions</a>
<?php endif; ?>

<?php if(!isset($success) && !isset($error)): ?>
<form method="POST">
    <p>Start a new attendance session. All enrolled students will receive a popup notification.</p>
    <button type="submit" class="btn btn-success">Start New Session</button>
    <a href="sessions.php" class="btn btn-secondary">Cancel</a>
</form>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>