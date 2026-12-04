(() => {
    const nav = document.querySelector('.site-nav');
    const toggle = nav?.querySelector('.nav-toggle');
    const menu = nav?.querySelector('#primary-navigation');
    if (!nav || !toggle || !menu) return;

    const isEnglish = document.documentElement.lang.toLowerCase().startsWith('en');
    const openLabel = isEnglish ? 'Open navigation menu' : 'Abrir menu de navegação';
    const closeLabel = isEnglish ? 'Close navigation menu' : 'Fechar menu de navegação';
    toggle.setAttribute('aria-label', openLabel);

    const closeMenu = () => {
        toggle.setAttribute('aria-expanded', 'false');
        toggle.setAttribute('aria-label', openLabel);
        menu.dataset.open = 'false';
    };
    toggle.addEventListener('click', () => {
        const open = toggle.getAttribute('aria-expanded') !== 'true';
        toggle.setAttribute('aria-expanded', String(open));
        toggle.setAttribute('aria-label', open ? closeLabel : openLabel);
        menu.dataset.open = String(open);
    });
    menu.querySelectorAll('a').forEach(link => link.addEventListener('click', closeMenu));
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
            closeMenu(); toggle.focus();
        }
    });
    document.addEventListener('click', event => {
        if (!nav.contains(event.target)) closeMenu();
    });
    window.matchMedia('(min-width: 701px)').addEventListener('change', event => {
        if (event.matches) closeMenu();
    });
})();
