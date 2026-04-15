<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: ../login.php');
    exit;
}

require_once '../config.php';
require_once '../includes/auth.php';

$student_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT c.* FROM classes c JOIN enrollments e ON c.id = e.class_id WHERE e.student_id = ?");
$stmt->execute([$student_id]);
$classes = $stmt->fetchAll();

// Check for active notifications
$stmt = $pdo->prepare("
    SELECT n.id as notification_id, n.session_id, s.session_code, s.class_id, c.class_name 
    FROM student_notifications n 
    JOIN attendance_sessions s ON n.session_id = s.id 
    JOIN classes c ON s.class_id = c.id 
    WHERE n.student_id = ? AND n.is_dismissed = FALSE AND s.status = 'active'
");
$stmt->execute([$student_id]);
$active_notification = $stmt->fetch();
?>

<?php include '../includes/header.php'; ?>

<?php if($active_notification): ?>
<div id="attendancePopup" class="attendance-popup">
    <div class="popup-content">
        <h3>📢 Attendance Session Active!</h3>
        <p><strong>Class:</strong> <?= htmlspecialchars($active_notification['class_name']) ?></p>
        <p>Please mark your attendance now by clicking the button below.</p>
        <button onclick="markAttendance(<?= $active_notification['notification_id'] ?>, <?= $active_notification['session_id'] ?>)" class="btn btn-success btn-lg" id="presentBtn">✓ Present</button>
        <div id="loadingMessage" style="display: none; margin-top: 10px; color: #666;">
            <i class="fas fa-spinner fa-spin"></i> Processing...
        </div>
    </div>
</div>
<?php endif; ?>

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
    
    /* Attendance Popup Styles */
    .attendance-popup {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0,0,0,0.8);
        z-index: 9999;
        display: flex;
        justify-content: center;
        align-items: center;
        animation: fadeIn 0.3s ease-in;
    }

    .popup-content {
        background: white;
        padding: 40px;
        border-radius: 15px;
        text-align: center;
        box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        max-width: 450px;
        width: 90%;
        animation: slideDown 0.3s ease-out;
    }

    .popup-content h3 {
        color: #28a745;
        margin-bottom: 20px;
        font-size: 24px;
    }

    .popup-content p {
        margin: 15px 0;
        font-size: 16px;
        color: #333;
    }

    .popup-content button {
        margin-top: 20px;
        padding: 12px 40px;
        font-size: 18px;
        font-weight: bold;
        cursor: pointer;
        transition: transform 0.2s;
    }

    .popup-content button:hover {
        transform: scale(1.05);
    }

    .popup-content button:disabled {
        opacity: 0.6;
        cursor: not-allowed;
        transform: none;
    }

    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }

    @keyframes slideDown {
        from {
            transform: translateY(-50px);
            opacity: 0;
        }
        to {
            transform: translateY(0);
            opacity: 1;
        }
    }
</style>

<h2>Student Dashboard</h2>
<div class="row mt-4">
    <div class="col-md-4 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <h5 class="card-title">Join a Class</h5>
                <p class="card-text">Enter a class code to enroll</p>
                <a href="join_class.php" class="btn btn-primary">Join</a>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <h5 class="card-title">Attendance History</h5>
                <p class="card-text">View your attendance records</p>
                <a href="attendance_history.php" class="btn btn-primary">View</a>
            </div>
        </div>
    </div>
</div>

<h3 class="mt-5">Your Classes</h3>
<table class="table table-bordered">
    <thead>
        <tr>
            <th>Class Name</th>
            <th>Class Code</th>
            <th>Lecturer</th>
         </thead>
    <tbody>
        <?php foreach($classes as $class): ?>
            <?php
            $stmt2 = $pdo->prepare("SELECT name FROM users WHERE id = ?");
            $stmt2->execute([$class['lecturer_id']]);
            $lecturer = $stmt2->fetchColumn();
            ?>
            <tr>
                <td><?= htmlspecialchars($class['class_name']) ?>\<
                <td><?= $class['class_code'] ?>\<
                <td><?= $lecturer ?>\<
               </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<script>
let isProcessing = false;

function markAttendance(notificationId, sessionId) {
    // Prevent multiple clicks
    if (isProcessing) {
        return;
    }
    
    // Get the button element
    const button = document.getElementById('presentBtn');
    const loadingMsg = document.getElementById('loadingMessage');
    
    // Disable button and show loading
    isProcessing = true;
    button.disabled = true;
    button.style.display = 'none';
    loadingMsg.style.display = 'block';
    
    // Send AJAX request
    fetch('mark_attendance_ajax.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'notification_id=' + notificationId + '&session_id=' + sessionId
    })
    .then(response => {
        // Check if response is ok
        if (!response.ok) {
            throw new Error('HTTP error, status = ' + response.status);
        }
        return response.json();
    })
    .then(data => {
        // Check if success
        if (data.success === true) {
            // Hide the popup
            const popup = document.getElementById('attendancePopup');
            if (popup) {
                popup.style.display = 'none';
            }
            
            // Show success message
            alert('✓ Attendance marked successfully!');
            
            // Refresh the page
            location.reload();
        } else {
            // Show error message
            alert('✗ ' + (data.message || 'Failed to mark attendance'));
            
            // Reset button
            button.disabled = false;
            button.style.display = 'inline-block';
            loadingMsg.style.display = 'none';
            isProcessing = false;
        }
    })
    .catch(error => {
        console.error('Attendance error:', error);
        alert('✗ Connection error. Please try again.\n\nDetails: ' + error.message);
        
        // Reset button
        button.disabled = false;
        button.style.display = 'inline-block';
        loadingMsg.style.display = 'none';
        isProcessing = false;
    });
}

// Auto-refresh every 10 seconds
let refreshInterval = setInterval(function() {
    location.reload();
}, 10000);

// Clear interval on page unload
window.addEventListener('beforeunload', function() {
    clearInterval(refreshInterval);
});
</script>

<?php include '../includes/footer.php'; ?>