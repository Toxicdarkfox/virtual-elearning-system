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
$username_val = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username_val = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username_val) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        try {
            // Find user by username or email
            $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? OR email = ?');
            $stmt->execute([$username_val, $username_val]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                // Set session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];
                
                // Redirect based on role
                if ($user['role'] === 'teacher') {
                    header('Location: admin_dashboard.php');
                } else {
                    header('Location: dashboard.php');
                }
                exit;
            } else {
                $error = 'Invalid username/email or password.';
            }
        } catch (PDOException $e) {
            $error = 'An error occurred. Please try again later.';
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
                <i data-lucide="graduation-cap"></i>
            </div>
            <h2>Welcome Back</h2>
            <p style="color: var(--text-secondary); font-size: 0.9rem;">Sign in to continue your learning journey</p>
        </div>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger" id="login-error-alert">
                <i data-lucide="alert-circle" style="display:inline-block; vertical-align:middle; width:16px; margin-right:4px;"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <form action="login.php" method="POST" id="login-form">
            <div class="form-group">
                <label for="username">Username or Email</label>
                <input type="text" name="username" id="username" class="form-control" value="<?php echo htmlspecialchars($username_val); ?>" required placeholder="Enter username or email">
            </div>
            
            <div class="form-group" style="margin-bottom: 2rem;">
                <label for="password">Password</label>
                <input type="password" name="password" id="password" class="form-control" required placeholder="Enter your password">
            </div>
            
            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 0.8rem;" id="login-submit-btn">
                Sign In
            </button>
        </form>
        
        <div class="auth-footer">
            Don't have an account? <a href="register.php" id="link-to-register">Register here</a>
        </div>
        
        <!-- Mock Logins Tip Box for Testing -->
        <div style="margin-top: 1.5rem; padding: 1rem; background: rgba(255,255,255,0.02); border: 1px solid var(--border-color); border-radius: var(--radius-md); font-size: 0.8rem; color: var(--text-muted);">
            <p style="font-weight: 600; color: var(--text-secondary); margin-bottom: 0.3rem;">Mock Credentials (XAMPP Setup):</p>
            <p><strong>Student:</strong> student / student123</p>
            <p><strong>Teacher:</strong> teacher / teacher123</p>
        </div>
    </div>
</div>

<?php
require_once 'includes/footer.php';
?>
