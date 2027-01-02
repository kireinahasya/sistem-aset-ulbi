(() => {
    const panel = document.querySelector('[data-room-more-filters]');
    if (panel) {
        const mobile = window.matchMedia('(max-width: 767.98px)');
        const hasActive = panel.dataset.hasActive === 'true';

        const sync = () => {
            panel.open = mobile.matches ? hasActive : true;
        };

        sync();
        mobile.addEventListener('change', sync);
    }

    document.querySelectorAll('[data-room-gallery]').forEach((gallery) => {
        const main = gallery.querySelector('[data-room-gallery-main]');
        const mainLink = gallery.querySelector('[data-room-gallery-main-link]');
        const counter = gallery.querySelector('[data-room-gallery-counter]');
        const thumbs = Array.from(gallery.querySelectorAll('[data-room-gallery-thumb]'));

        if (!main || thumbs.length < 2) return;

        const select = (thumb) => {
            const src = thumb.dataset.photoSrc;
            if (!src) return;

            main.src = src;
            if (mainLink) mainLink.href = src;

            thumbs.forEach((item) => {
                const active = item === thumb;
                item.classList.toggle('is-active', active);
                item.setAttribute('aria-pressed', active ? 'true' : 'false');
            });

            if (counter) counter.textContent = `${thumbs.indexOf(thumb) + 1} / ${thumbs.length}`;
        };

        thumbs.forEach((thumb) => thumb.addEventListener('click', () => select(thumb)));
    });

    const roots = document.querySelectorAll('.room-catalog, .room-detail-page');
    if (!roots.length) return;

    const clearLoading = () => {
        roots.forEach((root) => {
            root.classList.remove('is-room-loading');
            root.removeAttribute('aria-busy');
            root.querySelectorAll('.is-loading').forEach((el) => el.classList.remove('is-loading'));
            root.querySelectorAll('[aria-busy="true"]').forEach((el) => el.removeAttribute('aria-busy'));
        });
    };

    roots.forEach((root) => {
        const isCatalog = root.classList.contains('room-catalog');

        const startLoading = (trigger) => {
            if (!isCatalog || root.classList.contains('is-room-loading')) return;

            root.classList.add('is-room-loading');
            root.setAttribute('aria-busy', 'true');
            const results = root.querySelector('.directory-results');
            if (results) results.setAttribute('aria-busy', 'true');
            if (trigger) trigger.classList.add('is-loading');
        };

        const form = root.querySelector('.directory-filters');
        if (form) {
            form.addEventListener('submit', (event) => {
                if (event.defaultPrevented) return;
                startLoading(form.querySelector('.directory-filter-submit'));
            });
        }

        root.addEventListener('click', (event) => {
            if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            const link = event.target instanceof Element ? event.target.closest('a[href]') : null;
            if (!link || !root.contains(link) || link.hasAttribute('download') || (link.target && link.target !== '_self')) return;

            const url = new URL(link.href, window.location.href);
            if (url.origin !== window.location.origin) return;
            if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) return;

            startLoading(link);
        });
    });

    window.addEventListener('pageshow', (event) => {
        clearLoading();
        if (!event.persisted) return;

        roots.forEach((root) => {
            root.classList.remove('is-room-enter');
            void root.offsetWidth;
            root.classList.add('is-room-enter');
        });
    });
})();
