/**
 * Global App Logic for AM Desk
 */

window.showToast = function(message, type = 'success') {
    const container = document.getElementById('toast-container');
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.innerHTML = `
        <span class="text-sm font-bold text-slate-800">${message}</span>
    `;
    container.appendChild(toast);
    
    // Trigger animation
    setTimeout(() => toast.classList.add('show'), 10);
    
    // Remove after 3 seconds
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 300);
    }, 3000);
};

window.showLoading = function(show) {
    const spinner = document.getElementById('global-spinner');
    if (spinner) {
        spinner.style.display = show ? 'block' : 'none';
    }
};

// Global intercept for fetch to show loading if needed
// (Optional, but useful for UX)
