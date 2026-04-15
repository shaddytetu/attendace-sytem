<?php
require_once '../config.php';
require_once '../includes/auth.php';

$report_type = $_GET['report_type'] ?? 'daily';
$format      = $_GET['format'] ?? 'csv';
$start_date  = $_GET['start_date'] ?? null;
$end_date    = $_GET['end_date'] ?? null;
$lecturer_id = $_SESSION['user_id'];

// If start/end not provided, calculate based on current date
if (!$start_date || !$end_date) {
    $today = date('Y-m-d');
    if ($report_type == 'daily') {
        $start_date = $today;
        $end_date   = $today;
    } elseif ($report_type == 'weekly') {
        $start_date = date('Y-m-d', strtotime('monday this week'));
        $end_date   = date('Y-m-d', strtotime('sunday this week'));
    } elseif ($report_type == 'monthly') {
        $start_date = date('Y-m-01');
        $end_date   = date('Y-m-t');
    }
}

// Fetch data based on report type
if ($report_type == 'daily') {
    // Get all students with attendance for today across all classes of this lecturer
    $sql = "SELECT u.name, u.email, c.class_name, 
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
    $data = $stmt->fetchAll();
    
    $headers = ['Student Name', 'Email', 'Class', 'Status', 'Time Marked'];
    $title = "Daily Attendance Report - All Classes";
    
} else {
    // weekly or monthly
    // Get all classes for this lecturer
    $stmt_classes = $pdo->prepare("SELECT id, class_name FROM classes WHERE lecturer_id = ?");
    $stmt_classes->execute([$lecturer_id]);
    $classes = $stmt_classes->fetchAll();
    
    $data = [];
    
    foreach ($classes as $class) {
        // Get total sessions for this class in the period
        $stmt_sessions = $pdo->prepare("SELECT COUNT(*) FROM attendance_sessions WHERE class_id = ? AND date BETWEEN ? AND ?");
        $stmt_sessions->execute([$class['id'], $start_date, $end_date]);
        $total_sessions = $stmt_sessions->fetchColumn();
        
        // Get students with attendance count for this class
        $sql = "SELECT u.name, u.email, ? as class_name, COUNT(a.id) as present_count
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
        foreach ($students as $student) {
            $student['percentage'] = $total_sessions > 0 ? round(($student['present_count'] / $total_sessions) * 100, 1) : 0;
            $student['total_sessions'] = $total_sessions;
            $data[] = $student;
        }
    }
    
    // Sort by class name then student name
    usort($data, function($a, $b) {
        if ($a['class_name'] == $b['class_name']) {
            return strcmp($a['name'], $b['name']);
        }
        return strcmp($a['class_name'], $b['class_name']);
    });
    
    $headers = ['Student Name', 'Email', 'Class', 'Present Days', 'Total Sessions', 'Attendance %'];
    $title = ucfirst($report_type) . " Attendance Report - All Classes";
}

if ($format == 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="attendance_report_' . $report_type . '_' . date('Y-m-d') . '.csv"');
    $output = fopen('php://output', 'w');
    
    // Add report header information
    fputcsv($output, [$title]);
    fputcsv($output, ['Period: ' . date('M d, Y', strtotime($start_date)) . ' - ' . date('M d, Y', strtotime($end_date))]);
    fputcsv($output, ['Generated: ' . date('Y-m-d H:i:s')]);
    fputcsv($output, []);
    fputcsv($output, $headers);
    
    // Add data rows
    foreach ($data as $row) {
        if ($report_type == 'daily') {
            fputcsv($output, [
                $row['name'], 
                $row['email'], 
                $row['class_name'], 
                $row['status'], 
                $row['timestamp'] ? date('h:i A', strtotime($row['timestamp'])) : 'Not Marked'
            ]);
        } else {
            fputcsv($output, [
                $row['name'], 
                $row['email'], 
                $row['class_name'], 
                $row['present_count'], 
                $row['total_sessions'], 
                $row['percentage'] . '%'
            ]);
        }
    }
    fclose($output);
    exit;
    
} elseif ($format == 'pdf') {
    $fpdf_path = '../includes/fpdf.php';
    if (!file_exists($fpdf_path)) {
        die('Error: FPDF library not found. Please download it from http://www.fpdf.org/ and place it in the includes folder as fpdf.php');
    }
    require_once $fpdf_path;
    
    $pdf = new FPDF();
    $pdf->AddPage();
    
    // Title
    $pdf->SetFont('Arial', 'B', 16);
    $pdf->Cell(0, 10, $title, 0, 1, 'C');
    $pdf->SetFont('Arial', '', 10);
    $pdf->Cell(0, 6, 'Period: ' . date('M d, Y', strtotime($start_date)) . ' - ' . date('M d, Y', strtotime($end_date)), 0, 1, 'C');
    $pdf->Cell(0, 6, 'Generated: ' . date('Y-m-d H:i:s'), 0, 1, 'C');
    $pdf->Ln(10);
    
    // Table headers
    $pdf->SetFont('Arial', 'B', 9);
    if ($report_type == 'daily') {
        $col_widths = [50, 60, 40, 25, 25];
        foreach ($headers as $i => $header) {
            $pdf->Cell($col_widths[$i], 10, $header, 1);
        }
        $pdf->Ln();
        
        // Table data
        $pdf->SetFont('Arial', '', 8);
        foreach ($data as $row) {
            $pdf->Cell(50, 8, $row['name'], 1);
            $pdf->Cell(60, 8, $row['email'], 1);
            $pdf->Cell(40, 8, $row['class_name'], 1);
            $pdf->Cell(25, 8, $row['status'], 1);
            $pdf->Cell(25, 8, $row['timestamp'] ? date('h:i A', strtotime($row['timestamp'])) : '-', 1);
            $pdf->Ln();
        }
    } else {
        $col_widths = [45, 50, 40, 25, 25, 20];
        foreach ($headers as $i => $header) {
            $pdf->Cell($col_widths[$i], 10, $header, 1);
        }
        $pdf->Ln();
        
        // Table data
        $pdf->SetFont('Arial', '', 8);
        foreach ($data as $row) {
            $pdf->Cell(45, 8, $row['name'], 1);
            $pdf->Cell(50, 8, $row['email'], 1);
            $pdf->Cell(40, 8, $row['class_name'], 1);
            $pdf->Cell(25, 8, $row['present_count'], 1);
            $pdf->Cell(25, 8, $row['total_sessions'], 1);
            $pdf->Cell(20, 8, $row['percentage'] . '%', 1);
            $pdf->Ln();
        }
    }
    
    $pdf->Output('D', 'attendance_report_' . $report_type . '_' . date('Y-m-d') . '.pdf');
    exit;
}
?>