<?php
require_once '../config.php';
require_once '../includes/auth.php';

$lecturer_id = $_SESSION['user_id'];

$report_data = null;
$report_type = null;
$start_date = null;
$end_date = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $report_type = $_POST['report_type'] ?? '';
    
    $today = date('Y-m-d');
    
    if ($report_type == 'daily') {
        $start_date = $today;
        $end_date   = $today;
        
        // Get all students with attendance for today across all classes of this lecturer
        $sql = "SELECT u.id, u.name, u.email, c.class_name, 
                       CASE WHEN a.id IS NOT NULL THEN 'Present' ELSE 'Absent' END as status,
                       a.timestamp
                FROM users u 
                JOIN enrollments e ON u.id = e.student_id 
                JOIN classes c ON e.class_id = c.id 
                LEFT JOIN attendance a ON u.id = a.student_id 
                LEFT JOIN attendance_sessions s ON a.session_id = s.id 
                WHERE c.lecturer_id = ? AND (s.date = ? OR s.date IS NULL)
                GROUP BY u.id, c.id
                ORDER BY c.class_name, u.name";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$lecturer_id, $start_date]);
        $report_data = $stmt->fetchAll();
        
        // Calculate attendance percentage for daily report
        foreach ($report_data as &$row) {
            $row['attendance_percentage'] = ($row['status'] == 'Present') ? 100 : 0;
            $row['total_sessions'] = 1;
            $row['present_count'] = ($row['status'] == 'Present') ? 1 : 0;
        }
        
    } elseif ($report_type == 'weekly') {
        // Current week: Monday to Sunday
        $start_date = date('Y-m-d', strtotime('monday this week'));
        $end_date   = date('Y-m-d', strtotime('sunday this week'));
        
        // Get all classes for this lecturer
        $stmt_classes = $pdo->prepare("SELECT id, class_name FROM classes WHERE lecturer_id = ?");
        $stmt_classes->execute([$lecturer_id]);
        $classes = $stmt_classes->fetchAll();
        
        $report_data = [];
        
        foreach ($classes as $class) {
            // Get total sessions for this class in the week
            $stmt_sessions = $pdo->prepare("SELECT COUNT(*) FROM attendance_sessions WHERE class_id = ? AND date BETWEEN ? AND ?");
            $stmt_sessions->execute([$class['id'], $start_date, $end_date]);
            $total_sessions = $stmt_sessions->fetchColumn();
            
            // Get students with attendance count for this class
            $sql = "SELECT u.id, u.name, u.email, ? as class_name, COUNT(a.id) as present_count
                    FROM users u 
                    JOIN enrollments e ON u.id = e.student_id 
                    LEFT JOIN attendance a ON u.id = a.student_id 
                    LEFT JOIN attendance_sessions s ON a.session_id = s.id 
                    WHERE e.class_id = ? AND (s.date BETWEEN ? AND ? OR s.date IS NULL)
                    GROUP BY u.id
                    ORDER BY u.name";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$class['class_name'], $class['id'], $start_date, $end_date]);
            $students = $stmt->fetchAll();
            
            // Calculate attendance percentage for each student
            foreach ($students as &$student) {
                $student['attendance_percentage'] = $total_sessions > 0 ? round(($student['present_count'] / $total_sessions) * 100, 1) : 0;
                $student['status'] = $student['present_count'] > 0 ? 'Present' : 'Absent';
                $student['total_sessions'] = $total_sessions;
                $report_data[] = $student;
            }
        }
        
        // Sort by class name then student name
        usort($report_data, function($a, $b) {
            if ($a['class_name'] == $b['class_name']) {
                return strcmp($a['name'], $b['name']);
            }
            return strcmp($a['class_name'], $b['class_name']);
        });
        
    } elseif ($report_type == 'monthly') {
        // Current month: first day to last day
        $start_date = date('Y-m-01');
        $end_date   = date('Y-m-t');
        
        // Get all classes for this lecturer
        $stmt_classes = $pdo->prepare("SELECT id, class_name FROM classes WHERE lecturer_id = ?");
        $stmt_classes->execute([$lecturer_id]);
        $classes = $stmt_classes->fetchAll();
        
        $report_data = [];
        
        foreach ($classes as $class) {
            // Get total sessions for this class in the month
            $stmt_sessions = $pdo->prepare("SELECT COUNT(*) FROM attendance_sessions WHERE class_id = ? AND date BETWEEN ? AND ?");
            $stmt_sessions->execute([$class['id'], $start_date, $end_date]);
            $total_sessions = $stmt_sessions->fetchColumn();
            
            // Get students with attendance count for this class
            $sql = "SELECT u.id, u.name, u.email, ? as class_name, COUNT(a.id) as present_count
                    FROM users u 
                    JOIN enrollments e ON u.id = e.student_id 
                    LEFT JOIN attendance a ON u.id = a.student_id 
                    LEFT JOIN attendance_sessions s ON a.session_id = s.id 
                    WHERE e.class_id = ? AND (s.date BETWEEN ? AND ? OR s.date IS NULL)
                    GROUP BY u.id
                    ORDER BY u.name";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$class['class_name'], $class['id'], $start_date, $end_date]);
            $students = $stmt->fetchAll();
            
            // Calculate attendance percentage for each student
            foreach ($students as &$student) {
                $student['attendance_percentage'] = $total_sessions > 0 ? round(($student['present_count'] / $total_sessions) * 100, 1) : 0;
                $student['status'] = $student['present_count'] > 0 ? 'Present' : 'Absent';
                $student['total_sessions'] = $total_sessions;
                $report_data[] = $student;
            }
        }
        
        // Sort by class name then student name
        usort($report_data, function($a, $b) {
            if ($a['class_name'] == $b['class_name']) {
                return strcmp($a['name'], $b['name']);
            }
            return strcmp($a['class_name'], $b['class_name']);
        });
    }
}
?>

