<?php
require_once '../config.php';
require_once '../includes/auth.php';

$lecturer_id = $_SESSION['user_id'];

// Fetch all sessions from lecturer's classes
$stmt = $pdo->prepare("
    SELECT s.*, c.class_name 
    FROM attendance_sessions s 
    JOIN classes c ON s.class_id = c.id 
    WHERE c.lecturer_id = ? 
    ORDER BY s.date DESC, s.created_at DESC
");
$stmt->execute([$lecturer_id]);
$sessions = $stmt->fetchAll();
?>

<?php include '../includes/header.php'; ?>

<?php if(isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle"></i> <?= $_SESSION['success'] ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php unset($_SESSION['success']); ?>
<?php endif; ?>

<?php if(isset($_SESSION['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-circle"></i> <?= $_SESSION['error'] ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php unset($_SESSION['error']); ?>
<?php endif; ?>

<?php if(isset($_SESSION['info'])): ?>
    <div class="alert alert-info alert-dismissible fade show" role="alert">
        <i class="fas fa-info-circle"></i> <?= $_SESSION['info'] ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php unset($_SESSION['info']); ?>
<?php endif; ?>

<h2>Attendance Sessions</h2>

<?php if(empty($sessions)): ?>
    <div class="alert alert-info">
        No attendance sessions found. <a href="manage_classes.php">Create a class</a> to start a session.
    </div>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-bordered table-hover">
            <thead class="table-dark">
                <tr>
                    <th>Class</th>
                    <th>Session Code</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Attendance</th>
                    <th>Actions</th>
                </thead>
            <tbody>
                <?php foreach($sessions as $session): ?>
                    <?php
                    // Get attendance count for this session
                    $stmt2 = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE session_id = ?");
                    $stmt2->execute([$session['id']]);
                    $attendance_count = $stmt2->fetchColumn();
                    
                    // Get total students in class
                    $stmt3 = $pdo->prepare("SELECT COUNT(*) FROM enrollments WHERE class_id = ?");
                    $stmt3->execute([$session['class_id']]);
                    $total_students = $stmt3->fetchColumn();
                    
                    $percentage = $total_students > 0 ? round(($attendance_count / $total_students) * 100, 1) : 0;
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($session['class_name']) ?></td>
                        <td><code><?= $session['session_code'] ?></code></td>
                        <td><?= date('M d, Y', strtotime($session['date'])) ?></td>
                        <td>
                            <?php if($session['status'] == 'active'): ?>
                                <span class="badge bg-success">Active <i class="fas fa-bell"></i></span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Ended</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?= $attendance_count ?> / <?= $total_students ?> (<?= $percentage ?>%)
                            <div class="progress mt-1" style="height: 5px;">
                                <div class="progress-bar bg-success" style="width: <?= $percentage ?>%"></div>
                            </div>
                        </td>
                        <td>
                            <a href="session_attendance.php?session_id=<?= $session['id'] ?>" class="btn btn-sm btn-info">
                                <i class="fas fa-eye"></i> View
                            </a>
                            <?php if($session['status'] === 'active'): ?>
                                <a href="end_session.php?id=<?= $session['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('End this session? Students will no longer be able to mark attendance.')">
                                    <i class="fas fa-stop-circle"></i> End
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<div class="mt-3">
    <a href="manage_classes.php" class="btn btn-primary">
        <i class="fas fa-plus-circle"></i> Create New Class
    </a>
    <a href="index.php" class="btn btn-secondary">
        <i class="fas fa-tachometer-alt"></i> Back to Dashboard
    </a>
</div>

<?php include '../includes/footer.php'; ?>