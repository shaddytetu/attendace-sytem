<?php
/**
 * AJAX endpoint for marking attendance via popup notification
 */

// Set JSON header before anything else to ensure proper content type
header('Content-Type: application/json');

// Suppress any output errors
ob_start();

session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    ob_clean();
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once '../config.php';
ob_clean();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

try {
    $student_id = $_SESSION['user_id'];
    $notification_id = $_POST['notification_id'] ?? 0;
    $session_id = $_POST['session_id'] ?? 0;

    // Validate inputs
    if (!$notification_id || !$session_id) {
        echo json_encode(['success' => false, 'message' => 'Missing required data']);
        exit;
    }

    // Verify notification exists and belongs to this student
    $stmt = $pdo->prepare("SELECT * FROM student_notifications WHERE id = ? AND student_id = ? AND is_dismissed = FALSE");
    $stmt->execute([$notification_id, $student_id]);
    $notification = $stmt->fetch();

    if (!$notification) {
        echo json_encode(['success' => false, 'message' => 'Invalid or already processed notification']);
        exit;
    }

    // Verify session is still active
    $stmt = $pdo->prepare("SELECT status FROM attendance_sessions WHERE id = ? AND status = 'active'");
    $stmt->execute([$session_id]);
    $session = $stmt->fetch();

    if (!$session) {
        echo json_encode(['success' => false, 'message' => 'This attendance session has ended.']);
        exit;
    }

    // Check if attendance already marked
    $stmt = $pdo->prepare("SELECT id FROM attendance WHERE student_id = ? AND session_id = ?");
    $stmt->execute([$student_id, $session_id]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Attendance already marked for this session.']);
        exit;
    }

    // Mark attendance
    $stmt = $pdo->prepare("INSERT INTO attendance (student_id, session_id) VALUES (?, ?)");
    if ($stmt->execute([$student_id, $session_id])) {
        // Mark notification as dismissed
        $stmt = $pdo->prepare("UPDATE student_notifications SET is_dismissed = TRUE WHERE id = ?");
        $stmt->execute([$notification_id]);
        
        // Return success response
        echo json_encode(['success' => true, 'message' => 'Attendance marked successfully']);
        exit;
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to save attendance']);
        exit;
    }

} catch(Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    exit;
}
?>