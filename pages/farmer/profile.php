<?php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

// Ensure user is logged in and is a farmer
requireRole('Farmer');

$farmer_id = $_SESSION['user_id'];
$success = $error = '';

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $full_name = trim($_POST['full_name']);
    $phone_number = trim($_POST['phone_number']);
    $email = trim($_POST['email']);
    $current_password = trim($_POST['current_password']);
    $new_password = trim($_POST['new_password']);
    $confirm_password = trim($_POST['confirm_password']);
    
    // Get current user data
    $sql = "SELECT password FROM users WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $farmer_id);
    mysqli_stmt_execute($stmt);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    
    if (!empty($new_password)) {
        // Validate current password
        if (!password_verify($current_password, $user['password'])) {
            $error = "Current password is incorrect.";
        } elseif ($new_password !== $confirm_password) {
            $error = "New passwords do not match.";
        } elseif (strlen($new_password) < 6) {
            $error = "New password must be at least 6 characters long.";
        }
    }
    
    if (empty($error)) {
        if (!empty($new_password)) {
            // Update with new password
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $sql = "UPDATE users SET full_name=?, phone_number=?, email=?, password=? WHERE id=?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "ssssi", $full_name, $phone_number, $email, $hashed_password, $farmer_id);
        } else {
            // Update without changing password
            $sql = "UPDATE users SET full_name=?, phone_number=?, email=? WHERE id=?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "sssi", $full_name, $phone_number, $email, $farmer_id);
        }
        
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['full_name'] = $full_name;
            $success = "Profile updated successfully!";
        } else {
            $error = "Error updating profile.";
        }
    }
}

// Get user data
$sql = "SELECT * FROM users WHERE id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $farmer_id);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

$page_title = 'Profile Settings';
require_once 'header.php';
?>

<style>
    .profile-container {
        max-width: 600px;
        margin: 0 auto;
    }

    .profile-section {
        background: white;
        padding: 30px;
        border-radius: 8px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        margin-bottom: 20px;
    }

    .profile-section h2 {
        margin: 0 0 20px;
        padding-bottom: 10px;
        border-bottom: 2px solid var(--primary-color);
    }

    .form-divider {
        margin: 30px 0;
        border-top: 1px solid #eee;
        position: relative;
    }

    .form-divider span {
        position: absolute;
        top: -10px;
        left: 50%;
        transform: translateX(-50%);
        background: white;
        padding: 0 10px;
        color: #666;
    }

    .password-requirements {
        font-size: 0.9em;
        color: #666;
        margin-top: 20px;
        padding: 15px;
        background: rgba(0,0,139,0.05);
        border-radius: 4px;
    }

    .password-requirements ul {
        margin: 10px 0 0;
        padding-left: 20px;
    }

    .password-requirements li {
        margin: 5px 0;
    }
</style>

<div class="profile-container">
    <div class="profile-section">
        <h2>Profile Settings</h2>
        
        <?php if (!empty($error)): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
            <div class="success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <form method="post">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="full_name" required 
                       value="<?php echo htmlspecialchars($user['full_name']); ?>">
            </div>
            
            <div class="form-group">
                <label>Phone Number</label>
                <input type="tel" name="phone_number" required 
                       value="<?php echo htmlspecialchars($user['phone_number']); ?>">
            </div>
            
            <div class="form-group">
                <label>Email (Optional)</label>
                <input type="email" name="email" 
                       value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>">
            </div>
            
            <div class="form-divider">
                <span>Change Password</span>
            </div>
            
            <div class="form-group">
                <label>Current Password</label>
                <input type="password" name="current_password">
            </div>
            
            <div class="form-group">
                <label>New Password</label>
                <input type="password" name="new_password">
            </div>
            
            <div class="form-group">
                <label>Confirm New Password</label>
                <input type="password" name="confirm_password">
            </div>
            
            <div class="password-requirements">
                <strong>Password Requirements:</strong>
                <ul>
                    <li>At least 6 characters long</li>
                    <li>Include both letters and numbers</li>
                    <li>Case sensitive</li>
                </ul>
            </div>
            
            <button type="submit" class="btn" style="margin-top: 20px;">Save Changes</button>
        </form>
    </div>
</div>

<?php require_once 'footer.php'; ?>
