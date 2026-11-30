(() => {
    const preview = new URLSearchParams(location.search).get('preview-loader') === '1';
    let timer;
    let overlay;
    const remove = () => { clearTimeout(timer); overlay?.remove(); };
    addEventListener('pageshow', (event) => { if (event.persisted) remove(); });
    const show = () => {
        if (!preview && matchMedia('(prefers-reduced-motion: reduce)').matches) return;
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
        label.textContent = 'Welcome to Dee Kay Cee';
        const skip = document.createElement('button');
        skip.type = 'button';
        skip.textContent = 'Skip';
        skip.style.cssText = 'margin-top:8px;border:1px solid currentColor;border-radius:999px;background:transparent;color:inherit;padding:10px 20px;font:inherit;cursor:pointer';
        skip.addEventListener('click', remove);
        overlay.append(logo, label, skip);
        document.body.appendChild(overlay);
        timer = setTimeout(remove, preview ? 5000 : 4200);
    };
    const schedule = () => { timer = setTimeout(show, 0); };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', schedule, { once: true });
    else schedule();
})();
