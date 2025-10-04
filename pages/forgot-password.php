<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../includes/config.php';

$error = $success = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $phone_number = trim($_POST['phone_number']);
    
    if (empty($phone_number)) {
        $error = "Please enter your phone number.";
    } else {
        // Check if phone number exists
        $sql = "SELECT id FROM users WHERE phone_number = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "s", $phone_number);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        
        if (mysqli_stmt_num_rows($stmt) > 0) {
            // In a real application, you would:
            // 1. Generate a reset token
            // 2. Send it via SMS
            // 3. Create a reset password page
            // For this demo, we'll just show a success message
            $success = "If an account exists with this phone number, you will receive a password reset SMS shortly.";
        } else {
            $success = "If an account exists with this phone number, you will receive a password reset SMS shortly.";
            // We show the same message even if the account doesn't exist for security
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Forgot Password - Mulika</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../assets/auth-style.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-header">
            <h2>Reset Password</h2>
            <p>Enter your phone number to reset your password</p>
        </div>
        
        <?php if (!empty($error)): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
            <div class="success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <div class="form-group">
                <label>Phone Number</label>
                <input type="tel" name="phone_number" required placeholder="Enter your registered phone number">
            </div>
            
            <button type="submit" class="btn">Reset Password</button>
        </form>
        
        <div class="auth-links">
            <a href="login.php">Back to Login</a>
        </div>
    </div>
</body>
</html>
