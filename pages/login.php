<?php
session_start();
require_once '../includes/config.php';

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $phone_number = trim($_POST['phone_number']);
    $password = trim($_POST['password']);
    
    if (empty($phone_number) || empty($password)) {
        $error = "Please enter both phone number and password.";
    } else {
        $sql = "SELECT id, full_name, role, password FROM users WHERE phone_number = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "s", $phone_number);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if ($row = mysqli_fetch_assoc($result)) {
            if (password_verify($password, $row['password'])) {
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['full_name'] = $row['full_name'];
                $_SESSION['role'] = $row['role'];
                
                // Redirect based on role
                switch ($row['role']) {
                    case 'Admin':
                        header("Location: admin/dashboard.php");
                        break;
                    case 'Farmer':
                        header("Location: farmer/dashboard.php");
                        break;
                    case 'Buyer':
                        header("Location: buyer/dashboard.php");
                        break;
                }
                exit;
            } else {
                $error = "Invalid password.";
            }
        } else {
            $error = "No account found with that phone number.";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Login - Mulika</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../assets/auth-style.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-header">
            <h2>Welcome Back</h2>
            <p>Login to access your account</p>
        </div>
        
        <?php if (!empty($error)): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <div class="form-group">
                <label>Phone Number</label>
                <input type="tel" name="phone_number" required placeholder="Enter your phone number">
            </div>
            
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required placeholder="Enter your password">
            </div>
            
            <button type="submit" class="btn">Login</button>
        </form>
        
        <div class="auth-links">
            <a href="forgot-password.php">Forgot Password?</a>
            <a href="register.php">Register Now</a>
        </div>
    </div>
</body>
</html>
