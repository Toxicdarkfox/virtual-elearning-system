            <?php
require_once 'config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect if not authenticated
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$lesson_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($lesson_id <= 0) {
    header('Location: dashboard.php');
    exit;
}

try {
    // Fetch Lesson and Subject details
    $stmt = $pdo->prepare('
        SELECT l.*, s.name as subject_name, s.id as subject_id,
               (SELECT completed FROM user_progress WHERE user_id = ? AND lesson_id = l.id) as is_completed,
               q.id as quiz_id
        FROM lessons l
        JOIN subjects s ON l.subject_id = s.id
        LEFT JOIN quizzes q ON q.lesson_id = l.id
        WHERE l.id = ?
    ');
    $stmt->execute([$user_id, $lesson_id]);
    $lesson = $stmt->fetch();
    
    if (!$lesson) {
        header('Location: dashboard.php');
        exit;
    }

} catch (PDOException $e) {
    die("Error loading lesson details: " . $e->getMessage());
}

require_once 'includes/header.php';
?>

<!-- Breadcrumbs -->
<div style="margin-bottom: 1.5rem;" class="fade-in">
    <a href="subject.php?id=<?php echo $lesson['subject_id']; ?>" style="color: var(--text-secondary); display: inline-flex; align-items: center; gap: 0.4rem; font-size: 0.9rem;" id="back-to-subject-link">
        <i data-lucide="arrow-left" style="width:16px;"></i> Back to <?php echo htmlspecialchars($lesson['subject_name']); ?>
    </a>
</div>

<div class="lesson-layout fade-in" id="lesson-workspace-container">
    
    <!-- Left Column: Lesson Content -->
    <div class="lesson-content-panel" id="lesson-content-panel">
        <span class="badge badge-student" style="text-transform: uppercase; margin-bottom: 0.75rem; letter-spacing: 0.05em;">
            <?php echo htmlspecialchars($lesson['subject_name']); ?>
        </span>
        
        <h1 style="font-size: 1.8rem; margin-top: 0.25rem;"><?php echo htmlspecialchars($lesson['title']); ?></h1>
        
        <div class="lesson-content-body" id="lesson-body-content">
            <?php echo $lesson['content']; ?>
        </div>
        
        <div class="lesson-footer-actions">
            <!-- Mark Completed Action -->
            <button id="mark-complete-btn" class="btn <?php echo ($lesson['is_completed'] == 1) ? 'btn-success' : 'btn-secondary'; ?>" data-lesson-id="<?php echo $lesson['id']; ?>">
                <?php if ($lesson['is_completed'] == 1): ?>
                    <i data-lucide="check-circle" style="width:18px;"></i> Completed
                <?php else: ?>
                    <i data-lucide="circle" style="width:18px;"></i> Mark as Completed
                <?php endif; ?>
            </button>
            
            <?php if ($lesson['quiz_id']): ?>
                <a href="quiz.php?lesson_id=<?php echo $lesson['id']; ?>" class="btn btn-primary" id="take-quiz-footer-btn">
                    Start Quiz <i data-lucide="arrow-right" style="width:16px;"></i>
                </a>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Right Column: Interactive Science Lab / Language Simulator -->
    <div class="lab-panel" id="lab-panel-wrapper">
        <div class="lab-header">
            <span class="lab-badge">Virtual Interactive Lab</span>
            <span style="font-size: 0.85rem; font-weight:600; color: var(--text-secondary);">Subject: <?php echo htmlspecialchars($lesson['subject_name']); ?></span>
        </div>
        
        <div class="lab-workspace" id="lab-workspace-content">
            
            <!-- Render lab workspace markup based on lab type -->
            <?php if ($lesson['lab_type'] === 'chem_balancer'): ?>
                <!-- Chemistry Stoichiometry Balancer -->
                <div class="chem-balancer-container" id="chem-lab-bench">
                    <div style="text-align: center; max-width: 400px; margin-bottom: 0.5rem;">
                        <p style="font-size: 0.85rem; color: var(--text-secondary);">
                            Adjust coefficients by clicking arrows to balance elements on both sides.
                        </p>
                    </div>
                    
                    <!-- Equation Selector -->
                    <div style="margin-bottom: 1rem;">
                        <label for="chem-equation-select" style="font-size:0.8rem; color: var(--text-secondary); margin-right: 0.5rem;">Select Reaction:</label>
                        <select id="chem-equation-select" class="form-control" style="padding: 0.4rem 1.5rem 0.4rem 0.6rem; font-size: 0.85rem; display: inline-block;">
                            <option value="water">Synthesis of Water (H₂ + O₂ → H₂O)</option>
                            <option value="haber">Haber Process (N₂ + H₂ → NH₃)</option>
                            <option value="combustion">Combustion of Methane (CH₄ + O₂ → CO₂ + H₂O)</option>
                        </select>
                    </div>
                    
                    <!-- Interactive Equation -->
                    <div class="chem-equation" id="chem-equation-view">
                        <!-- Filled by JS -->
                    </div>
                    
                    <!-- Balance Indicator & Verify -->
                    <div class="chem-balancer-check">
                        <div class="chem-feedback" id="chem-feedback-msg">Reactants and products must balance!</div>
                        
                        <div class="atom-count-compare">
                            <div>
                                <div class="atom-compare-header">Reactants</div>
                                <div class="atom-list" id="reactants-atom-list">
                                    <!-- Filled by JS -->
                                </div>
                            </div>
                            <div class="atom-row-divider"></div>
                            <div>
                                <div class="atom-compare-header">Products</div>
                                <div class="atom-list" id="products-atom-list">
                                    <!-- Filled by JS -->
                                </div>
                            </div>
                        </div>
                        
                        <button class="btn btn-success" id="chem-verify-btn">Verify Formula Balance</button>
                    </div>
                </div>
                <script src="js/chemistry_balancer.js"></script>

            <?php elseif ($lesson['lab_type'] === 'phys_projectile'): ?>
                <!-- Physics Projectile Launcher -->
                <div class="phys-projectile-container" id="phys-lab-bench">
                    <div class="projectile-canvas-wrapper">
                        <canvas class="projectile-canvas" id="projectile-canvas"></canvas>
                    </div>
                    
                    <div class="projectile-controls">
                        <!-- Launch Velocity Slider -->
                        <div class="control-item">
                            <label for="slider-speed">Initial Velocity</label>
                            <div style="display:flex; justify-content:space-between; align-items:center;">
                                <input type="range" id="slider-speed" min="5" max="30" value="15" step="1" class="slider-input">
                                <span class="control-value" id="val-speed">15 m/s</span>
                            </div>
                        </div>
                        
                        <!-- Launch Angle Slider -->
                        <div class="control-item">
                            <label for="slider-angle">Launch Angle</label>
                            <div style="display:flex; justify-content:space-between; align-items:center;">
                                <input type="range" id="slider-angle" min="0" max="90" value="45" step="5" class="slider-input">
                                <span class="control-value" id="val-angle">45°</span>
                            </div>
                        </div>
                        
                        <!-- Gravity Slider -->
                        <div class="control-item">
                            <label for="slider-gravity">Gravity (g)</label>
                            <div style="display:flex; justify-content:space-between; align-items:center;">
                                <input type="range" id="slider-gravity" min="5" max="20" value="9.8" step="0.1" class="slider-input">
                                <span class="control-value" id="val-gravity">9.8 m/s²</span>
                            </div>
                        </div>
                    </div>
                    
                    <div style="display:flex; gap:1rem; width:100%; justify-content:center;">
                        <button class="btn btn-primary" id="phys-launch-btn">
                            <i data-lucide="play" style="width:16px;"></i> Fire Cannon
                        </button>
                        <button class="btn btn-secondary" id="phys-reset-btn">Reset Grid</button>
                    </div>
                </div>
                <script src="js/physics_projectile.js"></script>

            <?php elseif ($lesson['lab_type'] === 'bio_cell_label'): ?>
                <!-- Biology Animal Cell Organelles labeling activity -->
                <div class="bio-cell-container" id="bio-lab-bench">
                    <div style="text-align: center; max-width: 400px;">
                        <p style="font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 0.5rem;">
                            Click cell organelles numbers to learn details, or try matching names.
                        </p>
                    </div>
                    
                    <!-- SVG Cell Diagram -->
                    <div class="cell-diagram-wrapper" id="cell-diagram-wrapper">
                        <!-- Draw SVG of Cell -->
                        <svg class="cell-svg" viewBox="0 0 300 300">
                            <!-- Cell wall/membrane outline -->
                            <circle cx="150" cy="150" r="130" fill="rgba(16, 185, 129, 0.05)" stroke="var(--success)" stroke-width="6" />
                            <!-- Nucleus -->
                            <circle cx="150" cy="150" r="45" fill="rgba(99, 102, 241, 0.2)" stroke="var(--primary)" stroke-width="3" />
                            <!-- Nucleolus -->
                            <circle cx="140" cy="140" r="18" fill="var(--primary)" opacity="0.6" />
                            <!-- Mitochondria -->
                            <ellipse cx="75" cy="110" rx="20" ry="10" transform="rotate(-30 75 110)" fill="none" stroke="#ef4444" stroke-width="3" />
                            <path d="M 60,113 C 65,108 70,114 75,109 C 80,114 85,107 90,111" fill="none" stroke="#ef4444" stroke-width="2" />
                            <!-- Ribosomes (Small Dots) -->
                            <circle cx="210" cy="90" r="2" fill="var(--text-primary)" />
                            <circle cx="215" cy="95" r="2" fill="var(--text-primary)" />
                            <circle cx="205" cy="100" r="2" fill="var(--text-primary)" />
                            <circle cx="230" cy="160" r="2" fill="var(--text-primary)" />
                            <circle cx="225" cy="170" r="2" fill="var(--text-primary)" />
                            <circle cx="100" cy="200" r="2" fill="var(--text-primary)" />
                        </svg>
                        
                        <!-- Hotspots -->
                        <div class="cell-hotspot" style="top: 48%; left: 47%;" data-organelle="nucleus" id="spot-nucleus">1</div>
                        <div class="cell-hotspot" style="top: 36%; left: 26%;" data-organelle="mitochondria" id="spot-mitochondria">2</div>
                        <div class="cell-hotspot" style="top: 33%; left: 72%;" data-organelle="ribosomes" id="spot-ribosomes">3</div>
                        <div class="cell-hotspot" style="top: 15%; left: 78%;" data-organelle="membrane" id="spot-membrane">4</div>
                    </div>
                    
                    <!-- Dynamic Info Panel -->
                    <div class="organelle-info-box" id="organelle-info-box">
                        <h4 id="organelle-title">Organelle Inspector</h4>
                        <p id="organelle-desc">Click any numbered hotspot on the cell model above to inspect its structure and biological function.</p>
                    </div>
                    
                    <!-- Practice Label Test -->
                    <div class="cell-quiz-workspace">
                        <div class="dropzones-grid">
                            <div class="dropzone-item" data-match="nucleus" id="drop-nucleus">
                                <div class="dropzone-label">Control Center (1)</div>
                                <div class="dropzone-slot" id="slot-nucleus">Drop organelle</div>
                            </div>
                            <div class="dropzone-item" data-match="mitochondria" id="drop-mitochondria">
                                <div class="dropzone-label">Energy Maker (2)</div>
                                <div class="dropzone-slot" id="slot-mitochondria">Drop organelle</div>
                            </div>
                            <div class="dropzone-item" data-match="ribosomes" id="drop-ribosomes">
                                <div class="dropzone-label">Protein Factory (3)</div>
                                <div class="dropzone-slot" id="slot-ribosomes">Drop organelle</div>
                            </div>
                            <div class="dropzone-item" data-match="membrane" id="drop-membrane">
                                <div class="dropzone-label">Outer Boundary (4)</div>
                                <div class="dropzone-slot" id="slot-membrane">Drop organelle</div>
                            </div>
                        </div>
                        
                        <div class="draggables-pool" id="organelle-draggables">
                            <div class="draggable-item" draggable="true" data-name="mitochondria" id="drag-mito">Mitochondrion</div>
                            <div class="draggable-item" draggable="true" data-name="membrane" id="drag-memb">Cell Membrane</div>
                            <div class="draggable-item" draggable="true" data-name="nucleus" id="drag-nucl">Nucleus</div>
                            <div class="draggable-item" draggable="true" data-name="ribosomes" id="drag-ribo">Ribosomes</div>
                        </div>
                        
                        <button class="btn btn-secondary" id="bio-reset-btn" style="align-self: center;">Reset Matching</button>
                    </div>
                </div>
                <script src="js/biology_cell.js"></script>

            <?php elseif ($lesson['lab_type'] === 'english_builder'): ?>
                <!-- English Sentence Builder -->
                <div class="english-builder-container" id="english-lab-bench">
                    <div style="text-align: center; max-width: 420px; margin-bottom: 0.5rem;">
                        <p style="font-size: 0.85rem; color: var(--text-secondary);">
                            Practice Active and Passive structure. Select a sentence objective below, then drag word cards into the workspace in the correct order.
                        </p>
                    </div>
                    
                    <!-- Goal Select -->
                    <div style="margin-bottom: 1rem;">
                        <label for="english-goal-select" style="font-size:0.8rem; color: var(--text-secondary); margin-right: 0.5rem;">Active or Passive Goal:</label>
                        <select id="english-goal-select" class="form-control" style="padding: 0.4rem 1.5rem 0.4rem 0.6rem; font-size: 0.85rem; display: inline-block;">
                            <option value="active_report">Active: "The student wrote the report"</option>
                            <option value="passive_report">Passive: "The report was written by the student"</option>
                            <option value="active_cell">Active: "Mitochondria make cell energy"</option>
                            <option value="passive_cell">Passive: "Cell energy is made by mitochondria"</option>
                        </select>
                    </div>
                    
                    <div class="english-instructions" id="english-instructions-text" style="font-weight: 600; color: var(--primary);">
                        Build sentence in active voice format (Subject + Verb + Object).
                    </div>
                    
                    <!-- Sentence Target Workspace -->
                    <div class="sentence-workspace" id="sentence-workspace-target">
                        <!-- Drag cards here -->
                    </div>
                    
                    <!-- Word Pool -->
                    <div class="token-pool" id="sentence-token-pool">
                        <!-- Cards loaded here by JS -->
                    </div>
                    
                    <div style="display:flex; gap:1rem; width:100%; justify-content:center;">
                        <button class="btn btn-success" id="english-verify-btn">Verify Sentence Order</button>
                        <button class="btn btn-secondary" id="english-reset-btn">Clear Workspace</button>
                    </div>
                    
                    <div class="chem-feedback" id="english-feedback-msg" style="min-height: 24px;">Assemble cards inside the dashed box!</div>
                </div>
                <script src="js/english_builder.js"></script>

            <?php endif; ?>
            
        </div>
    </div>
</div>

<script>
    // AJAX Progress Completer script
    const markCompleteBtn = document.getElementById('mark-complete-btn');
    if (markCompleteBtn) {
        markCompleteBtn.addEventListener('click', () => {
            const lessonId = markCompleteBtn.getAttribute('data-lesson-id');
            
            fetch('api/save_progress.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `lesson_id=${lessonId}`
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    if (data.action === 'completed') {
                        markCompleteBtn.className = 'btn btn-success';
                        markCompleteBtn.innerHTML = '<i data-lucide="check-circle" style="width:18px;"></i> Completed';
                    } else if (data.action === 'uncompleted') {
                        markCompleteBtn.className = 'btn btn-secondary';
                        markCompleteBtn.innerHTML = '<i data-lucide="circle" style="width:18px;"></i> Mark as Completed';
                    }
                    lucide.createIcons(); // Redraw icons
                } else {
                    alert(data.message || 'Failed to update progress.');
                }
            })
            .catch(err => {
                console.error(err);
                alert('Connection error. Please try again.');
            });
        });
    }
</script>

<?php
require_once 'includes/footer.php';
?>
