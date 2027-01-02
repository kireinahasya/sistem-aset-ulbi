(() => {
    const root = document.documentElement;
    const fadeClass = 'is-scroll-fade';
    const visibleClass = 'is-scroll-visible';
    const storagePrefix = 'ulbi:scroll:';
    const storageKey = storagePrefix + window.location.pathname + window.location.search;
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const scrollBehavior = () => (reduceMotion.matches ? 'auto' : 'smooth');

    const storage = (() => {
        try {
            const probe = storagePrefix + '__probe__';
            sessionStorage.setItem(probe, '1');
            sessionStorage.removeItem(probe);
            return sessionStorage;
        } catch {
            return null;
        }
    })();

    if (storage && 'scrollRestoration' in history) {
        history.scrollRestoration = 'manual';
    }

    let pendingHash = '';
    const rawHash = window.location.hash;
    if (rawHash.length > 1) {
        try {
            history.replaceState(null, '', window.location.pathname + window.location.search);
            pendingHash = rawHash;
        } catch {
            pendingHash = '';
        }
    }

    const idFromHash = (hash) => {
        if (!hash || hash.length < 2) return '';
        const raw = hash.slice(1);
        try {
            return decodeURIComponent(raw);
        } catch {
            return raw;
        }
    };

    const readScroll = () => {
        if (!storage) return null;
        try {
            const saved = Number(storage.getItem(storageKey));
            return Number.isFinite(saved) && saved >= 0 ? saved : null;
        } catch {
            return null;
        }
    };

    const navigationType = (() => {
        const entries = performance.getEntriesByType ? performance.getEntriesByType('navigation') : [];
        if (entries.length && typeof entries[0].type === 'string') return entries[0].type;
        if (performance.navigation) {
            if (performance.navigation.type === 1) return 'reload';
            if (performance.navigation.type === 2) return 'back_forward';
        }
        return 'navigate';
    })();

    const savedScroll = navigationType === 'reload' || navigationType === 'back_forward'
        ? readScroll()
        : null;
    const shouldFade = pendingHash !== '' || savedScroll !== null;

    let revealed = false;
    const reveal = () => {
        if (revealed) return;
        revealed = true;
        if (!shouldFade) return;

        root.classList.add(visibleClass);
        window.setTimeout(() => {
            root.classList.remove(fadeClass, visibleClass);
        }, reduceMotion.matches ? 0 : 360);
    };

    if (shouldFade) {
        root.classList.add(fadeClass);
        window.setTimeout(reveal, 2500);
    }

    let savingEnabled = false;
    let saveTimer = null;

    const saveScroll = () => {
        if (!storage) return;
        try {
            storage.setItem(storageKey, String(Math.round(window.scrollY)));
        } catch {}
    };

    const finishRestore = () => {
        if (savingEnabled) return;
        savingEnabled = true;
        saveScroll();
    };

    const scheduleSave = () => {
        if (!savingEnabled || saveTimer !== null) return;
        saveTimer = window.setTimeout(() => {
            saveTimer = null;
            saveScroll();
        }, 120);
    };

    const flushSave = () => {
        if (!savingEnabled) return;
        if (saveTimer !== null) {
            window.clearTimeout(saveTimer);
            saveTimer = null;
        }
        saveScroll();
    };

    window.addEventListener('scroll', scheduleSave, { passive: true });
    window.addEventListener('pagehide', flushSave);
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'hidden') flushSave();
    });

    const restoreUrlHash = () => {
        if (!pendingHash) return;
        try {
            history.replaceState(null, '', window.location.pathname + window.location.search + pendingHash);
        } catch {}
    };

    const focusTarget = (target) => {
        if (target && target.hasAttribute('tabindex')) {
            target.focus({ preventScroll: true });
        }
    };

    const restore = () => {
        if (savedScroll !== null) {
            const maxScroll = Math.max(0, root.scrollHeight - window.innerHeight);
            window.scrollTo({
                top: Math.min(savedScroll, maxScroll),
                left: 0,
                behavior: 'auto',
            });
        } else if (pendingHash) {
            const target = document.getElementById(idFromHash(pendingHash));
            if (target) {
                target.scrollIntoView({ behavior: 'auto', block: 'start' });
                focusTarget(target);
            }
        }

        finishRestore();
        reveal();
    };

    let restoreScheduled = false;
    let started = false;
    const startRestore = () => {
        if (started) return;
        started = true;
        restore();
    };

    const scheduleRestore = () => {
        if (restoreScheduled) return;
        restoreScheduled = true;
        restoreUrlHash();

        const fontsReady = document.fonts && document.fonts.ready ? document.fonts.ready : Promise.resolve();
        fontsReady.then(startRestore, startRestore);
        window.setTimeout(startRestore, 500);
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', scheduleRestore, { once: true });
    } else {
        scheduleRestore();
    }

    document.addEventListener('click', (event) => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        const link = event.target instanceof Element ? event.target.closest('a[href]') : null;
        if (!link || link.hasAttribute('download') || (link.target && link.target !== '_self')) return;
        if (link.classList.contains('skip-link')) return;

        const url = new URL(link.href, window.location.href);
        if (url.origin !== window.location.origin
            || url.pathname !== window.location.pathname
            || url.search !== window.location.search
            || !url.hash) return;

        const target = document.getElementById(idFromHash(url.hash));
        if (!target) return;

        event.preventDefault();
        if (window.location.hash !== url.hash) {
            try {
                history.pushState(null, '', url.hash);
            } catch {}
        }
        target.scrollIntoView({ behavior: scrollBehavior(), block: 'start' });
        focusTarget(target);
    });
})();
