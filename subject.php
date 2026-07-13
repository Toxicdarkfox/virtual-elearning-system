<?php
require_once 'config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect to login if not authenticated
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$subject_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($subject_id <= 0) {
    header('Location: dashboard.php');
    exit;
}

try {
    // 1. Fetch Subject Info
    $subject_stmt = $pdo->prepare('SELECT * FROM subjects WHERE id = ?');
    $subject_stmt->execute([$subject_id]);
    $subject = $subject_stmt->fetch();
    
    if (!$subject) {
        header('Location: dashboard.php');
        exit;
    }
    
    $subject_class = strtolower($subject['name']);

    // 2. Fetch Lessons along with Student Progress
    $lessons_stmt = $pdo->prepare('
        SELECT l.*, 
               (SELECT completed FROM user_progress WHERE user_id = ? AND lesson_id = l.id) as is_completed,
               q.id as quiz_id
        FROM lessons l
        LEFT JOIN quizzes q ON q.lesson_id = l.id
        WHERE l.subject_id = ?
        ORDER BY l.sort_order ASC, l.id ASC
    ');
    $lessons_stmt->execute([$user_id, $subject_id]);
    $lessons = $lessons_stmt->fetchAll();

} catch (PDOException $e) {
    die("Error loading subject data: " . $e->getMessage());
}

require_once 'includes/header.php';
?>

<!-- Breadcrumbs -->
<div style="margin-bottom: 1.5rem;" class="fade-in">
    <a href="dashboard.php" style="color: var(--text-secondary); display: inline-flex; align-items: center; gap: 0.4rem; font-size: 0.9rem;" id="back-to-dashboard-link">
        <i data-lucide="arrow-left" style="width:16px;"></i> Back to Dashboard
    </a>
</div>

<!-- Subject Banner -->
<div class="subject-banner <?php echo $subject_class; ?> fade-in" id="subject-banner-area">
    <div class="subject-banner-content">
        <h1><?php echo htmlspecialchars($subject['name']); ?></h1>
        <p><?php echo htmlspecialchars($subject['description']); ?></p>
    </div>
</div>

<h2 class="section-title fade-in" style="animation-delay: 0.1s;">
    <i data-lucide="list-checks" style="color: var(--primary);"></i> Available Lessons
</h2>

<div class="topics-container fade-in" style="animation-delay: 0.15s;" id="topics-list-container">
    <?php if (count($lessons) > 0): ?>
        <?php foreach ($lessons as $lesson): 
            $completed = ($lesson['is_completed'] == 1);
        ?>
            <div class="topic-row" id="lesson-row-<?php echo $lesson['id']; ?>">
                <div class="topic-meta">
                    <div class="topic-status <?php echo $completed ? 'completed' : ''; ?>" title="<?php echo $completed ? 'Completed' : 'Incomplete'; ?>">
                        <?php if ($completed): ?>
                            <i data-lucide="check" style="width:16px; height:16px;"></i>
                        <?php else: ?>
                            <span style="opacity: 0.3;">●</span>
                        <?php endif; ?>
                    </div>
                    <div class="topic-title">
                        <h3><?php echo htmlspecialchars($lesson['title']); ?></h3>
                        <p style="color: var(--text-muted); font-size: 0.8rem; text-transform: uppercase;">
                            Lab: <?php echo str_replace('_', ' ', htmlspecialchars($lesson['lab_type'])); ?>
                        </p>
                    </div>
                </div>
                
                <div class="topic-actions">
                    <a href="lesson.php?id=<?php echo $lesson['id']; ?>" class="btn btn-secondary" id="study-lesson-btn-<?php echo $lesson['id']; ?>">
                        <i data-lucide="eye" style="width:16px;"></i> Study Lesson
                    </a>
                    
                    <?php if ($lesson['quiz_id']): ?>
                        <a href="quiz.php?lesson_id=<?php echo $lesson['id']; ?>" class="btn btn-primary" id="quiz-btn-<?php echo $lesson['id']; ?>">
                            <i data-lucide="help-circle" style="width:16px;"></i> Take Quiz
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div style="background-color: var(--bg-surface); padding: 3rem; text-align: center; border: 1px solid var(--border-color); border-radius: var(--radius-md);">
            <i data-lucide="construction" style="width: 48px; height: 48px; margin-bottom: 1rem; opacity: 0.5; color: var(--warning);"></i>
            <p style="color: var(--text-secondary);">No lessons are currently published in this subject. Check back soon!</p>
        </div>
    <?php endif; ?>
</div>

<?php
require_once 'includes/footer.php';
?>
