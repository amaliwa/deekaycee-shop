const themeButton = document.querySelector('.theme-toggle');
if (themeButton) {
    const update = () => {
        const dark = document.documentElement.dataset.theme === 'dark';
        themeButton.setAttribute('aria-pressed', String(dark));
        themeButton.setAttribute('aria-label', dark ? 'Switch to light theme' : 'Switch to dark theme');
    };
    update();
    themeButton.addEventListener('click', () => {
        const next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
        document.documentElement.dataset.theme = next;
        try { localStorage.setItem('dkc-theme', next); } catch (_) {}
        update();
    });
}
