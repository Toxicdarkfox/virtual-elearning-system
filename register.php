<?php
require_once 'config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'teacher') {
        header('Location: admin_dashboard.php');
    } else {
        header('Location: dashboard.php');
    }
    exit;
}

$error = '';
$success = '';
$username_val = '';
$email_val = '';
$role_val = 'student';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username_val = trim($_POST['username'] ?? '');
    $email_val = trim($_POST['email'] ?? '');
    $role_val = $_POST['role'] ?? 'student';
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (empty($username_val) || empty($email_val) || empty($password) || empty($confirm_password)) {
        $error = 'Please fill in all fields.';
    } elseif (!filter_var($email_val, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email address format.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } elseif (!in_array($role_val, ['student', 'teacher'])) {
        $error = 'Invalid user role selected.';
    } else {
        try {
            // Check if username or email already exists
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ? OR email = ?');
            $stmt->execute([$username_val, $email_val]);
            $exists = $stmt->fetchColumn();
            
            if ($exists > 0) {
                $error = 'Username or email already registered.';
            } else {
                // Hash the password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                // Insert new user
                $insert = $pdo->prepare('INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)');
                $insert->execute([$username_val, $email_val, $hashed_password, $role_val]);
                
                // Log the user in automatically
                $new_id = $pdo->lastInsertId();
                $_SESSION['user_id'] = $new_id;
                $_SESSION['username'] = $username_val;
                $_SESSION['email'] = $email_val;
                $_SESSION['role'] = $role_val;
                
                // Redirect
                if ($role_val === 'teacher') {
                    header('Location: admin_dashboard.php');
                } else {
                    header('Location: dashboard.php');
                }
                exit;
            }
        } catch (PDOException $e) {
            $error = 'Registration failed. Please try again.';
        }
    }
}

// Include header
require_once 'includes/header.php';
?>

<div class="auth-wrapper">
    <div class="auth-card fade-in">
        <div class="auth-header">
            <div class="auth-logo">
                <i data-lucide="user-plus"></i>
            </div>
            <h2>Create Account</h2>
            <p style="color: var(--text-secondary); font-size: 0.9rem;">Join E-Edu Sys E-Learning platform today</p>
        </div>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger" id="register-error-alert">
                <i data-lucide="alert-circle" style="display:inline-block; vertical-align:middle; width:16px; margin-right:4px;"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <form action="register.php" method="POST" id="register-form">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" name="username" id="username" class="form-control" value="<?php echo htmlspecialchars($username_val); ?>" required placeholder="e.g. janesmith">
            </div>
            
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" name="email" id="email" class="form-control" value="<?php echo htmlspecialchars($email_val); ?>" required placeholder="e.g. jane@example.com">
            </div>
            
            <div class="form-group">
                <label for="role">Register As</label>
                <select name="role" id="role" class="form-control form-select" required>
                    <option value="student" <?php echo ($role_val === 'student') ? 'selected' : ''; ?>>Student</option>
                    <option value="teacher" <?php echo ($role_val === 'teacher') ? 'selected' : ''; ?>>Teacher / Educator</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" name="password" id="password" class="form-control" required placeholder="Minimum 6 characters">
            </div>
            
            <div class="form-group" style="margin-bottom: 2rem;">
                <label for="confirm_password">Confirm Password</label>
                <input type="password" name="confirm_password" id="confirm_password" class="form-control" required placeholder="Re-enter your password">
            </div>
            
            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 0.8rem;" id="register-submit-btn">
                Register & Sign In
            </button>
        </form>
        
        <div class="auth-footer">
            Already have an account? <a href="login.php" id="link-to-login">Sign in here</a>
        </div>
    </div>
</div>

<?php
require_once 'includes/footer.php';
?>
