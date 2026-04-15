<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $role = $_POST['role'];

    // Backend email validation (mandatory for security)
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email address. Please enter a valid email to register.";
    } else {
        // Check if email already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = "Email already registered";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
            if ($stmt->execute([$name, $email, $hashed_password, $role])) {
                header('Location: login.php');
                exit;
            } else {
                $error = "Registration failed";
            }
        }
    }
}
?>

<?php include 'includes/header.php'; ?>
<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">User Registration</div>
                <div class="card-body">
                    <?php if(isset($error)): ?>
                        <div class="alert alert-danger"><?= $error ?></div>
                    <?php endif; ?>
                    
                    <!-- Frontend validation with JavaScript -->
                    <form method="POST" id="registrationForm" onsubmit="return validateEmail()">
                        <div class="mb-3">
                            <label>Full Name</label>
                            <input type="text" name="name" id="name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label>Email</label>
                            <input type="email" name="email" id="email" class="form-control" required>
                            <div id="emailError" class="text-danger small mt-1" style="display: none;"></div>
                        </div>
                        <div class="mb-3">
                            <label>Password</label>
                            <input type="password" name="password" id="password" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label>Role</label>
                            <select name="role" class="form-control" required>
                                <option value="">-- Select Role --</option>
                                <option value="student">Student</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-success">Register</button>
                        <a href="login.php" class="btn btn-link">Already have an account? Login</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function validateEmail() {
    var email = document.getElementById('email').value.trim();
    var emailError = document.getElementById('emailError');
    
    // Regular expression for email validation
    var emailPattern = /^[^\s@]+@([^\s@]+\.)+[^\s@]+$/;
    
    if (!emailPattern.test(email)) {
        emailError.innerHTML = "Invalid email address. Please enter a valid email to register.";
        emailError.style.display = "block";
        document.getElementById('email').focus();
        return false;
    }
    
    emailError.style.display = "none";
    return true;
}

// Real-time validation as user types
document.getElementById('email').addEventListener('input', function() {
    var email = this.value.trim();
    var emailPattern = /^[^\s@]+@([^\s@]+\.)+[^\s@]+$/;
    var emailError = document.getElementById('emailError');
    
    if (email !== "" && !emailPattern.test(email)) {
        emailError.innerHTML = "Invalid email address. Please enter a valid email to register.";
        emailError.style.display = "block";
    } else {
        emailError.style.display = "none";
    }
});
</script>

<?php include 'includes/footer.php'; ?>