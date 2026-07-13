<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Get current page name for active class in nav
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Edu Sys - Virtual E-Learning System</title>
    
    <!-- Meta Descriptions for SEO -->
    <meta name="description" content="An interactive e-learning platform teaching Chemistry, Physics, Biology, and English concepts to Senior Secondary School Students with virtual laboratory simulations and live quizzes.">
    <meta name="keywords" content="e-learning, high school science, virtual lab, physics simulator, chemistry lab, biology explorer, english tenses builder">
    
    <!-- Style Sheets -->
    <link rel="stylesheet" href="css/style.css">
    
    <!-- Lucide Icons CDN -->
    <script src="https://unpkg.com/lucide@latest"></script>
    
    <!-- Inline Script to set theme early to avoid flashing -->
    <script>
        const savedTheme = localStorage.getItem('theme') || 'dark';
        document.documentElement.setAttribute('data-theme', savedTheme);
    </script>
</head>
<body>
    <div class="app-container">
        <!-- Main Navigation Bar -->
        <nav class="navbar" id="app-navbar">
            <a href="index.php" class="nav-brand" id="logo-link">
                <i data-lucide="graduation-cap"></i>
                E-Edu Sys<span>.</span>
            </a>
            
            <ul class="nav-links">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <li>
                        <a href="dashboard.php" class="<?php echo ($current_page == 'dashboard.php' || $current_page == 'subject.php' || $current_page == 'lesson.php' || $current_page == 'quiz.php') ? 'active' : ''; ?>" id="nav-dashboard">
                            <i data-lucide="layout-dashboard" style="display:inline-block; vertical-align:middle; width:16px; margin-right:4px;"></i> Dashboard
                        </a>
                    </li>
                    <?php if ($_SESSION['role'] === 'teacher'): ?>
                        <li>
                            <a href="admin_dashboard.php" class="<?php echo ($current_page == 'admin_dashboard.php' || $current_page == 'admin_manage_content.php') ? 'active' : ''; ?>" id="nav-teacher-panel">
                                <i data-lucide="users" style="display:inline-block; vertical-align:middle; width:16px; margin-right:4px;"></i> Teacher Panel
                            </a>
                        </li>
                    <?php endif; ?>
                <?php else: ?>
                    <li><a href="index.php" class="<?php echo ($current_page == 'index.php') ? 'active' : ''; ?>" id="nav-home">Home</a></li>
                <?php endif; ?>
            </ul>
            
            <div class="nav-actions">
                <!-- Theme Toggle -->
                <button id="theme-toggle" class="theme-toggle-btn" aria-label="Toggle light and dark theme" id="nav-theme-toggle">
                    <!-- Icon replaced by javascript -->
                    <i data-lucide="sun"></i>
                </button>
                
                <?php if (isset($_SESSION['user_id'])): ?>
                    <span style="font-size: 0.9rem; color: var(--text-secondary);" id="nav-user-greeting">
                        Hi, <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong> 
                        <span class="badge <?php echo $_SESSION['role'] === 'teacher' ? 'badge-teacher' : 'badge-student'; ?>">
                            <?php echo ucfirst($_SESSION['role']); ?>
                        </span>
                    </span>
                    <a href="logout.php" class="btn btn-secondary" id="nav-logout-btn">
                        <i data-lucide="log-out" style="width:16px;"></i> Logout
                    </a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-secondary" id="nav-login-btn">Login</a>
                    <a href="register.php" class="btn btn-primary" id="nav-register-btn">Get Started</a>
                <?php endif; ?>
            </div>
        </nav>
        
        <!-- Opening main body tag (closed in footer) -->
        <main class="main-content">
