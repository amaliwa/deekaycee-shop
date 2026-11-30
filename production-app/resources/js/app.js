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

import { createIcons, Search, MessageCircle, Landmark, Truck, Check } from 'lucide';

createIcons({ icons: { Search, MessageCircle, Landmark, Truck, Check } });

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
