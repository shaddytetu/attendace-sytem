<?php
if (!isLoggedIn()) {
    redirect('login.php');
}
if (!isAdmin() && strpos($_SERVER['SCRIPT_NAME'], '/admin/') !== false) {
    redirect('student/index.php');
}
?>