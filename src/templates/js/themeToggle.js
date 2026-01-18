// Check for saved theme preference or system preference on load
if (localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
    document.documentElement.classList.add('dark');
} else {
    document.documentElement.classList.remove('dark');
}

function toggleTheme() {
    console.log('Toggling theme...');
    if (document.documentElement.classList.contains('dark')) {
        document.documentElement.classList.remove('dark');
        localStorage.theme = 'light';
        console.log('Theme set to light');
    } else {
        document.documentElement.classList.add('dark');
        localStorage.theme = 'dark';
        console.log('Theme set to dark');
    }
}

// Ensure the function is available globally if needed, or attach event listeners after DOM load if prefered.
// Since the button calls onclick="toggleTheme()", we need it on window.
window.toggleTheme = toggleTheme;
