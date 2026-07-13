/**
 * English Active & Passive Sentence Builder Lab Script
 */

const sentenceGoals = {
    active_report: {
        text: "Active: The student wrote the report",
        instruction: "Build the active voice sentence: (Subject + Verb + Object)",
        words: ["The", "student", "wrote", "the", "report"],
        correctOrder: ["The", "student", "wrote", "the", "report"]
    },
    passive_report: {
        text: "Passive: The report was written by the student",
        instruction: "Build the passive voice sentence: (Object + Auxiliary Verb + Past Participle + Preposition + Subject)",
        words: ["The", "report", "was", "written", "by", "the", "student"],
        correctOrder: ["The", "report", "was", "written", "by", "the", "student"]
    },
    active_cell: {
        text: "Active: Mitochondria make cell energy",
        instruction: "Build the active voice sentence: (Subject + Verb + Object)",
        words: ["Mitochondria", "make", "cell", "energy"],
        correctOrder: ["Mitochondria", "make", "cell", "energy"]
    },
    passive_cell: {
        text: "Passive: Cell energy is made by mitochondria",
        instruction: "Build the passive voice sentence: (Object + Auxiliary Verb + Past Participle + Preposition + Subject)",
        words: ["Cell", "energy", "is", "made", "by", "mitochondria"],
        correctOrder: ["Cell", "energy", "is", "made", "by", "mitochondria"]
    }
};

let currentGoalKey = 'active_report';

document.addEventListener('DOMContentLoaded', () => {
    const goalSelect = document.getElementById('english-goal-select');
    const verifyBtn = document.getElementById('english-verify-btn');
    const resetBtn = document.getElementById('english-reset-btn');
    
    if (goalSelect) {
        goalSelect.addEventListener('change', (e) => {
            currentGoalKey = e.target.value;
            resetBuilder();
        });
    }
    
    if (verifyBtn) {
        verifyBtn.addEventListener('click', verifySentence);
    }
    
    if (resetBtn) {
        resetBtn.addEventListener('click', resetBuilder);
    }
    
    // Set up drag events on target workspace container
    const targetWorkspace = document.getElementById('sentence-workspace-target');
    if (targetWorkspace) {
        targetWorkspace.addEventListener('dragover', (e) => {
            e.preventDefault();
            targetWorkspace.classList.add('drag-hover');
        });
        
        targetWorkspace.addEventListener('dragleave', () => {
            targetWorkspace.classList.remove('drag-hover');
        });
        
        targetWorkspace.addEventListener('drop', (e) => {
            e.preventDefault();
            targetWorkspace.classList.remove('drag-hover');
            
            const tokenId = e.dataTransfer.getData('text/plain');
            const tokenEl = document.getElementById(tokenId);
            if (tokenEl && tokenEl.parentElement !== targetWorkspace) {
                targetWorkspace.appendChild(tokenEl);
                clearFeedback();
            }
        });
    }
    
    const pool = document.getElementById('sentence-token-pool');
    if (pool) {
        pool.addEventListener('dragover', (e) => {
            e.preventDefault();
        });
        pool.addEventListener('drop', (e) => {
            e.preventDefault();
            const tokenId = e.dataTransfer.getData('text/plain');
            const tokenEl = document.getElementById(tokenId);
            if (tokenEl && tokenEl.parentElement !== pool) {
                pool.appendChild(tokenEl);
                clearFeedback();
            }
        });
    }

    // Initial load
    resetBuilder();
});

function clearFeedback() {
    const feedback = document.getElementById('english-feedback-msg');
    if (feedback) {
        feedback.innerText = "Assemble cards inside the dashed box!";
        feedback.className = "chem-feedback";
    }
}

function resetBuilder() {
    const goal = sentenceGoals[currentGoalKey];
    
    // Update instructions
    const instrEl = document.getElementById('english-instructions-text');
    if (instrEl) {
        instrEl.innerText = goal.instruction;
    }
    
    // Clear workspaces
    const target = document.getElementById('sentence-workspace-target');
    const pool = document.getElementById('sentence-token-pool');
    if (!target || !pool) return;
    
    target.innerHTML = '';
    pool.innerHTML = '';
    
    // Shuffle words
    const shuffledWords = [...goal.words].sort(() => Math.random() - 0.5);
    
    // Load words into pool
    shuffledWords.forEach((word, idx) => {
        const token = document.createElement('div');
        token.className = 'english-token';
        token.innerText = word;
        token.id = `token-${currentGoalKey}-${idx}`;
        token.setAttribute('draggable', 'true');
        
        // Add click-to-move functionality (fallback/easier UX)
        token.addEventListener('click', () => {
            if (token.parentElement === pool) {
                target.appendChild(token);
            } else {
                pool.appendChild(token);
            }
            clearFeedback();
        });
        
        // Drag events
        token.addEventListener('dragstart', (e) => {
            e.dataTransfer.setData('text/plain', token.id);
            token.classList.add('dragging');
        });
        
        token.addEventListener('dragend', () => {
            token.classList.remove('dragging');
        });
        
        pool.appendChild(token);
    });
    
    clearFeedback();
}

function verifySentence() {
    const goal = sentenceGoals[currentGoalKey];
    const target = document.getElementById('sentence-workspace-target');
    const feedback = document.getElementById('english-feedback-msg');
    
    if (!target || !feedback) return;
    
    // Get array of values currently in target
    const currentWords = Array.from(target.children).map(child => child.innerText);
    
    if (currentWords.length === 0) {
        feedback.innerText = "Drag or click word cards above to build the sentence first.";
        feedback.className = "chem-feedback text-warning";
        return;
    }
    
    // Check lengths match
    if (currentWords.length !== goal.correctOrder.length) {
        feedback.innerText = "Sentence is incomplete. Ensure all words are used.";
        feedback.className = "chem-feedback text-warning";
        return;
    }
    
    // Check matching sequence
    let isCorrect = true;
    for (let i = 0; i < currentWords.length; i++) {
        if (currentWords[i].toLowerCase() !== goal.correctOrder[i].toLowerCase()) {
            isCorrect = false;
            break;
        }
    }
    
    if (isCorrect) {
        feedback.innerText = "✓ Perfect! The sentence is grammatically correct.";
        feedback.className = "chem-feedback text-success";
    } else {
        feedback.innerText = "✗ Word order is incorrect. Rearrange and try again.";
        feedback.className = "chem-feedback text-danger";
    }
}
