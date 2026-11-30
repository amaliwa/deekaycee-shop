(() => {
    const preview = new URLSearchParams(location.search).get('preview-loader') === '1';
    let finished = document.readyState === 'complete';
    let timer;
    let overlay;
    const remove = () => { clearTimeout(timer); overlay?.remove(); };
    addEventListener('load', () => { finished = true; if (!preview) remove(); }, { once: true });
    addEventListener('pageshow', (event) => { if (event.persisted) remove(); });
    const show = () => {
        if (!preview && finished) return;
        let dark = false;
        try { dark = localStorage.getItem('dkc-theme') === 'dark'; } catch (_) {}
        overlay = document.createElement('div');
        overlay.setAttribute('role', 'status');
        overlay.setAttribute('aria-live', 'polite');
        overlay.style.cssText = `position:fixed;inset:0;z-index:99999;display:flex;align-items:center;justify-content:center;flex-direction:column;gap:16px;background:${dark ? '#171318' : '#fbf8f2'};color:${dark ? '#fff6ef' : '#79203a'};font:700 12px system-ui,sans-serif;letter-spacing:.12em;text-transform:uppercase`;
        const logo = document.createElement('img');
        logo.src = `assets/brand/loader-${dark ? 'light' : 'burgundy'}.svg`;
        logo.alt = '';
        logo.style.cssText = 'width:120px;height:130px';
        const label = document.createElement('span');
        label.textContent = 'Loading';
        overlay.append(logo, label);
        document.body.appendChild(overlay);
        timer = setTimeout(remove, preview ? 5000 : 8000);
    };
    const schedule = () => { timer = setTimeout(show, preview ? 0 : 200); };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', schedule, { once: true });
    else schedule();
})();
