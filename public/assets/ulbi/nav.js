(() => {
    const toggle = document.querySelector('.nav-toggle');
    const nav = document.getElementById('primary-nav');
    if (!toggle || !nav) return;

    const account = nav.querySelector('[data-account-menu]');
    const accountToggle = account ? account.querySelector('.nav-account-toggle') : null;
    const accountMenu = account ? account.querySelector('.nav-account-menu') : null;

    const setAccountOpen = (open, focusToggle = false) => {
        if (!accountToggle || !accountMenu) return;
        accountToggle.setAttribute('aria-expanded', String(open));
        accountToggle.setAttribute('aria-label', open ? 'Tutup menu akun' : 'Buka menu akun');
        accountMenu.hidden = !open;
        if (focusToggle) accountToggle.focus();
    };

    const closeAccount = (focusToggle = false) => setAccountOpen(false, focusToggle);

    const close = () => {
        nav.classList.remove('is-open');
        toggle.setAttribute('aria-expanded', 'false');
        toggle.setAttribute('aria-label', 'Buka menu navigasi');
        closeAccount();
    };

    toggle.addEventListener('click', () => {
        const open = nav.classList.toggle('is-open');
        toggle.setAttribute('aria-expanded', String(open));
        toggle.setAttribute('aria-label', open ? 'Tutup menu navigasi' : 'Buka menu navigasi');
        if (!open) closeAccount();
    });

    if (accountToggle && accountMenu) {
        accountToggle.addEventListener('click', () => {
            setAccountOpen(accountMenu.hidden);
        });

        document.addEventListener('click', (event) => {
            if (accountMenu.hidden || account.contains(event.target)) return;
            closeAccount();
        });

        window.addEventListener('resize', () => {
            if (!accountMenu.hidden) closeAccount();
        });
    }

    nav.addEventListener('click', (event) => {
        if (event.target.closest('a')) close();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        if (account && accountMenu && !accountMenu.hidden) {
            closeAccount(true);
            return;
        }
        close();
    });

    window.addEventListener('resize', () => {
        if (window.innerWidth >= 992) close();
    });
})();
