/**
 * Physics Projectile Motion Canvas Lab Script
 */

document.addEventListener('DOMContentLoaded', () => {
    const canvas = document.getElementById('projectile-canvas');
    if (!canvas) return;
    
    const ctx = canvas.getContext('2d');
    
    // Sliders & UI Elements
    const speedSlider = document.getElementById('slider-speed');
    const angleSlider = document.getElementById('slider-angle');
    const gravitySlider = document.getElementById('slider-gravity');
    
    const valSpeed = document.getElementById('val-speed');
    const valAngle = document.getElementById('val-angle');
    const valGravity = document.getElementById('val-gravity');
    
    const launchBtn = document.getElementById('phys-launch-btn');
    const resetBtn = document.getElementById('phys-reset-btn');
    
    // Simulation parameters
    let velocity = parseFloat(speedSlider.value);
    let angle = parseFloat(angleSlider.value);
    let gravity = parseFloat(gravitySlider.value);
    
    // Canvas dimensions setup (Internal coordinates independent of CSS sizing)
    function resizeCanvas() {
        canvas.width = canvas.parentElement.clientWidth;
        canvas.height = canvas.parentElement.clientHeight || 300;
        drawGrid();
    }
    
    window.addEventListener('resize', resizeCanvas);
    
    // Physics Coordinate Settings
    const originX = 50;
    const originY = 250; // set standard ground level
    const pixelsPerMeter = 10; // Scaling factor (1 meter = 10 pixels)
    
    let isAnimating = false;
    let animationTime = 0;
    let pathHistory = []; // stores [{x, y}] coordinates
    let animationFrameId = null;
    
    // Set Slider Event Listeners
    speedSlider.addEventListener('input', (e) => {
        velocity = parseFloat(e.target.value);
        valSpeed.innerText = velocity + " m/s";
        if (!isAnimating) drawGrid();
    });
    
    angleSlider.addEventListener('input', (e) => {
        angle = parseFloat(e.target.value);
        valAngle.innerText = angle + "°";
        if (!isAnimating) drawGrid();
    });
    
    gravitySlider.addEventListener('input', (e) => {
        gravity = parseFloat(e.target.value);
        valGravity.innerText = gravity + " m/s²";
        if (!isAnimating) drawGrid();
    });
    
    launchBtn.addEventListener('click', () => {
        if (isAnimating) {
            cancelAnimationFrame(animationFrameId);
        }
        startSimulation();
    });
    
    resetBtn.addEventListener('click', () => {
        cancelAnimationFrame(animationFrameId);
        isAnimating = false;
        animationTime = 0;
        pathHistory = [];
        drawGrid();
    });
    
    function drawGrid() {
        // Clear canvas
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        
        // Ground line
        ctx.strokeStyle = '#334155';
        ctx.lineWidth = 4;
        ctx.beginPath();
        ctx.moveTo(0, originY);
        ctx.lineTo(canvas.width, originY);
        ctx.stroke();
        
        // Draw grid divisions (meters)
        ctx.strokeStyle = 'rgba(255,255,255,0.05)';
        ctx.lineWidth = 1;
        ctx.fillStyle = '#64748b';
        ctx.font = '10px Inter';
        
        for (let x = originX; x < canvas.width; x += 50) {
            ctx.beginPath();
            ctx.moveTo(x, 0);
            ctx.lineTo(x, originY);
            ctx.stroke();
            
            const meters = (x - originX) / pixelsPerMeter;
            ctx.fillText(meters + "m", x - 8, originY + 15);
        }
        
        for (let y = originY - 50; y > 0; y -= 50) {
            ctx.beginPath();
            ctx.moveTo(0, y);
            ctx.lineTo(canvas.width, y);
            ctx.stroke();
            
            const meters = (originY - y) / pixelsPerMeter;
            ctx.fillText(meters + "m", 15, y + 4);
        }
        
        // Draw Launcher (Cannon nozzle direction)
        const rad = (angle * Math.PI) / 180;
        const nozzleLength = 30;
        const nozzleX = originX + nozzleLength * Math.cos(rad);
        const nozzleY = originY - nozzleLength * Math.sin(rad);
        
        ctx.strokeStyle = '#6366f1';
        ctx.lineWidth = 8;
        ctx.lineCap = 'round';
        ctx.beginPath();
        ctx.moveTo(originX, originY);
        ctx.lineTo(nozzleX, nozzleY);
        ctx.stroke();
        
        // Cannon base
        ctx.fillStyle = '#475569';
        ctx.beginPath();
        ctx.arc(originX, originY, 15, 0, Math.PI, true);
        ctx.fill();
        
        // Draw static path if not animating but has history
        if (pathHistory.length > 1) {
            ctx.strokeStyle = '#06b6d4';
            ctx.lineWidth = 3;
            ctx.beginPath();
            ctx.moveTo(pathHistory[0].x, pathHistory[0].y);
            for (let i = 1; i < pathHistory.length; i++) {
                ctx.lineTo(pathHistory[i].x, pathHistory[i].y);
            }
            ctx.stroke();
        }
    }
    
    function startSimulation() {
        isAnimating = true;
        animationTime = 0;
        pathHistory = [];
        animate();
    }
    
    function animate() {
        // Physics Calculations
        const rad = (angle * Math.PI) / 180;
        const vx = velocity * Math.cos(rad);
        const vy = velocity * Math.sin(rad);
        
        // Time increment (s)
        const dt = 0.05;
        animationTime += dt;
        
        // X and Y positions in meters
        const xMeters = vx * animationTime;
        const yMeters = vy * animationTime - 0.5 * gravity * animationTime * animationTime;
        
        // Translate to Canvas Pixels
        const canvasX = originX + xMeters * pixelsPerMeter;
        const canvasY = originY - yMeters * pixelsPerMeter;
        
        // Record path
        if (canvasY <= originY) {
            pathHistory.push({ x: canvasX, y: canvasY });
        }
        
        // Redraw grid, cannon & history path
        drawGrid();
        
        // Draw history path line
        if (pathHistory.length > 1) {
            ctx.strokeStyle = 'rgba(6, 182, 212, 0.7)';
            ctx.lineWidth = 2;
            ctx.setLineDash([4, 2]);
            ctx.beginPath();
            ctx.moveTo(pathHistory[0].x, pathHistory[0].y);
            for (let i = 1; i < pathHistory.length; i++) {
                ctx.lineTo(pathHistory[i].x, pathHistory[i].y);
            }
            ctx.stroke();
            ctx.setLineDash([]); // Reset
        }
        
        // Check collision with ground
        if (canvasY > originY || canvasX > canvas.width) {
            isAnimating = false;
            // Draw explosion marker at impact
            const finalX = pathHistory[pathHistory.length - 1]?.x || canvasX;
            ctx.fillStyle = '#ef4444';
            ctx.beginPath();
            ctx.arc(finalX, originY, 6, 0, 2 * Math.PI);
            ctx.fill();
            
            // Display stats in workspace
            ctx.fillStyle = '#f3f4f6';
            ctx.font = 'bold 12px Inter';
            ctx.fillText(`Range: ${xMeters.toFixed(2)} m`, finalX - 25, originY - 15);
            return;
        }
        
        // Draw projectile ball
        ctx.fillStyle = '#06b6d4';
        ctx.beginPath();
        ctx.arc(canvasX, canvasY, 8, 0, 2 * Math.PI);
        ctx.shadowColor = '#06b6d4';
        ctx.shadowBlur = 8;
        ctx.fill();
        ctx.shadowBlur = 0; // Reset
        
        animationFrameId = requestAnimationFrame(animate);
    }
    
    // Initial Trigger
    setTimeout(resizeCanvas, 100);
});
