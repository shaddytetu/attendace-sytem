<?php
require_once '../config.php';
require_once '../includes/auth.php';

$session_id = $_GET['id'] ?? 0;

if (!$session_id) {
    $_SESSION['error'] = "Invalid session ID";
    header('Location: sessions.php');
    exit;
}

// Verify session exists and belongs to a class owned by this lecturer
$stmt = $pdo->prepare("
    SELECT s.id, s.status, c.class_name, c.id as class_id
    FROM attendance_sessions s
    JOIN classes c ON s.class_id = c.id
    WHERE s.id = ? AND c.lecturer_id = ?
");
$stmt->execute([$session_id, $_SESSION['user_id']]);
$session = $stmt->fetch();

if (!$session) {
    $_SESSION['error'] = "Session not found or you don't have permission to end it";
    header('Location: sessions.php');
    exit;
}

// Check if session is already ended
if ($session['status'] == 'ended') {
    $_SESSION['info'] = "This session has already been ended";
    header('Location: sessions.php');
    exit;
}

// Update session status to ended
$stmt = $pdo->prepare("UPDATE attendance_sessions SET status = 'ended' WHERE id = ?");
if ($stmt->execute([$session_id])) {
    // Clear all notifications for this session
    $stmt = $pdo->prepare("DELETE FROM student_notifications WHERE session_id = ?");
    $stmt->execute([$session_id]);
    
    $_SESSION['success'] = "Attendance session ended successfully! Students can no longer mark attendance for " . htmlspecialchars($session['class_name']);
} else {
    $_SESSION['error'] = "Failed to end session. Please try again.";
}

// Redirect back to sessions page (which exists in admin folder)
header('Location: sessions.php');
exit;
?>