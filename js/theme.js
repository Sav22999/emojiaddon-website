// The chosen theme, before the first paint (the choice is kept in this browser only).
try {
    const mode = localStorage.getItem('ea-theme');
    if (mode === 'light' || mode === 'dark') {
        document.documentElement.classList.replace('sav-theme-auto', 'sav-theme-' + mode);
    }
} catch (e) {
    // no storage: the theme follows the system
}
