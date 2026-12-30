(() => {
    const panel = document.querySelector('[data-room-more-filters]');
    if (!panel) return;

    const mobile = window.matchMedia('(max-width: 767.98px)');
    const hasActive = panel.dataset.hasActive === 'true';

    const sync = () => {
        panel.open = mobile.matches ? hasActive : true;
    };

    sync();
    mobile.addEventListener('change', sync);
})();