<?php include '../includes/header.php'; ?>

<style>
    .report-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 20px;
        border-radius: 10px;
        margin-bottom: 20px;
    }
    .report-stats {
        background: #f8f9fa;
        padding: 15px;
        border-radius: 8px;
        margin-bottom: 20px;
    }
    .btn-report {
        margin: 5px;
        padding: 10px 20px;
        font-size: 16px;
    }
    .percentage-badge {
        background-color: #28a745;
        color: white;
        padding: 3px 10px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: bold;
        display: inline-block;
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
    .progress {
        height: 5px;
        border-radius: 3px;
        margin-top: 5px;
    }
    .table-class-header {
        background-color: #e9ecef;
        font-weight: bold;
    }
    .class-separator {
        background-color: #f8f9fa;
    }
</style>

<h2><i class="fas fa-chart-line"></i> Attendance Reports - All Classes</h2>

<div class="card mb-4">
    <div class="card-body text-center">
        <h5 class="card-title mb-3">Generate Reports for All Classes</h5>
        <form method="POST" class="d-flex justify-content-center gap-3">
            <button type="submit" name="report_type" value="daily" class="btn btn-primary btn-report">
                <i class="fas fa-calendar-day"></i> Daily Report
            </button>
            <button type="submit" name="report_type" value="weekly" class="btn btn-primary btn-report">
                <i class="fas fa-calendar-week"></i> Weekly Report
            </button>
            <button type="submit" name="report_type" value="monthly" class="btn btn-primary btn-report">
                <i class="fas fa-calendar-alt"></i> Monthly Report
            </button>
        </form>
        <p class="text-muted mt-3">
            <i class="fas fa-info-circle"></i> Reports are automatically generated for the current 
            <?php if(isset($_POST['report_type'])): ?>
                <?= $_POST['report_type'] ?> period
            <?php else: ?>
                day, week, or month
            <?php endif; ?>
        </p>
    </div>
</div>

<?php if ($report_data !== null): ?>
    <?php if (!empty($report_data)): ?>
        <div class="report-header">
            <h3><i class="fas fa-chart-line"></i> <?= ucfirst($report_type) ?> Attendance Report - All Classes</h3>
            <p><strong>Period:</strong> <?= date('M d, Y', strtotime($start_date)) ?> - <?= date('M d, Y', strtotime($end_date)) ?></p>
            <p><strong>Generated:</strong> <?= date('F d, Y h:i A') ?></p>
        </div>
        
        <div class="report-stats">
            <div class="row">
                <div class="col-md-4">
                    <strong><i class="fas fa-users"></i> Total Students:</strong> <?= count($report_data) ?>
                </div>
                <div class="col-md-4">
                    <strong><i class="fas fa-chart-bar"></i> Report Type:</strong> <?= ucfirst($report_type) ?>
                </div>
                <div class="col-md-4">
                    <strong><i class="fas fa-school"></i> Classes:</strong> All Classes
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
                        <th>Class</th>
                        <?php if ($report_type == 'daily'): ?>
                            <th>Status</th>
                            <th>Time Marked</th>
                        <?php else: ?>
                            <th>Present Days</th>
                            <th>Total Sessions</th>
                        <?php endif; ?>
                        <th>Attendance %</th>
                    </thead>
                <tbody>
                    <?php 
                    $counter = 1;
                    $current_class = '';
                    foreach($report_data as $row): 
                        if ($current_class != $row['class_name']) {
                            if ($current_class != '') {
                                echo '<tr class="class-separator"><td colspan="' . ($report_type == 'daily' ? 8 : 8) . '"></td></tr>';
                            }
                            $current_class = $row['class_name'];
                            echo '<tr class="table-class-header">';
                            echo '<td colspan="' . ($report_type == 'daily' ? 8 : 8) . '"><strong><i class="fas fa-chalkboard"></i> Class: ' . htmlspecialchars($current_class) . '</strong></td>';
                            echo '</tr>';
                        }
                    ?>
                        <tr>
                            <td><?= $counter++ ?> 
                            <td><i class="fas fa-user-graduate"></i> <?= htmlspecialchars($row['name']) ?> 
                            <td><?= htmlspecialchars($row['email']) ?> 
                            <td><?= htmlspecialchars($row['class_name']) ?> 
                            <?php if ($report_type == 'daily'): ?>
                                <td>
                                    <?php if($row['status'] == 'Present'): ?>
                                        <span class="present-badge">
                                            <i class="fas fa-check-circle"></i> Present
                                        </span>
                                    <?php else: ?>
                                        <span class="absent-badge">
                                            <i class="fas fa-times-circle"></i> Absent
                                        </span>
                                    <?php endif; ?>
                                 
                                <td><?= $row['timestamp'] ? date('h:i A', strtotime($row['timestamp'])) : '—' ?> 
                            <?php else: ?>
                                <td><strong><?= $row['present_count'] ?? 0 ?></strong> days 
                                <td><?= $row['total_sessions'] ?? 0 ?> 
                            <?php endif; ?>
                            <td>
                                <span class="percentage-badge">
                                    <?= $row['attendance_percentage'] ?>%
                                </span>
                                <div class="progress">
                                    <div class="progress-bar bg-success" style="width: <?= $row['attendance_percentage'] ?>%"></div>
                                </div>
                             
                            </tr>
                    <?php endforeach; ?>
                </tbody>
             </table>
        </div>
        
        <div class="mt-3">
            <a href="download_report.php?report_type=<?= $report_type ?>&start_date=<?= $start_date ?>&end_date=<?= $end_date ?>&format=csv" class="btn btn-success">
                <i class="fas fa-file-csv"></i> Download CSV
            </a>
            <a href="download_report.php?report_type=<?= $report_type ?>&start_date=<?= $start_date ?>&end_date=<?= $end_date ?>&format=pdf" class="btn btn-danger">
                <i class="fas fa-file-pdf"></i> Download PDF
            </a>
        </div>
        
    <?php else: ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i> No attendance records found for the selected period.
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>