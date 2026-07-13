<?php
require_once 'config/db.php';
require_once 'includes/header.php';
?>

<div class="hero-section fade-in">
    <div class="hero-tag">Virtual Classrooms & Laboratories</div>
    <h1 class="hero-title">Experience Science & English Like Never Before with <span>E-Edu Sys</span></h1>
    <p class="hero-subtitle">An interactive virtual lab and e-learning environment built specifically for Senior Secondary School students. Master Chemistry, Physics, Biology, and English concepts through live interactive models.</p>
    
    <div class="hero-actions">
        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="dashboard.php" class="btn btn-primary" style="padding: 0.8rem 2rem; font-size: 1.05rem;" id="hero-dashboard-btn">
                Go to Dashboard <i data-lucide="arrow-right" style="width: 18px;"></i>
            </a>
        <?php else: ?>
            <div class="hero-buttons">
                <a href="register.php" class="btn btn-primary" style="padding: 0.8rem 2rem; font-size: 1.05rem;" id="hero-register-btn">
                    Create Free Account <i data-lucide="user-plus" style="width: 18px;"></i>
                </a>
                <a href="login.php" class="btn btn-secondary" style="padding: 0.8rem 2rem; font-size: 1.05rem;" id="hero-login-btn">
                    Sign In
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Features Section -->
<div style="margin-top: 2rem; margin-bottom: 4rem;">
    <h2 style="text-align: center; margin-bottom: 3rem; font-size: 2rem; font-family: var(--font-heading);">
        Interactive Subjects We Cover
    </h2>
    
    <div class="subjects-grid">
        <!-- Chemistry -->
        <div class="subject-card chem" onclick="window.location.href='login.php'" id="feature-chem-card">
            <div class="subject-card-icon">
                <i data-lucide="flask"></i>
            </div>
            <h3>Chemistry Lab</h3>
            <p>Master balancing chemical equations using a virtual laboratory bench. Learn about elements, molecular compounds, and reactions.</p>
            <div style="display:flex; justify-content:space-between; align-items:center; font-size:0.85rem; font-weight:600; color:var(--primary);">
                <span>Learn Stoichiometry</span>
                <i data-lucide="chevron-right" style="width:16px;"></i>
            </div>
        </div>
        
        <!-- Physics -->
        <div class="subject-card phys" onclick="window.location.href='login.php'" id="feature-phys-card">
            <div class="subject-card-icon">
                <i data-lucide="bolt"></i>
            </div>
            <h3>Physics Canvas</h3>
            <p>Launch virtual projectiles, adjust angles, set launch speed, and watch horizontal and vertical kinematics play out on a real-time graph.</p>
            <div style="display:flex; justify-content:space-between; align-items:center; font-size:0.85rem; font-weight:600; color:var(--primary);">
                <span>Simulate Projectiles</span>
                <i data-lucide="chevron-right" style="width:16px;"></i>
            </div>
        </div>
        
        <!-- Biology -->
        <div class="subject-card bio" onclick="window.location.href='login.php'" id="feature-bio-card">
            <div class="subject-card-icon">
                <i data-lucide="dna"></i>
            </div>
            <h3>Biology Explorer</h3>
            <p>Examine eukaryotic animal and plant cells. Zoom in on cell membranes, ribosomes, and mitochondria, and label components in our cell match test.</p>
            <div style="display:flex; justify-content:space-between; align-items:center; font-size:0.85rem; font-weight:600; color:var(--primary);">
                <span>Explore Organelles</span>
                <i data-lucide="chevron-right" style="width:16px;"></i>
            </div>
        </div>
        
        <!-- English -->
        <div class="subject-card english" onclick="window.location.href='login.php'" id="feature-english-card">
            <div class="subject-card-icon">
                <i data-lucide="book-open"></i>
            </div>
            <h3>English builder</h3>
            <p>Build active and passive sentences from scratch. Learn grammatical structures, auxiliary verbs, and vocabulary with simple drag-and-drop components.</p>
            <div style="display:flex; justify-content:space-between; align-items:center; font-size:0.85rem; font-weight:600; color:var(--primary);">
                <span>Build Sentences</span>
                <i data-lucide="chevron-right" style="width:16px;"></i>
            </div>
        </div>
    </div>
</div>

<?php
require_once 'includes/footer.php';
?>
