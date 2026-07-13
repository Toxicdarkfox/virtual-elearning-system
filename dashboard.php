<?php
require_once 'config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Security Check: Redirect to login if not authenticated
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Security Check: Redirect to admin panel if teacher
if ($_SESSION['role'] === 'teacher') {
    header('Location: admin_dashboard.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

try {
    // 1. Fetch Global Learning Stats
    // Total Lessons in Platform
    $stmt = $pdo->query('SELECT COUNT(*) FROM lessons');
    $total_lessons = $stmt->fetchColumn();
    
    // Lessons Completed by Student
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM user_progress WHERE user_id = ?');
    $stmt->execute([$user_id]);
    $completed_lessons = $stmt->fetchColumn();
    
    // Percent completed
    $learning_progress_percent = $total_lessons > 0 ? round(($completed_lessons / $total_lessons) * 100) : 0;
    
    // Average Quiz Score
    $stmt = $pdo->prepare('SELECT AVG((score / total_questions) * 100) FROM quiz_attempts WHERE user_id = ?');
    $stmt->execute([$user_id]);
    $avg_score = $stmt->fetchColumn();
    $avg_score = $avg_score !== null ? round($avg_score) : 0;
    
    // Total Quizzes Taken
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM quiz_attempts WHERE user_id = ?');
    $stmt->execute([$user_id]);
    $quizzes_taken = $stmt->fetchColumn();

    // 2. Fetch Subject Progress details
    $subject_stmt = $pdo->prepare('
        SELECT s.id, s.name, s.description, s.icon,
               (SELECT COUNT(*) FROM lessons l WHERE l.subject_id = s.id) as total,
               (SELECT COUNT(*) FROM user_progress up 
                JOIN lessons l ON up.lesson_id = l.id 
                WHERE up.user_id = ? AND l.subject_id = s.id) as completed
        FROM subjects s
        ORDER BY s.id ASC
    ');
    $subject_stmt->execute([$user_id]);
    $subjects = $subject_stmt->fetchAll();

    // 3. Fetch Recent Quiz History
    $history_stmt = $pdo->prepare('
        SELECT qa.score, qa.total_questions, qa.attempted_at, q.title as quiz_title, s.name as subject_name
        FROM quiz_attempts qa
        JOIN quizzes q ON qa.quiz_id = q.id
        JOIN lessons l ON q.lesson_id = l.id
        JOIN subjects s ON l.subject_id = s.id
        WHERE qa.user_id = ?
        ORDER BY qa.attempted_at DESC
        LIMIT 5
    ');
    $history_stmt->execute([$user_id]);
    $quiz_history = $history_stmt->fetchAll();

} catch (PDOException $e) {
    die("Error loading student dashboard data: " . $e->getMessage());
}

require_once 'includes/header.php';
?>

<div class="dashboard-header fade-in">
    <div class="welcome-box">
        <h1>Welcome back, <?php echo htmlspecialchars($username); ?>!</h1>
        <p style="color: var(--text-secondary);">Here is your interactive learning overview. Keep up the good work!</p>
    </div>
</div>

<!-- Progress metrics row -->
<div class="progress-summary-grid fade-in" style="animation-delay: 0.1s;">
    <!-- Completed Lessons -->
    <div class="summary-card">
        <div class="summary-details">
            <h3><?php echo $completed_lessons; ?>/<?php echo $total_lessons; ?></h3>
            <p>Lessons Finished</p>
            <span style="font-size: 0.85rem; font-weight:600; color: var(--success);"><?php echo $learning_progress_percent; ?>% Progress</span>
        </div>
        <div class="summary-icon" style="color: var(--success); background-color: rgba(16, 185, 129, 0.1);">
            <i data-lucide="award"></i>
        </div>
    </div>
    
    <!-- Avg Quiz Score -->
    <div class="summary-card">
        <div class="summary-details">
            <h3><?php echo $avg_score; ?>%</h3>
            <p>Average Quiz Score</p>
            <span style="font-size: 0.85rem; font-weight:600; color: var(--primary);">Global accuracy</span>
        </div>
        <div class="summary-icon" style="color: var(--primary); background-color: var(--primary-glow);">
            <i data-lucide="target"></i>
        </div>
    </div>
    
    <!-- Quizzes Attempted -->
    <div class="summary-card">
        <div class="summary-details">
            <h3><?php echo $quizzes_taken; ?></h3>
            <p>Quizzes Completed</p>
            <span style="font-size: 0.85rem; font-weight:600; color: var(--warning);">Tests completed</span>
        </div>
        <div class="summary-icon" style="color: var(--warning); background-color: rgba(245, 158, 11, 0.1);">
            <i data-lucide="check-square"></i>
        </div>
    </div>
</div>

<!-- Subject List -->
<h2 class="section-title fade-in" style="animation-delay: 0.2s;">
    <i data-lucide="book-open" style="color: var(--primary);"></i> Academic Subjects
</h2>

<div class="subjects-grid fade-in" style="animation-delay: 0.25s;">
    <?php foreach ($subjects as $subject): 
        $subject_class = strtolower($subject['name']);
        // calculate sub progress bar
        $percent = $subject['total'] > 0 ? round(($subject['completed'] / $subject['total']) * 100) : 0;
    ?>
        <div class="subject-card <?php echo $subject_class; ?>" onclick="window.location.href='subject.php?id=<?php echo $subject['id']; ?>'" id="subject-card-<?php echo $subject['id']; ?>">
            <div class="subject-card-icon">
                <i data-lucide="<?php echo htmlspecialchars($subject['icon']); ?>"></i>
            </div>
            <div class="card-title-badge">
                <h3><?php echo htmlspecialchars($subject['name']); ?></h3>
                <span class="badge badge-student"><?php echo $subject['completed']; ?>/<?php echo $subject['total']; ?></span>
            </div>
            <p><?php echo htmlspecialchars($subject['description']); ?></p>
            
            <div style="margin-top: auto;">
                <div style="display:flex; justify-content:space-between; align-items:center; font-size:0.8rem; font-weight:500; color:var(--text-secondary); margin-bottom: 0.3rem;">
                    <span>Subject Completion</span>
                    <span><?php echo $percent; ?>%</span>
                </div>
                <div class="card-progress-bar">
                    <div class="card-progress-fill" style="width: <?php echo $percent; ?>%;"></div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- Recent quiz attempts history -->
<h2 class="section-title fade-in" style="animation-delay: 0.3s; margin-top: 2.5rem;">
    <i data-lucide="clock" style="color: var(--primary);"></i> Recent Quiz Performances
</h2>

<div class="table-card fade-in" style="animation-delay: 0.35s;">
    <?php if (count($quiz_history) > 0): ?>
        <table class="admin-table" id="student-quiz-history-table">
            <thead>
                <tr>
                    <th>Subject</th>
                    <th>Quiz Title</th>
                    <th>Score</th>
                    <th>Percentage</th>
                    <th>Attempt Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($quiz_history as $attempt): 
                    $pct = round(($attempt['score'] / $attempt['total_questions']) * 100);
                    $pct_class = 'text-danger';
                    if ($pct >= 70) {
                        $pct_class = 'text-success';
                    } elseif ($pct >= 40) {
                        $pct_class = 'text-warning';
                    }
                ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($attempt['subject_name']); ?></strong></td>
                        <td><?php echo htmlspecialchars($attempt['quiz_title']); ?></td>
                        <td><?php echo $attempt['score']; ?> / <?php echo $attempt['total_questions']; ?></td>
                        <td><span class="<?php echo $pct_class; ?>" style="font-weight: 600;"><?php echo $pct; ?>%</span></td>
                        <td><?php echo date('M d, Y h:i A', strtotime($attempt['attempted_at'])); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div style="padding: 3rem; text-align: center; color: var(--text-muted);">
            <i data-lucide="info" style="width: 48px; height: 48px; margin-bottom: 1rem; opacity: 0.5;"></i>
            <p>You haven't attempted any quizzes yet. Click a subject above to start learning!</p>
        </div>
    <?php endif; ?>
</div>

<?php
require_once 'includes/footer.php';
?>
