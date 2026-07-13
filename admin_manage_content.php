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

// Security Check: Redirect if not a teacher
if ($_SESSION['role'] !== 'teacher') {
    header('Location: dashboard.php');
    exit;
}

$success_msg = '';
$error_msg = '';

// Handle POST Requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_lesson') {
        $subject_id = intval($_POST['subject_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');
        $lab_type = trim($_POST['lab_type'] ?? '');
        
        if ($subject_id <= 0 || empty($title) || empty($content) || empty($lab_type)) {
            $error_msg = 'Please fill in all fields to add a lesson.';
        } else {
            try {
                // Insert Lesson
                $stmt = $pdo->prepare('INSERT INTO lessons (subject_id, title, content, lab_type) VALUES (?, ?, ?, ?)');
                $stmt->execute([$subject_id, $title, $content, $lab_type]);
                $lesson_id = $pdo->lastInsertId();
                
                // Automatically create an associated quiz record
                $quiz_title = $title . ' Quiz';
                $quiz_stmt = $pdo->prepare('INSERT INTO quizzes (lesson_id, title) VALUES (?, ?)');
                $quiz_stmt->execute([$lesson_id, $quiz_title]);
                
                $success_msg = 'Lesson and Quiz Container successfully created!';
            } catch (PDOException $e) {
                $error_msg = 'Database error: Could not publish lesson.';
            }
        }
    } elseif ($action === 'add_question') {
        $quiz_id = intval($_POST['quiz_id'] ?? 0);
        $question_text = trim($_POST['question_text'] ?? '');
        $opt_a = trim($_POST['option_a'] ?? '');
        $opt_b = trim($_POST['option_b'] ?? '');
        $opt_c = trim($_POST['option_c'] ?? '');
        $opt_d = trim($_POST['option_d'] ?? '');
        $correct = trim($_POST['correct_option'] ?? '');
        
        if ($quiz_id <= 0 || empty($question_text) || empty($opt_a) || empty($opt_b) || empty($opt_c) || empty($opt_d) || empty($correct)) {
            $error_msg = 'Please fill in all fields to add a question.';
        } else {
            try {
                $stmt = $pdo->prepare('
                    INSERT INTO questions (quiz_id, question_text, option_a, option_b, option_c, option_d, correct_option) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ');
                $stmt->execute([$quiz_id, $question_text, $opt_a, $opt_b, $opt_c, $opt_d, $correct]);
                $success_msg = 'Question successfully added to quiz!';
            } catch (PDOException $e) {
                $error_msg = 'Database error: Could not add quiz question.';
            }
        }
    }
}

