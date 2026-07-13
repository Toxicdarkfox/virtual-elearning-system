<?php
require_once 'config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Security Check: Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Security Check: Redirect if not a teacher/educator
if ($_SESSION['role'] !== 'teacher') {
    header('Location: dashboard.php');
    exit;
}

try {
    // 1. Calculate General Stats
    // Total Students registered
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'");
    $total_students = $stmt->fetchColumn();
    
    // Total Quiz Attempts submitted
    $stmt = $pdo->query("SELECT COUNT(*) FROM quiz_attempts");
    $total_attempts = $stmt->fetchColumn();
    
    // Average Platform Quiz Accuracy
    $stmt = $pdo->query("SELECT AVG((score / total_questions) * 100) FROM quiz_attempts");
    $global_avg_score = $stmt->fetchColumn();
    $global_avg_score = $global_avg_score !== null ? round($global_avg_score) : 0;
    
    // Total Lessons Published
    $stmt = $pdo->query("SELECT COUNT(*) FROM lessons");
    $total_lessons = $stmt->fetchColumn();

    // 2. Fetch Students performance matrix
    $matrix_stmt = $pdo->query('
        SELECT u.id, u.username, u.email, u.created_at,
               (SELECT COUNT(*) FROM user_progress up WHERE up.user_id = u.id) as completed,
               (SELECT COUNT(*) FROM quiz_attempts qa WHERE qa.user_id = u.id) as quizzes_taken,
               (SELECT AVG((score / total_questions) * 100) FROM quiz_attempts qa WHERE qa.user_id = u.id) as avg_score
        FROM users u
        WHERE u.role = "student"
        ORDER BY u.username ASC
    ');
    $students = $matrix_stmt->fetchAll();

    // 3. Fetch Recent Platform Activity (Global Quiz Attempts)
    $activity_stmt = $pdo->query('
        SELECT qa.score, qa.total_questions, qa.attempted_at, u.username, q.title as quiz_title, s.name as subject_name
        FROM quiz_attempts qa
        JOIN users u ON qa.user_id = u.id
        JOIN quizzes q ON qa.quiz_id = q.id
        JOIN lessons l ON q.lesson_id = l.id
        JOIN subjects s ON l.subject_id = s.id
        ORDER BY qa.attempted_at DESC
        LIMIT 6
    ');
    $recent_activity = $activity_stmt->fetchAll();

} catch (PDOException $e) {
    die("Error loading educator dashboard: " . $e->getMessage());
}

require_once 'includes/header.php';
?>

<div class="admin-grid fade-in">
    <!-- Left Column: Admin Navigation Sidebar -->
    <aside class="admin-sidebar" id="admin-nav-sidebar">
        <div>
            <h2 style="font-size: 1.1rem; text-transform: uppercase; color: var(--text-muted); letter-spacing: 0.05em; margin-bottom: 1rem;">
                Educator Control Panel
            </h2>
            <ul class="admin-sidebar-menu">
                <li>
                    <a href="admin_dashboard.php" class="active" id="sidebar-dashboard-link">
                        <i data-lucide="layout-dashboard" style="width:18px;"></i> Overview Stats
                    </a>
                </li>
                <li>
                    <a href="admin_manage_content.php" id="sidebar-content-link">
                        <i data-lucide="edit-3" style="width:18px;"></i> Manage Curriculum
                    </a>
                </li>
            </ul>
        </div>
        
        <div style="margin-top: auto; padding-top: 1rem; border-top: 1px solid var(--border-color); font-size: 0.8rem; color: var(--text-muted);">
            <p>LoggedIn as: <?php echo htmlspecialchars($_SESSION['username']); ?></p>
            <p>Access Level: System Admin</p>
        </div>
    </aside>
    
    <!-- Right Column: Main Stats Panel -->
    <section class="admin-main">
        <div style="margin-bottom: 2rem;">
            <h1>Educator Dashboard Overview</h1>
            <p style="color: var(--text-secondary);">Monitor high school student progress, quiz performance indices, and published resources.</p>
        </div>
        
        <!-- Stat Cards Grid -->
        <div class="admin-stats-grid">
            <!-- Total Students -->
            <div class="summary-card">
                <div class="summary-details">
                    <h3><?php echo $total_students; ?></h3>
                    <p>Enrolled Students</p>
                </div>
                <div class="summary-icon" style="color: var(--primary); background-color: var(--primary-glow);">
                    <i data-lucide="users"></i>
                </div>
            </div>
            
            <!-- Published Lessons -->
            <div class="summary-card">
                <div class="summary-details">
                    <h3><?php echo $total_lessons; ?></h3>
                    <p>Published Lessons</p>
                </div>
                <div class="summary-icon" style="color: var(--success); background-color: rgba(16, 185, 129, 0.1);">
                    <i data-lucide="book-open"></i>
                </div>
            </div>
            
            <!-- Total Quizzes Taken -->
            <div class="summary-card">
                <div class="summary-details">
                    <h3><?php echo $total_attempts; ?></h3>
                    <p>Quizzes Graded</p>
                </div>
                <div class="summary-icon" style="color: var(--warning); background-color: rgba(245, 158, 11, 0.1);">
                    <i data-lucide="check-square"></i>
                </div>
            </div>
            
            <!-- Global Avg Accuracy -->
            <div class="summary-card">
                <div class="summary-details">
                    <h3><?php echo $global_avg_score; ?>%</h3>
                    <p>Average Accuracy</p>
                </div>
                <div class="summary-icon" style="color: var(--danger); background-color: rgba(239, 68, 68, 0.1);">
                    <i data-lucide="trending-up"></i>
                </div>
            </div>
        </div>
        
        <!-- Students Performance Table -->
        <h2 class="section-title">
            <i data-lucide="graduation-cap" style="color: var(--primary);"></i> Student Performance Registry
        </h2>
        
        <div class="table-card">
            <?php if (count($students) > 0): ?>
                <table class="admin-table" id="students-performance-table">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Email Address</th>
                            <th>Lessons Read</th>
                            <th>Quizzes Answered</th>
                            <th>Average Quiz Score</th>
                            <th>Enrolled Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $student): 
                            $avg = $student['avg_score'] !== null ? round($student['avg_score']) : null;
                            $score_class = 'text-muted';
                            $score_text = 'N/A';
                            
                            if ($avg !== null) {
                                $score_text = $avg . '%';
                                if ($avg >= 70) {
                                    $score_class = 'text-success';
                                } elseif ($avg >= 40) {
                                    $score_class = 'text-warning';
                                } else {
                                    $score_class = 'text-danger';
                                }
                            }
                        ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($student['username']); ?></strong></td>
                                <td><?php echo htmlspecialchars($student['email']); ?></td>
                                <td><?php echo $student['completed']; ?> / <?php echo $total_lessons; ?></td>
                                <td><?php echo $student['quizzes_taken']; ?></td>
                                <td><span class="<?php echo $score_class; ?>" style="font-weight: 600;"><?php echo $score_text; ?></span></td>
                                <td><?php echo date('M d, Y', strtotime($student['created_at'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div style="padding: 3rem; text-align: center; color: var(--text-muted);">
                    <i data-lucide="info" style="width: 48px; height: 48px; margin-bottom: 1rem; opacity: 0.5;"></i>
                    <p>No students have registered on the platform yet.</p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Global Recent Attempts -->
        <h2 class="section-title" style="margin-top: 2.5rem;">
            <i data-lucide="clock" style="color: var(--primary);"></i> Recent Student Submissions
        </h2>
        
        <div class="table-card">
            <?php if (count($recent_activity) > 0): ?>
                <table class="admin-table" id="global-recent-attempts-table">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Subject</th>
                            <th>Quiz Title</th>
                            <th>Grade</th>
                            <th>Accuracy</th>
                            <th>Date & Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_activity as $act): 
                            $pct = round(($act['score'] / $act['total_questions']) * 100);
                            $pct_class = 'text-danger';
                            if ($pct >= 70) {
                                $pct_class = 'text-success';
                            } elseif ($pct >= 40) {
                                $pct_class = 'text-warning';
                            }
                        ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($act['username']); ?></strong></td>
                                <td><?php echo htmlspecialchars($act['subject_name']); ?></td>
                                <td><?php echo htmlspecialchars($act['quiz_title']); ?></td>
                                <td><?php echo $act['score']; ?> / <?php echo $act['total_questions']; ?></td>
                                <td><span class="<?php echo $pct_class; ?>" style="font-weight: 600;"><?php echo $pct; ?>%</span></td>
                                <td><?php echo date('M d, Y h:i A', strtotime($act['attempted_at'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div style="padding: 3rem; text-align: center; color: var(--text-muted);">
                    <i data-lucide="info" style="width: 48px; height: 48px; margin-bottom: 1rem; opacity: 0.5;"></i>
                    <p>No tests have been graded on the platform yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>

<?php
require_once 'includes/footer.php';
?>
