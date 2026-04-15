<?php require_once 'config.php'; ?>
<?php include 'includes/header.php'; ?>
<style>
    body {
        background-image: url('istockphoto-1919863292-1024x1024.jpg');
        background-size: cover;
        background-position: center;
        background-repeat: no-repeat;
        background-attachment: fixed;
        margin: 0;
        padding: 0;
    }
</style>
<div class="container mt-5">
    <div class="jumbotron text-center">
        <h1 class="display-4">Automated Attendance Management System</h1>
        <p class="lead">Secure, fast, and accurate attendance tracking</p>
        <hr class="my-4">
        <p>Login or register to get started</p>
        <a class="btn btn-primary btn-lg" href="login.php" role="button">Login</a>
        <a class="btn btn-success btn-lg" href="register.php" role="button">Register</a>
    </div>
</div>
<?php include 'includes/footer.php'; ?>