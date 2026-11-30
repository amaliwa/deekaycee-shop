import { createIcons, Search, MessageCircle, Landmark, Truck, Check, Sparkles, Monitor, WalletCards, Smartphone, Moon, Sun } from 'lucide';

const pageLoader = document.querySelector('[data-page-loader]');
let pageLoaderTimer;
window.addEventListener('pageshow', () => {
    clearTimeout(pageLoaderTimer);
    if (pageLoader) pageLoader.hidden = true;
});
document.addEventListener('click', (event) => {
    if (!pageLoader || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    const link = event.target.closest('a[href]');
    if (!link || link.hasAttribute('download') || (link.target && link.target !== '_self')) return;
    const destination = new URL(link.href, window.location.href);
    if (destination.origin !== window.location.origin || !['http:', 'https:'].includes(destination.protocol)) return;
    if (destination.pathname === window.location.pathname && destination.search === window.location.search && destination.hash) return;
    clearTimeout(pageLoaderTimer);
    pageLoaderTimer = setTimeout(() => {
        pageLoader.hidden = false;
        pageLoaderTimer = setTimeout(() => { pageLoader.hidden = true; }, 8000);
    }, 200);
});

const icons = { Search, MessageCircle, Landmark, Truck, Check, Sparkles, Monitor, WalletCards, Smartphone, Moon, Sun };
const themeButton = document.querySelector('.theme-toggle');
if (themeButton) {
    const update = () => {
        const dark = document.documentElement.dataset.theme === 'dark';
        themeButton.setAttribute('aria-pressed', String(dark));
        themeButton.setAttribute('aria-label', dark ? 'Switch to light theme' : 'Switch to dark theme');
        themeButton.innerHTML = `<i data-lucide="${dark ? 'sun' : 'moon'}" aria-hidden="true"></i>`;
        createIcons({ icons });
    };
    update();
    themeButton.addEventListener('click', () => {
        const next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
        document.documentElement.dataset.theme = next;
        try { localStorage.setItem('dkc-theme', next); } catch (_) {}
        update();
    });
}

createIcons({ icons });

const languageButtons = [...document.querySelectorAll('[data-language]')];
const setLanguage = (language) => {
    const notice = document.querySelector('[data-language-notice]');
    if (notice) notice.hidden = language !== 'ny';
    document.querySelectorAll('[data-en][data-ny]').forEach((element) => {
        element.textContent = element.dataset[language];
        element.lang = language;
    });
    languageButtons.forEach((button) => {
        const selected = button.dataset.language === language;
        button.classList.toggle('is-active', selected);
        button.setAttribute('aria-pressed', String(selected));
    });
    try { localStorage.setItem('dkc-language', language); } catch (_) {}
};
let savedLanguage = 'en';
try { savedLanguage = localStorage.getItem('dkc-language') || 'en'; } catch (_) {}
setLanguage(savedLanguage === 'ny' ? 'ny' : 'en');
languageButtons.forEach((button) => button.addEventListener('click', () => setLanguage(button.dataset.language)));

const shopControls = document.querySelector('[data-shop-controls]');
if (shopControls) {
    const search = shopControls.querySelector('[data-shop-search]');
    const filters = [...shopControls.querySelectorAll('[data-category]')];
    const cards = [...document.querySelectorAll('[data-product-card]')];
    const empty = document.querySelector('[data-shop-empty]');
    let selectedCategory = 'all';

    const updateProducts = () => {
        const query = search.value.trim().toLocaleLowerCase();
        let visible = 0;
        cards.forEach((card) => {
            const matchesCategory = selectedCategory === 'all' || card.dataset.category === selectedCategory;
            const matchesSearch = card.dataset.search.toLocaleLowerCase().includes(query);
            card.hidden = !(matchesCategory && matchesSearch);
            if (!card.hidden) visible += 1;
        });
        empty.hidden = visible > 0;
    };

    search.addEventListener('input', updateProducts);
    filters.forEach((filter) => filter.addEventListener('click', () => {
        selectedCategory = filter.dataset.category;
        filters.forEach((button) => {
            const active = button === filter;
            button.classList.toggle('is-active', active);
            button.setAttribute('aria-pressed', String(active));
        });
        updateProducts();
    }));
}
