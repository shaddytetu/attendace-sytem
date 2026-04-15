<?php
require_once '../config.php';
require_once '../includes/auth.php';

$class_id = $_GET['id'] ?? 0;

$stmt = $pdo->prepare("SELECT * FROM classes WHERE id = ? AND lecturer_id = ?");
$stmt->execute([$class_id, $_SESSION['user_id']]);
$class = $stmt->fetch();
if(!$class) redirect('manage_classes.php');

$stmt = $pdo->prepare("SELECT u.* FROM users u JOIN enrollments e ON u.id = e.student_id WHERE e.class_id = ?");
$stmt->execute([$class_id]);
$students = $stmt->fetchAll();
?>

<?php include '../includes/header.php'; ?>
<h2>Class: <?= htmlspecialchars($class['class_name']) ?></h2>
<p><strong>Class Code:</strong> <?= $class['class_code'] ?></p>

<h3>Enrolled Students</h3>
<table class="table table-bordered">
    <thead> <tr><th>Name</th><th>Email</th><th>Enrolled On</th></tr> </thead>
    <tbody>
        <?php foreach($students as $student): ?>
          <tr>
            <td><?= htmlspecialchars($student['name']) ?></td>
            <td><?= $student['email'] ?></td>
            <td><?= $student['created_at'] ?></td>
          </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php include '../includes/footer.php'; ?>