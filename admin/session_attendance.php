<?php
require_once '../config.php';
require_once '../includes/auth.php';

$session_id = $_GET['session_id'] ?? 0;

// Get session details
$stmt = $pdo->prepare("SELECT s.*, c.class_name FROM attendance_sessions s JOIN classes c ON s.class_id = c.id WHERE s.id = ?");
$stmt->execute([$session_id]);
$session = $stmt->fetch();
if(!$session) redirect('sessions.php');

// Verify lecturer owns this class
$stmt = $pdo->prepare("SELECT id FROM classes WHERE id = ? AND lecturer_id = ?");
$stmt->execute([$session['class_id'], $_SESSION['user_id']]);
if(!$stmt->fetch()) redirect('sessions.php');

// Get all students with their attendance status and timestamps
$stmt = $pdo->prepare("
    SELECT u.id, u.name, u.email, 
           CASE WHEN a.id IS NOT NULL THEN 'Present' ELSE 'Absent' END as status,
           a.timestamp
    FROM users u 
    JOIN enrollments e ON u.id = e.student_id 
    LEFT JOIN attendance a ON u.id = a.student_id AND a.session_id = ?
    WHERE e.class_id = ?
    ORDER BY u.name
");
$stmt->execute([$session_id, $session['class_id']]);
$students = $stmt->fetchAll();

// Calculate statistics
$total_students = count($students);
$present_count = 0;
$absent_count = 0;

foreach($students as $student) {
    if($student['status'] == 'Present') {
        $present_count++;
    } else {
        $absent_count++;
    }
}

$attendance_percentage = $total_students > 0 ? round(($present_count / $total_students) * 100, 1) : 0;
?>

<?php include '../includes/header.php'; ?>

<style>
    .stats-card {
        border-radius: 10px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        transition: transform 0.2s;
    }
    .stats-card:hover {
        transform: translateY(-5px);
    }
    .stats-number {
        font-size: 32px;
        font-weight: bold;
        margin-bottom: 5px;
    }
    .stats-label {
        font-size: 14px;
        opacity: 0.9;
    }
    .present-badge {
        background-color: #28a745;
        padding: 5px 12px;
        border-radius: 20px;
        color: white;
        font-size: 12px;
        font-weight: bold;
        display: inline-block;
    }
    .absent-badge {
        background-color: #dc3545;
        padding: 5px 12px;
        border-radius: 20px;
        color: white;
        font-size: 12px;
        font-weight: bold;
        display: inline-block;
    }
    .real-time-badge {
        background-color: #17a2b8;
        color: white;
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 12px;
        animation: pulse 2s infinite;
    }
    @keyframes pulse {
        0% { opacity: 0.6; }
        50% { opacity: 1; }
        100% { opacity: 0.6; }
    }
    .refresh-btn {
        cursor: pointer;
        transition: transform 0.3s;
        padding: 8px;
        border-radius: 50%;
    }
    .refresh-btn:hover {
        transform: rotate(180deg);
        background-color: #f0f0f0;
    }
    .progress {
        height: 8px;
        border-radius: 4px;
    }
    .progress-bar {
        transition: width 0.3s ease;
    }
</style>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h2>
        <i class="fas fa-calendar-check"></i> Attendance for <?= htmlspecialchars($session['class_name']) ?>
    </h2>
    <div>
        <?php if($session['status'] == 'active'): ?>
            <span class="real-time-badge">
                <i class="fas fa-sync-alt"></i> Real-time Active
            </span>
        <?php endif; ?>
        <i class="fas fa-sync-alt refresh-btn ms-2" onclick="location.reload()" title="Refresh"></i>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-3">
        <div class="stats-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
            <div class="stats-number"><?= $total_students ?></div>
            <div class="stats-label">Total Students</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stats-card" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white;">
            <div class="stats-number"><?= $present_count ?></div>
            <div class="stats-label">Present</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stats-card" style="background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); color: white;">
            <div class="stats-number"><?= $absent_count ?></div>
            <div class="stats-label">Absent</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stats-card" style="background: linear-gradient(135deg, #17a2b8 0%, #138496 100%); color: white;">
            <div class="stats-number"><?= $attendance_percentage ?>%</div>
            <div class="stats-label">Attendance Rate</div>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <p><strong><i class="fas fa-qrcode"></i> Session Code:</strong> <code><?= $session['session_code'] ?></code></p>
                <p><strong><i class="fas fa-calendar"></i> Date:</strong> <?= date('l, F j, Y', strtotime($session['date'])) ?></p>
            </div>
            <div class="col-md-6">
                <p><strong><i class="fas fa-chart-line"></i> Progress:</strong></p>
                <div class="progress">
                    <div class="progress-bar bg-success" style="width: <?= $attendance_percentage ?>%">
                        <?= $attendance_percentage ?>%
                    </div>
                </div>
                <p class="mt-2"><strong><i class="fas fa-clock"></i> Status:</strong> 
                    <?php if($session['status'] == 'active'): ?>
                        <span class="badge bg-success">Active <i class="fas fa-bell"></i></span>
                    <?php else: ?>
                        <span class="badge bg-secondary">Ended</span>
                    <?php endif; ?>
                </p>
            </div>
        </div>
    </div>
</div>

<div class="table-responsive">
    <table class="table table-bordered table-hover">
        <thead class="table-dark">
            <tr>
                <th>#</th>
                <th>Student Name</th>
                <th>Email</th>
                <th>Attendance</th>
                <th>Time Marked</th>
            </thead>
        <tbody>
            <?php $counter = 1; ?>
            <?php foreach($students as $student): ?>
                <tr>
                    <td><?= $counter++ ?></td>
                    <td>
                        <i class="fas fa-user-graduate"></i> <?= htmlspecialchars($student['name']) ?>
                    </td>
                    <td><?= htmlspecialchars($student['email']) ?></td>
                    <td>
                        <?php if($student['status'] == 'Present'): ?>
                            <span class="present-badge">
                                <i class="fas fa-check-circle"></i> Present
                            </span>
                        <?php else: ?>
                            <span class="absent-badge">
                                <i class="fas fa-times-circle"></i> Absent
                            </span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if($student['status'] == 'Present' && $student['timestamp']): ?>
                            <i class="fas fa-clock"></i> <?= date('h:i:s A', strtotime($student['timestamp'])) ?>
                        <?php else: ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            
            <?php if(empty($students)): ?>
                <tr>
                    <td colspan="5" class="text-center">No students enrolled in this class.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="mt-3">
    <a href="reports.php" class="btn btn-primary">
        <i class="fas fa-chart-bar"></i> Generate Report
    </a>
    <?php if($session['status'] == 'active'): ?>
        <a href="end_session.php?id=<?= $session['id'] ?>" class="btn btn-danger" onclick="return confirm('End this session? Students will no longer be able to mark attendance.')">
            <i class="fas fa-stop-circle"></i> End Session
        </a>
    <?php endif; ?>
    <a href="sessions.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left"></i> Back to Sessions
    </a>
</div>

<script>
    // Auto-refresh only if session is active
    <?php if($session['status'] == 'active'): ?>
    let refreshInterval = setInterval(function() {
        location.reload();
    }, 10000); // Refresh every 10 seconds
    
    // Clear interval when page is unloading
    window.addEventListener('beforeunload', function() {
        clearInterval(refreshInterval);
    });
    
    console.log('Real-time attendance tracking active. Page auto-refreshes every 10 seconds.');
    <?php endif; ?>
</script>

<?php include '../includes/footer.php'; ?>