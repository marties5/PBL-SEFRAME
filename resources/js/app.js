// SEFRAME Global Theme Manager (Dark & Light Mode)
window.toggleTheme = function () {
    try {
        const isDark = document.documentElement.classList.toggle('dark');
        const theme = isDark ? 'dark' : 'light';
        localStorage.setItem('seframe-theme', theme);
        window.dispatchEvent(new CustomEvent('theme-changed', { detail: { theme, isDark } }));
        return theme;
    } catch (_) {
        return 'light';
    }
};

window.setTheme = function (theme) {
    try {
        if (theme === 'dark') {
            document.documentElement.classList.add('dark');
            localStorage.setItem('seframe-theme', 'dark');
        } else {
            document.documentElement.classList.remove('dark');
            localStorage.setItem('seframe-theme', 'light');
        }
        window.dispatchEvent(new CustomEvent('theme-changed', { detail: { theme, isDark: theme === 'dark' } }));
    } catch (_) {}
};
