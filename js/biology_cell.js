/**
 * Biology Cell Organelles Inspector & Drag-Drop Match Lab Script
 */

const organellesData = {
    nucleus: {
        title: "Nucleus",
        desc: "The cell's command center. It holds the DNA (genetic material) and controls cellular functions such as protein synthesis, division, and metabolism."
    },
    mitochondria: {
        title: "Mitochondria",
        desc: "The energy powerhouse of the cell. These double-membrane organelles conduct cellular respiration, converting oxygen and nutrients into ATP energy."
    },
    ribosomes: {
        title: "Ribosomes",
        desc: "The protein synthesis factories. Made of RNA and proteins, they translate genetic instructions from the nucleus to construct amino acid chains."
    },
    membrane: {
        title: "Cell Membrane",
        desc: "The selective outer envelope. Composed of a phospholipid bilayer, it regulates the ingress and egress of nutrients, waste, and chemical messengers."
    }
};

document.addEventListener('DOMContentLoaded', () => {
    // 1. Hotspots Inspection Setup
    const hotspots = document.querySelectorAll('.cell-hotspot');
    const infoTitle = document.getElementById('organelle-title');
    const infoDesc = document.getElementById('organelle-desc');
    
    hotspots.forEach(spot => {
        spot.addEventListener('click', () => {
            // Remove active classes
            hotspots.forEach(h => h.classList.remove('active'));
            
            // Add active to clicked
            spot.classList.add('active');
            
            const key = spot.getAttribute('data-organelle');
            const data = organellesData[key];
            if (data && infoTitle && infoDesc) {
                infoTitle.innerText = data.title;
                infoDesc.innerText = data.desc;
            }
        });
    });
    
    // 2. Drag & Drop Setup
    const draggables = document.querySelectorAll('.draggable-item');
    const dropzones = document.querySelectorAll('.dropzone-item');
    const resetBtn = document.getElementById('bio-reset-btn');
    
    let correctCount = 0;
    
    draggables.forEach(drag => {
        drag.addEventListener('dragstart', (e) => {
            e.dataTransfer.setData('text/plain', drag.id);
            drag.style.opacity = '0.5';
        });
        
        drag.addEventListener('dragend', () => {
            drag.style.opacity = '1';
        });
    });
    
    dropzones.forEach(zone => {
        zone.addEventListener('dragover', (e) => {
            e.preventDefault(); // Required to allow drop
            zone.classList.add('hovered');
        });
        
        zone.addEventListener('dragleave', () => {
            zone.classList.remove('hovered');
        });
        
        zone.addEventListener('drop', (e) => {
            e.preventDefault();
            zone.classList.remove('hovered');
            
            const dragId = e.dataTransfer.getData('text/plain');
            const dragEl = document.getElementById(dragId);
            if (!dragEl) return;
            
            const matchKey = zone.getAttribute('data-match');
            const droppedName = dragEl.getAttribute('data-name');
            const slot = zone.querySelector('.dropzone-slot');
            
            if (matchKey === droppedName) {
                // Correct Match
                slot.innerHTML = ''; // Clear label
                slot.appendChild(dragEl);
                dragEl.setAttribute('draggable', 'false');
                dragEl.style.cursor = 'default';
                dragEl.style.backgroundColor = 'var(--success)';
                zone.style.borderColor = 'var(--success)';
                zone.style.backgroundColor = 'rgba(16, 185, 129, 0.05)';
                
                correctCount++;
                checkCompletion();
            } else {
                // Incorrect Match
                zone.style.borderColor = 'var(--danger)';
                zone.style.backgroundColor = 'rgba(239, 68, 68, 0.05)';
                setTimeout(() => {
                    zone.style.borderColor = '';
                    zone.style.backgroundColor = '';
                }, 1000);
            }
        });
    });
    
    if (resetBtn) {
        resetBtn.addEventListener('click', resetActivity);
    }
    
    function checkCompletion() {
        if (correctCount === 4) {
            const infoBox = document.getElementById('organelle-info-box');
            if (infoBox) {
                infoBox.innerHTML = `
                    <h4 style="color: var(--success);">✓ Lab Exercise Completed!</h4>
                    <p>All cell organelles successfully labeled. You are ready to take the Biology Quiz now!</p>
                `;
            }
        }
    }
    
    function resetActivity() {
        correctCount = 0;
        const pool = document.getElementById('organelle-draggables');
        if (!pool) return;
        
        // Rebuild initial draggables pool
        pool.innerHTML = `
            <div class="draggable-item" draggable="true" data-name="mitochondria" id="drag-mito">Mitochondrion</div>
            <div class="draggable-item" draggable="true" data-name="membrane" id="drag-memb">Cell Membrane</div>
            <div class="draggable-item" draggable="true" data-name="nucleus" id="drag-nucl">Nucleus</div>
            <div class="draggable-item" draggable="true" data-name="ribosomes" id="drag-ribo">Ribosomes</div>
        `;
        
        // Reset dropzones
        dropzones.forEach(zone => {
            const slot = zone.querySelector('.dropzone-slot');
            slot.innerText = 'Drop organelle';
            zone.style.borderColor = '';
            zone.style.backgroundColor = '';
        });
        
        // Re-apply event listeners to new draggable items
        const newDraggables = pool.querySelectorAll('.draggable-item');
        newDraggables.forEach(drag => {
            drag.addEventListener('dragstart', (e) => {
                e.dataTransfer.setData('text/plain', drag.id);
                drag.style.opacity = '0.5';
            });
            drag.addEventListener('dragend', () => {
                drag.style.opacity = '1';
            });
        });
        
        // Reset Info Box
        if (infoTitle && infoDesc) {
            infoTitle.innerText = "Organelle Inspector";
            infoDesc.innerText = "Click any numbered hotspot on the cell model above to inspect its structure and biological function.";
        }
    }
});