try {
    // Fetch Subjects for dropdown select
    $subjects = $pdo->query('SELECT id, name FROM subjects ORDER BY id ASC')->fetchAll();
    
    // Fetch Quizzes for dropdown select
    $quizzes = $pdo->query('
        SELECT q.id, q.title, s.name as subject_name 
        FROM quizzes q
        JOIN lessons l ON q.lesson_id = l.id
        JOIN subjects s ON l.subject_id = s.id
        ORDER BY s.name ASC, q.title ASC
    ')->fetchAll();

    // Fetch Published Lessons list
    $lessons = $pdo->query('
        SELECT l.id, l.title, s.name as subject_name, l.lab_type,
               (SELECT COUNT(*) FROM questions q WHERE q.quiz_id = (SELECT id FROM quizzes WHERE lesson_id = l.id)) as q_count
        FROM lessons l
        JOIN subjects s ON l.subject_id = s.id
        ORDER BY s.name ASC, l.sort_order ASC
    ')->fetchAll();

} catch (PDOException $e) {
    die("Error loading manager data: " . $e->getMessage());
}

require_once 'includes/header.php';
?>

<div class="admin-grid fade-in">
    <!-- Sidebar Navigation -->
    <aside class="admin-sidebar" id="admin-nav-sidebar">
        <div>
            <h2 style="font-size: 1.1rem; text-transform: uppercase; color: var(--text-muted); letter-spacing: 0.05em; margin-bottom: 1rem;">
                Educator Control Panel
            </h2>
            <ul class="admin-sidebar-menu">
                <li>
                    <a href="admin_dashboard.php" id="sidebar-dashboard-link">
                        <i data-lucide="layout-dashboard" style="width:18px;"></i> Overview Stats
                    </a>
                </li>
                <li>
                    <a href="admin_manage_content.php" class="active" id="sidebar-content-link">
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
    
    <!-- Main Content Panel -->
    <section class="admin-main">
        <div style="margin-bottom: 2rem;">
            <h1>Curriculum & Syllabus Manager</h1>
            <p style="color: var(--text-secondary);">Add new lessons, publish interactive lab types, and populate student evaluation quizzes.</p>
        </div>
        
        <!-- Alerts Display -->
        <?php if (!empty($success_msg)): ?>
            <div class="alert alert-success" id="manage-success-alert">
                <i data-lucide="check-circle" style="display:inline-block; vertical-align:middle; width:16px; margin-right:4px;"></i>
                <?php echo htmlspecialchars($success_msg); ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($error_msg)): ?>
            <div class="alert alert-danger" id="manage-error-alert">
                <i data-lucide="alert-circle" style="display:inline-block; vertical-align:middle; width:16px; margin-right:4px;"></i>
                <?php echo htmlspecialchars($error_msg); ?>
            </div>
        <?php endif; ?>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin-bottom: 3rem;">
            <!-- 1. Add Lesson Form -->
            <div class="table-card" style="padding: 1.5rem;">
                <h3 style="margin-bottom: 1.25rem; display:flex; align-items:center; gap:0.5rem;">
                    <i data-lucide="plus-circle" style="color: var(--primary);"></i> Publish New Lesson
                </h3>
                
                <form action="admin_manage_content.php" method="POST">
                    <input type="hidden" name="action" value="add_lesson">
                    
                    <div class="form-group">
                        <label for="subject_id">Subject Area</label>
                        <select name="subject_id" id="subject_id" class="form-control form-select" required>
                            <option value="">Select subject...</option>
                            <?php foreach ($subjects as $sub): ?>
                                <option value="<?php echo $sub['id']; ?>"><?php echo htmlspecialchars($sub['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="title">Lesson Title</label>
                        <input type="text" name="title" id="title" class="form-control" required placeholder="e.g. Acid-Base Stoichiometry">
                    </div>
                    
                    <div class="form-group">
                        <label for="lab_type">Virtual Lab / Simulation Model</label>
                        <select name="lab_type" id="lab_type" class="form-control form-select" required>
                            <option value="">Select virtual lab...</option>
                            <option value="chem_balancer">Chemistry: Equation Balancer</option>
                            <option value="phys_projectile">Physics: Projectile Canvas Launcher</option>
                            <option value="bio_cell_label">Biology: Eukaryotic Cell Explorer</option>
                            <option value="english_builder">English: Sentence Builder Board</option>
                        </select>
                    </div>
                    
                    <div class="form-group" style="margin-bottom: 1.5rem;">
                        <label for="content">Lesson Notes / Content (HTML Allowed)</label>
                        <textarea name="content" id="content" class="form-control" rows="8" required placeholder="<h3>Heading</h3><p>Lesson details...</p>"></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary" style="width: 100%;">Publish Lesson</button>
                </form>
            </div>
            
            <!-- 2. Add Quiz Question Form -->
            <div class="table-card" style="padding: 1.5rem;">
                <h3 style="margin-bottom: 1.25rem; display:flex; align-items:center; gap:0.5rem;">
                    <i data-lucide="help-circle" style="color: var(--primary);"></i> Add Quiz Question
                </h3>
                
                <form action="admin_manage_content.php" method="POST">
                    <input type="hidden" name="action" value="add_question">
                    
                    <div class="form-group">
                        <label for="quiz_id">Target Quiz</label>
                        <select name="quiz_id" id="quiz_id" class="form-control form-select" required>
                            <option value="">Select quiz...</option>
                            <?php foreach ($quizzes as $qz): ?>
                                <option value="<?php echo $qz['id']; ?>"><?php echo htmlspecialchars($qz['subject_name'] . ' - ' . $qz['title']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="question_text">Question Text</label>
                        <input type="text" name="question_text" id="question_text" class="form-control" required placeholder="e.g. Which of these is a noble gas?">
                    </div>
                    
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.75rem;">
                        <div class="form-group">
                            <label for="option_a">Option A</label>
                            <input type="text" name="option_a" id="option_a" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label for="option_b">Option B</label>
                            <input type="text" name="option_b" id="option_b" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label for="option_c">Option C</label>
                            <input type="text" name="option_c" id="option_c" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label for="option_d">Option D</label>
                            <input type="text" name="option_d" id="option_d" class="form-control" required>
                        </div>
                    </div>
                    
                    <div class="form-group" style="margin-bottom: 1.5rem;">
                        <label for="correct_option">Correct Option</label>
                        <select name="correct_option" id="correct_option" class="form-control form-select" required>
                            <option value="">Select correct letter...</option>
                            <option value="A">Option A</option>
                            <option value="B">Option B</option>
                            <option value="C">Option C</option>
                            <option value="D">Option D</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-primary" style="width: 100%;">Add Question</button>
                </form>
            </div>
        </div>
        
        <!-- Table listing current catalog -->
        <h2 class="section-title">
            <i data-lucide="book-open" style="color: var(--primary);"></i> Current Curriculum Catalog
        </h2>
        
        <div class="table-card">
            <table class="admin-table" id="curriculum-catalog-table">
                <thead>
                    <tr>
                        <th>Subject</th>
                        <th>Lesson Title</th>
                        <th>Virtual Simulator Type</th>
                        <th>Questions Count</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lessons as $lsn): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($lsn['subject_name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($lsn['title']); ?></td>
                            <td><code style="background-color: var(--border-color); padding: 0.2rem 0.5rem; border-radius: 4px; font-size: 0.8rem;"><?php echo htmlspecialchars($lsn['lab_type']); ?></code></td>
                            <td>
                                <span class="badge <?php echo ($lsn['q_count'] > 0) ? 'badge-student' : 'badge-teacher'; ?>" style="font-weight: 600;">
                                    <?php echo $lsn['q_count']; ?> Questions
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<?php
require_once 'includes/footer.php';
?>
