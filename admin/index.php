<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}
require_once '../config.php';
require_once '../includes/auth.php';

$lecturer_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT * FROM classes WHERE lecturer_id = ? ORDER BY created_at DESC");
$stmt->execute([$lecturer_id]);
$classes = $stmt->fetchAll();
?>

<?php include '../includes/header.php'; ?>
<style>
    body {
        background-image: url('../istockphoto-1919863292-1024x1024.jpg');
        background-size: cover;
        background-position: center;
        background-repeat: no-repeat;
        background-attachment: fixed;
        margin: 0;
        padding: 0;
    }
</style>
<h2>Admin Dashboard</h2>
<div class="row mt-4">
    <div class="col-md-4 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <h5 class="card-title">Manage Classes</h5>
                <p class="card-text">Create and manage your classes</p>
                <a href="manage_classes.php" class="btn btn-primary">Go</a>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <h5 class="card-title">Attendance Sessions</h5>
                <p class="card-text">Start or view attendance sessions</p>
                <a href="sessions.php" class="btn btn-primary">Go</a>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <h5 class="card-title">Reports</h5>
                <p class="card-text">Generate attendance reports</p>
                <a href="reports.php" class="btn btn-primary">Go</a>
            </div>
        </div>
    </div>
</div>

<h3 class="mt-5">Your Classes</h3>
<table class="table table-bordered">
    <thead>
        <tr><th>Class Name</th><th>Class Code</th><th>Students Enrolled</th><th>Actions</th>  </thead>
    <tbody>
        <?php foreach($classes as $class): ?>
            <?php
            $stmt2 = $pdo->prepare("SELECT COUNT(*) FROM enrollments WHERE class_id = ?");
            $stmt2->execute([$class['id']]);
            $studentCount = $stmt2->fetchColumn();
            ?>
              …
                 <td><?= htmlspecialchars($class['class_name']) ?></td>
                 <td><?= $class['class_code'] ?></td>
                 <td><?= $studentCount ?></td>
                 <td>
                    <a href="class_details.php?id=<?= $class['id'] ?>" class="btn btn-sm btn-info">View Details</a>
                    <a href="start_session.php?class_id=<?= $class['id'] ?>" class="btn btn-sm btn-success">Start Session</a>
                 </td>
             </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php include '../includes/footer.php'; ?>