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
$lesson_id = isset($_GET['lesson_id']) ? intval($_GET['lesson_id']) : 0;

if ($lesson_id <= 0) {
    header('Location: dashboard.php');
    exit;
}

try {
    // 1. Fetch Quiz and Lesson information
    $quiz_stmt = $pdo->prepare('
        SELECT q.id as quiz_id, q.title as quiz_title, l.title as lesson_title, l.subject_id, s.name as subject_name
        FROM quizzes q
        JOIN lessons l ON q.lesson_id = l.id
        JOIN subjects s ON l.subject_id = s.id
        WHERE q.lesson_id = ?
    ');
    $quiz_stmt->execute([$lesson_id]);
    $quiz = $quiz_stmt->fetch();
    
    if (!$quiz) {
        // No quiz found for this lesson, redirect to subject
        header("Location: dashboard.php");
        exit;
    }
    
    // 2. Fetch all questions for this quiz
    $questions_stmt = $pdo->prepare('SELECT * FROM questions WHERE quiz_id = ?');
    $questions_stmt->execute([$quiz['quiz_id']]);
    $questions = $questions_stmt->fetchAll();
    
    if (count($questions) === 0) {
        die("This quiz does not contain any questions yet. Contact your educator.");
    }
    
    // Prepare questions for JavaScript JSON format
    $js_questions = [];
    foreach ($questions as $q) {
        $js_questions[] = [
            'id' => $q['id'],
            'question_text' => $q['question_text'],
            'options' => [
                'A' => $q['option_a'],
                'B' => $q['option_b'],
                'C' => $q['option_c'],
                'D' => $q['option_d']
            ],
            'correct' => $q['correct_option']
        ];
    }

} catch (PDOException $e) {
    die("Error loading quiz questions: " . $e->getMessage());
}

require_once 'includes/header.php';
?>

<div style="margin-bottom: 1.5rem;" class="fade-in">
    <a href="subject.php?id=<?php echo $quiz['subject_id']; ?>" style="color: var(--text-secondary); display: inline-flex; align-items: center; gap: 0.4rem; font-size: 0.9rem;" id="back-to-subject-link">
        <i data-lucide="arrow-left" style="width:16px;"></i> Back to <?php echo htmlspecialchars($quiz['subject_name']); ?>
    </a>
</div>

<!-- Main Quiz Interface Wrapper -->
<div class="quiz-container fade-in" id="quiz-workspace">
    <div id="quiz-play-view">
        <div class="quiz-header">
            <div>
                <span class="badge badge-student" style="text-transform: uppercase;"><?php echo htmlspecialchars($quiz['subject_name']); ?></span>
                <h2 style="font-size: 1.4rem; margin-top: 0.25rem;" id="quiz-title-header"><?php echo htmlspecialchars($quiz['quiz_title']); ?></h2>
            </div>
            <div class="quiz-question-number" id="question-counter">Question 1 of <?php echo count($js_questions); ?></div>
        </div>
        
        <!-- Progress Bar -->
        <div class="quiz-progress-bar">
            <div class="quiz-progress-fill" id="quiz-progress-fill"></div>
        </div>
        
        <!-- Question Block -->
        <div class="question-text" id="question-text">
            <!-- Filled by JS -->
        </div>
        
        <!-- Options List -->
        <div class="options-list" id="options-list">
            <!-- Filled by JS -->
        </div>
        
        <!-- Action Buttons -->
        <div class="quiz-actions">
            <button class="btn btn-primary" id="quiz-next-btn" disabled>
                Next Question <i data-lucide="chevron-right" style="width: 16px;"></i>
            </button>
        </div>
    </div>
    
    <!-- Quiz Results view (Hidden initially) -->
    <div id="quiz-results-view" class="quiz-results-panel" style="display: none;">
        <i data-lucide="trophy" style="width: 72px; height: 72px; color: var(--warning); margin-bottom: 0.5rem; animation: float 4s ease infinite;"></i>
        <h2>Quiz Completed!</h2>
        <p style="color: var(--text-secondary);">Here is your performance report card:</p>
        
        <div class="quiz-results-score" id="results-score-display">0 / 0</div>
        <p style="font-size: 1.1rem; font-weight: 600; color: var(--text-primary);" id="results-pct-display">0% Accuracy</p>
        
        <div class="alert alert-success" id="results-feedback-box" style="margin-top: 1rem; width: 100%;">
            Excellent work! You have mastered this concept.
        </div>
        
        <div style="display:flex; gap: 1rem; margin-top: 1rem;">
            <button class="btn btn-secondary" onclick="window.location.reload();">
                <i data-lucide="rotate-ccw" style="width:16px;"></i> Retry Quiz
            </button>
            <a href="subject.php?id=<?php echo $quiz['subject_id']; ?>" class="btn btn-primary">
                Return to Subject <i data-lucide="arrow-right" style="width:16px;"></i>
            </a>
        </div>
    </div>
</div>

<script>
    // Pass PHP questions to JavaScript
    const questions = <?php echo json_encode($js_questions); ?>;
    const quizId = <?php echo $quiz['quiz_id']; ?>;
    const lessonId = <?php echo $lesson_id; ?>;
    
    let currentIndex = 0;
    let selectedOption = null;
    let score = 0;
    
    document.addEventListener('DOMContentLoaded', () => {
        renderQuestion();
        
        const nextBtn = document.getElementById('quiz-next-btn');
        if (nextBtn) {
            nextBtn.addEventListener('click', handleNextQuestion);
        }
    });
    
    function renderQuestion() {
        const q = questions[currentIndex];
        
        // Update counter
        document.getElementById('question-counter').innerText = `Question ${currentIndex + 1} of ${questions.length}`;
        
        // Update Progress Bar
        const pct = (currentIndex / questions.length) * 100;
        document.getElementById('quiz-progress-fill').style.width = `${pct}%`;
        
        // Question Text
        document.getElementById('question-text').innerText = q.question_text;
        
        // Options List
        const optionsList = document.getElementById('options-list');
        optionsList.innerHTML = '';
        
        selectedOption = null;
        document.getElementById('quiz-next-btn').disabled = true;
        
        for (const [letter, text] of Object.entries(q.options)) {
            const box = document.createElement('div');
            box.className = 'option-box';
            box.id = `option-${letter}`;
            box.innerHTML = `
                <div class="option-letter">${letter}</div>
                <div>${escapeHtml(text)}</div>
            `;
            
            box.addEventListener('click', () => selectOption(letter));
            optionsList.appendChild(box);
        }
        
        lucide.createIcons();
    }
    
    function selectOption(letter) {
        // Clear previous selections
        const boxes = document.querySelectorAll('.option-box');
        boxes.forEach(box => box.classList.remove('selected'));
        
        // Select clicked option
        selectedOption = letter;
        const targetBox = document.getElementById(`option-${letter}`);
        if (targetBox) {
            targetBox.classList.add('selected');
        }
        
        // Enable Next Button
        document.getElementById('quiz-next-btn').disabled = false;
    }
    
    function handleNextQuestion() {
        // Calculate Score if correct
        const q = questions[currentIndex];
        if (selectedOption === q.correct) {
            score++;
        }
        
        currentIndex++;
        
        if (currentIndex < questions.length) {
            renderQuestion();
        } else {
            // Quiz finished
            submitQuizResults();
        }
    }
    
    function submitQuizResults() {
        // Update progress bar to 100%
        document.getElementById('quiz-progress-fill').style.width = `100%`;
        
        // Call API endpoint via AJAX
        fetch('api/save_quiz.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `quiz_id=${quizId}&score=${score}&total_questions=${questions.length}`
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                // Auto-mark lesson complete if score is passing (e.g. >= 50%)
                const passRate = (score / questions.length) >= 0.5;
                if (passRate) {
                    autoMarkLessonCompleted();
                }
                showResultsPanel();
            } else {
                alert(data.message || 'Error saving quiz score.');
                showResultsPanel();
            }
        })
        .catch(err => {
            console.error(err);
            alert('Failed to save score online. Loading results locally.');
            showResultsPanel();
        });
    }
    
    function autoMarkLessonCompleted() {
        fetch('api/save_progress.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `lesson_id=${lessonId}&force_complete=1`
        })
        .catch(err => console.error("Auto lesson mark failed:", err));
    }
    
    function showResultsPanel() {
        document.getElementById('quiz-play-view').style.display = 'none';
        
        const resView = document.getElementById('quiz-results-view');
        resView.style.display = 'flex';
        
        const accuracy = Math.round((score / questions.length) * 100);
        document.getElementById('results-score-display').innerText = `${score} / ${questions.length}`;
        document.getElementById('results-pct-display').innerText = `${accuracy}% Accuracy`;
        
        const feedback = document.getElementById('results-feedback-box');
        if (accuracy >= 70) {
            feedback.innerText = "✓ Outstanding score! You have demonstrated exceptional mastery of this concept.";
            feedback.className = "alert alert-success";
        } else if (accuracy >= 50) {
            feedback.innerText = "✓ Good effort. You passed, but we recommend studying the materials and retrying to score higher.";
            feedback.className = "alert alert-success"; // still passing
        } else {
            feedback.innerText = "✗ Review Needed. You scored below the 50% passing rate. Try reading the lesson details and balancing simulations again.";
            feedback.className = "alert alert-danger";
        }
        
        lucide.createIcons();
    }
    
    function escapeHtml(text) {
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.replace(/[&<>"']/g, function(m) { return map[m]; });
    }
</script>

<?php
require_once 'includes/footer.php';
?>
