<?php
require_once '../config.php';
require_once '../includes/auth.php';

$student_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT c.class_name, COUNT(DISTINCT s.id) as total_sessions, COUNT(a.id) as attended
    FROM classes c
    JOIN enrollments e ON c.id = e.class_id
    LEFT JOIN attendance_sessions s ON c.id = s.class_id
    LEFT JOIN attendance a ON s.id = a.session_id AND a.student_id = ?
    WHERE e.student_id = ?
    GROUP BY c.id
");
$stmt->execute([$student_id, $student_id]);
$classes = $stmt->fetchAll();
?>

<?php include '../includes/header.php'; ?>
<h2>Attendance History</h2>

<table class="table table-bordered">
    <thead><tr><th>Class</th><th>Total Sessions</th><th>Attended</th><th>Percentage</th></tr></thead>
    <tbody>
        <?php foreach($classes as $class): ?>
            <?php
            $total = $class['total_sessions'];
            $attended = $class['attended'];
            $percentage = $total > 0 ? round(($attended / $total) * 100, 2) : 0;
            ?>
             <tr>
                <td><?= htmlspecialchars($class['class_name']) ?></td>
                <td><?= $total ?></td>
                <td><?= $attended ?></td>
                <td><?= $percentage ?>%</td>
             </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<h3 class="mt-5">Detailed Records</h3>
<table class="table table-bordered">
    <thead><tr><th>Class</th><th>Session Date</th><th>Session Code</th><th>Status</th></tr></thead>
    <tbody>
        <?php
        $stmt = $pdo->prepare("
            SELECT c.class_name, s.date, s.session_code, 
                   CASE WHEN a.id IS NOT NULL THEN 'Present' ELSE 'Absent' END as status
            FROM classes c
            JOIN enrollments e ON c.id = e.class_id
            JOIN attendance_sessions s ON c.id = s.class_id
            LEFT JOIN attendance a ON s.id = a.session_id AND a.student_id = ?
            WHERE e.student_id = ?
            ORDER BY s.date DESC
        ");
        $stmt->execute([$student_id, $student_id]);
        while($row = $stmt->fetch()):
        ?>
         <tr>
            <td><?= htmlspecialchars($row['class_name']) ?></td>
            <td><?= $row['date'] ?></td>
            <td><?= $row['session_code'] ?></td>
            <td>
                <?php if($row['status'] == 'Present'): ?>
                    <span class="badge bg-success">Present</span>
                <?php else: ?>
                    <span class="badge bg-danger">Absent</span>
                <?php endif; ?>
            </td>
         </tr>
        <?php endwhile; ?>
    </tbody>
</table>
<?php include '../includes/footer.php'; ?>