/**
 * Chemistry Stoichiometry Balancer Lab Script
 */

const reactions = {
    water: {
        reactants: [
            { formula: "H₂", elements: { H: 2 } },
            { formula: "O₂", elements: { O: 2 } }
        ],
        products: [
            { formula: "H₂O", elements: { H: 2, O: 1 } }
        ],
        solution: {
            reactants: [2, 1],
            products: [2]
        }
    },
    haber: {
        reactants: [
            { formula: "N₂", elements: { N: 2 } },
            { formula: "H₂", elements: { H: 2 } }
        ],
        products: [
            { formula: "NH₃", elements: { N: 1, H: 3 } }
        ],
        solution: {
            reactants: [1, 3],
            products: [2]
        }
    },
    combustion: {
        reactants: [
            { formula: "CH₄", elements: { C: 1, H: 4 } },
            { formula: "O₂", elements: { O: 2 } }
        ],
        products: [
            { formula: "CO₂", elements: { C: 1, O: 2 } },
            { formula: "H₂O", elements: { H: 2, O: 1 } }
        ],
        solution: {
            reactants: [1, 2],
            products: [1, 2]
        }
    }
};

let currentReactionKey = 'water';
let activeCoefficients = {
    reactants: [1, 1],
    products: [1, 1]
};

document.addEventListener('DOMContentLoaded', () => {
    const selectEl = document.getElementById('chem-equation-select');
    const verifyBtn = document.getElementById('chem-verify-btn');
    
    if (selectEl) {
        selectEl.addEventListener('change', (e) => {
            currentReactionKey = e.target.value;
            resetReaction();
        });
    }
    
    if (verifyBtn) {
        verifyBtn.addEventListener('click', verifyEquation);
    }
    
    // Initial render
    resetReaction();
});

function resetReaction() {
    const rxn = reactions[currentReactionKey];
    activeCoefficients.reactants = rxn.reactants.map(() => 1);
    activeCoefficients.products = rxn.products.map(() => 1);
    
    renderEquation();
    calculateAtoms();
    
    const feedback = document.getElementById('chem-feedback-msg');
    if (feedback) {
        feedback.innerText = "Reactants and products must balance!";
        feedback.className = "chem-feedback";
    }
}

function renderEquation() {
    const eqView = document.getElementById('chem-equation-view');
    if (!eqView) return;
    
    const rxn = reactions[currentReactionKey];
    let html = '';
    
    // 1. Reactants
    rxn.reactants.forEach((reactant, index) => {
        html += `
            <div class="chem-term">
                <div class="coefficient-selector">
                    <button class="coefficient-btn" onclick="changeCoeff('reactants', ${index}, 1)">▲</button>
                    <span class="coefficient-val" id="coeff-reactants-${index}">${activeCoefficients.reactants[index]}</span>
                    <button class="coefficient-btn" onclick="changeCoeff('reactants', ${index}, -1)">▼</button>
                </div>
                <span>${reactant.formula}</span>
            </div>
        `;
        if (index < rxn.reactants.length - 1) {
            html += '<span style="margin: 0 0.25rem;">+</span>';
        }
    });
    
    // 2. Arrow
    html += '<span class="chem-arrow">→</span>';
    
    // 3. Products
    rxn.products.forEach((product, index) => {
        html += `
            <div class="chem-term">
                <div class="coefficient-selector">
                    <button class="coefficient-btn" onclick="changeCoeff('products', ${index}, 1)">▲</button>
                    <span class="coefficient-val" id="coeff-products-${index}">${activeCoefficients.products[index]}</span>
                    <button class="coefficient-btn" onclick="changeCoeff('products', ${index}, -1)">▼</button>
                </div>
                <span>${product.formula}</span>
            </div>
        `;
        if (index < rxn.products.length - 1) {
            html += '<span style="margin: 0 0.25rem;">+</span>';
        }
    });
    
    eqView.innerHTML = html;
}

// Global hook for coefficients button clicks
window.changeCoeff = function(side, index, delta) {
    const val = activeCoefficients[side][index] + delta;
    if (val >= 1 && val <= 9) { // bounds
        activeCoefficients[side][index] = val;
        
        // Update display text
        const cell = document.getElementById(`coeff-${side}-${index}`);
        if (cell) cell.innerText = val;
        
        calculateAtoms();
    }
};

function calculateAtoms() {
    const rxn = reactions[currentReactionKey];
    
    // Reactants sum
    const reactAtoms = {};
    rxn.reactants.forEach((reactant, rIdx) => {
        const coef = activeCoefficients.reactants[rIdx];
        for (const [atom, count] of Object.entries(reactant.elements)) {
            reactAtoms[atom] = (reactAtoms[atom] || 0) + (count * coef);
        }
    });
    
    // Products sum
    const prodAtoms = {};
    rxn.products.forEach((product, pIdx) => {
        const coef = activeCoefficients.products[pIdx];
        for (const [atom, count] of Object.entries(product.elements)) {
            prodAtoms[atom] = (prodAtoms[atom] || 0) + (count * coef);
        }
    });
    
    // Render Atom Compare lists
    const reactListEl = document.getElementById('reactants-atom-list');
    const prodListEl = document.getElementById('products-atom-list');
    
    if (!reactListEl || !prodListEl) return;
    
    // Get unique list of all atoms in current reaction
    const allAtoms = Array.from(new Set([...Object.keys(reactAtoms), ...Object.keys(prodAtoms)]));
    
    let reactHtml = '';
    let prodHtml = '';
    
    allAtoms.forEach(atom => {
        const rCount = reactAtoms[atom] || 0;
        const pCount = prodAtoms[atom] || 0;
        const isMatched = rCount === pCount;
        const checkColor = isMatched ? 'var(--success)' : 'var(--danger)';
        
        reactHtml += `
            <div class="atom-row-score" style="color: ${checkColor};">
                <span>${atom}:</span> <strong>${rCount}</strong>
            </div>
        `;
        
        prodHtml += `
            <div class="atom-row-score" style="color: ${checkColor};">
                <span>${atom}:</span> <strong>${pCount}</strong>
            </div>
        `;
    });
    
    reactListEl.innerHTML = reactHtml;
    prodListEl.innerHTML = prodHtml;
}

function verifyEquation() {
    const rxn = reactions[currentReactionKey];
    const feedback = document.getElementById('chem-feedback-msg');
    if (!feedback) return;
    
    // Compare arrays
    const rMatch = JSON.stringify(activeCoefficients.reactants) === JSON.stringify(rxn.solution.reactants);
    const pMatch = JSON.stringify(activeCoefficients.products) === JSON.stringify(rxn.solution.products);
    
    if (rMatch && pMatch) {
        feedback.innerText = "✓ Excellent! The chemical equation is perfectly balanced.";
        feedback.className = "chem-feedback text-success";
    } else {
        feedback.innerText = "✗ Incorrect balance. Check the atomic quantities on both sides.";
        feedback.className = "chem-feedback text-danger";
    }
}
